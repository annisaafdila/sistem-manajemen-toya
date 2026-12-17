<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Agent;
use App\Models\GallonLoan;
use App\Models\InventoryItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductPriceHistory;
use App\Models\Setting;
use App\Models\StockLog;
use App\Support\AdminBootstrap;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class AdminStockController extends Controller
{
    public function index(): RedirectResponse
    {
        return redirect()->route('admin.products-stock.index');
    }

    /**
     * Halaman khusus Produk dan Stok (pengaturan harga & pencatatan perubahan stok galon).
     */
    public function productsAndStock(): View
    {
        AdminBootstrap::ensureCatalogAndSettings();

        $priceIsiUlang = Order::currentPriceIsiUlang();
        $priceGalonBaru = Order::currentPriceGalonBaru();
        $baseShippingCost = Order::baseShippingCost();

        $stockWaterReady = (int) Setting::getValue('stock_water_ready', 120);
        $stockEmptyGallons = (int) Setting::getValue('stock_empty_gallons', 85);
        $stockDamagedGallons = (int) Setting::getValue('stock_damaged_gallons', 0);

        $totalBorrowedGallons = 0;
        if (Schema::hasTable('gallon_loans')) {
            $totalBorrowedGallons = (int) GallonLoan::where('status', '!=', 'kembali')
                ->selectRaw('COALESCE(SUM(quantity_loaned - quantity_returned), 0) as rem')
                ->value('rem');
        }

        $stockLogs = Schema::hasTable('stock_logs')
            ? StockLog::latest('created_at')->latest('id')->limit(20)->get()
            : collect();

        $inventoryItems = Schema::hasTable('inventory_items')
            ? InventoryItem::orderBy('sort_order')->orderBy('id')->get()
            : collect();

        $agents = Schema::hasTable('agents')
            ? Agent::where('is_active', true)->orderBy('id')->get()
            : collect();
        $totalAgentGallons = (int) $agents->sum('monthly_gallons');
        $totalAgentLoanedGallons = (int) $agents->sum('loaned_gallons');

        return view('admin.products-stock.index', [
            'priceIsiUlang' => $priceIsiUlang,
            'priceGalonBaru' => $priceGalonBaru,
            'baseShippingCost' => $baseShippingCost,
            'stockWaterReady' => $stockWaterReady,
            'stockEmptyGallons' => $stockEmptyGallons,
            'stockDamagedGallons' => $stockDamagedGallons,
            'totalBorrowedGallons' => $totalBorrowedGallons,
            'stockLogs' => $stockLogs,
            'inventoryItems' => $inventoryItems,
            'agents' => $agents,
            'totalAgentGallons' => $totalAgentGallons,
            'totalAgentLoanedGallons' => $totalAgentLoanedGallons,
        ]);
    }

    /**
     * Simpan harga isi ulang, beli kemasan, dan ongkir antar dari halaman Produk dan Stok.
     */
    public function updateQuickPrices(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'price_isi_ulang' => ['required', 'integer', 'min:0', 'max:10000000'],
            'price_galon_baru' => ['required', 'integer', 'min:0', 'max:10000000'],
            'base_shipping_cost' => ['required', 'integer', 'min:0', 'max:1000000'],
        ]);

        $adminName = Auth::user()?->name ?? 'Admin';
        $priceIsiUlang = (int) $data['price_isi_ulang'];
        $priceGalonBaru = (int) $data['price_galon_baru'];
        $baseShippingCost = (int) $data['base_shipping_cost'];

        $this->syncCatalogProductPrice('isi_ulang', $priceIsiUlang, $adminName);
        $this->syncCatalogProductPrice('galon_baru', $priceGalonBaru, $adminName);

        Setting::setValue('price_isi_ulang', $priceIsiUlang, 'pricing');
        Setting::setValue('price_galon_baru', $priceGalonBaru, 'pricing');
        Setting::setValue('base_shipping_cost', $baseShippingCost, 'shipping');

        ActivityLog::record(
            'produk',
            'Ubah Harga & Ongkir',
            'Memperbarui harga: Isi Ulang Rp '.number_format($priceIsiUlang, 0, ',', '.').', Beli Kemasan Rp '.number_format($priceGalonBaru, 0, ',', '.').', Ongkir Rp '.number_format($baseShippingCost, 0, ',', '.')
        );

        return back()->with('success', 'Harga produk dan ongkir antar berhasil disimpan.');
    }

    /**
     * Sinkronisasi perubahan harga ke tabel products & riwayat harga.
     */
    protected function syncCatalogProductPrice(string $code, int $newPrice, string $adminName): void
    {
        if (! Schema::hasTable('products')) {
            return;
        }

        $product = Product::where('code', $code)->first();
        if (! $product) {
            return;
        }

        $oldPrice = (int) $product->price;
        if ($oldPrice !== $newPrice) {
            $product->update(['price' => $newPrice]);
            if (Schema::hasTable('product_price_histories')) {
                ProductPriceHistory::create([
                    'product_id' => $product->id,
                    'old_price' => $oldPrice,
                    'new_price' => $newPrice,
                    'changed_by' => $adminName,
                ]);
            }
        }
    }

    /**
     * Ubah langsung jumlah fisik stok galon (Siap dijual & Kosong) dari kartu Stok Galon.
     */
    public function updateDirectStock(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'stock_water_ready' => ['required', 'integer', 'min:0', 'max:100000'],
            'stock_empty_gallons' => ['required', 'integer', 'min:0', 'max:100000'],
            'stock_damaged_gallons' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ]);

        $newReady = (int) $data['stock_water_ready'];
        $newEmpty = (int) $data['stock_empty_gallons'];
        $newDamaged = isset($data['stock_damaged_gallons']) ? max(0, (int) $data['stock_damaged_gallons']) : (int) Setting::getValue('stock_damaged_gallons', 0);

        $oldReady = (int) Setting::getValue('stock_water_ready', 120);
        $oldEmpty = (int) Setting::getValue('stock_empty_gallons', 85);
        $oldDamaged = (int) Setting::getValue('stock_damaged_gallons', 0);

        $adminName = Auth::user()?->name ?? 'Admin';

        Setting::setValue('stock_water_ready', $newReady, 'stock');
        Setting::setValue('stock_empty_gallons', $newEmpty, 'stock');
        Setting::setValue('stock_damaged_gallons', $newDamaged, 'stock');

        if ($newReady !== $oldReady) {
            $diffReady = $newReady - $oldReady;
            StockLog::create([
                'stock_type' => 'air_siap_jual',
                'movement_type' => 'penyesuaian',
                'quantity' => $diffReady,
                'balance_after' => $newReady,
                'description' => 'Penyesuaian fisik galon terisi di depot',
                'created_by' => $adminName,
            ]);
        }

        if ($newEmpty !== $oldEmpty) {
            $diffEmpty = $newEmpty - $oldEmpty;
            StockLog::create([
                'stock_type' => 'galon_kosong',
                'movement_type' => 'penyesuaian',
                'quantity' => $diffEmpty,
                'balance_after' => $newEmpty,
                'description' => 'Penyesuaian fisik galon kosong di depot',
                'created_by' => $adminName,
            ]);
        }

        if ($newDamaged !== $oldDamaged) {
            $diffDamaged = $newDamaged - $oldDamaged;
            StockLog::create([
                'stock_type' => 'galon_kosong',
                'movement_type' => 'penyesuaian',
                'quantity' => -$diffDamaged,
                'balance_after' => $newEmpty,
                'description' => 'Penyesuaian galon rusak / afkir',
                'created_by' => $adminName,
            ]);
        }

        // Perbarui jumlah galon bulan ini untuk agen jika dikirim dari form ubah stok
        if ($request->has('agent_gallons') && is_array($request->input('agent_gallons'))) {
            foreach ($request->input('agent_gallons') as $agentId => $gQty) {
                $cleanedG = (int) preg_replace('/[^\d]/', '', (string) $gQty);
                Agent::where('id', $agentId)->update(['monthly_gallons' => max(0, $cleanedG)]);
            }
        }

        // Perbarui jumlah galon dititipkan (wadah) untuk agen jika dikirim dari form ubah stok
        if ($request->has('agent_loaned_gallons') && is_array($request->input('agent_loaned_gallons'))) {
            foreach ($request->input('agent_loaned_gallons') as $agentId => $lQty) {
                $cleanedL = (int) preg_replace('/[^\d]/', '', (string) $lQty);
                Agent::where('id', $agentId)->update(['loaned_gallons' => max(0, $cleanedL)]);
            }
        }

        ActivityLog::record(
            'stok',
            'Penyesuaian Inventaris Galon',
            "Ubah fisik galon: Terisi {$oldReady} -> {$newReady}, Kosong {$oldEmpty} -> {$newEmpty}, Rusak {$oldDamaged} -> {$newDamaged}."
        );

        return back()->with('success', 'Inventaris galon depot dan galon agen berhasil diperbarui.');
    }

    /**
     * Mereset angka Inventaris Galon Fisik (kosong, terisi, rusak) ke 0 dengan konfirmasi RESET.
     */
    public function resetPhysicalStock(Request $request): RedirectResponse
    {
        $request->validate([
            'confirm_text' => ['required', 'string'],
        ]);

        if (strtoupper(trim((string) $request->input('confirm_text'))) !== 'RESET') {
            return redirect()
                ->route('admin.products-stock.index')
                ->with('error', 'Ketik RESET untuk mengonfirmasi reset inventaris galon fisik.');
        }

        $adminName = Auth::user()?->name ?? 'Admin';

        Setting::setValue('stock_empty_gallons', 0, 'stock');
        Setting::setValue('stock_water_ready', 0, 'stock');
        Setting::setValue('stock_damaged_gallons', 0, 'stock');

        ActivityLog::record(
            'stok',
            'Reset Inventaris Galon Fisik',
            "Inventaris galon fisik (kosong, terisi, rusak) direset ke 0 oleh {$adminName}."
        );

        return redirect()
            ->route('admin.products-stock.index')
            ->with('success', 'Inventaris galon fisik berhasil direset ke 0.');
    }

    /**
     * Catat perubahan inventaris fisik galon.
     */
    public function recordStockChange(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'event_type' => ['required', Rule::in([
                'galon_diisi',
                'beli_galon_baru',
                'galon_keluar',
                'kembali_pelanggan',
                'kirim_agen',
                'update_galon_agen',
                'titip_galon_agen',
                'tarik_galon_agen',
                'galon_rusak',
                'penyesuaian_siap',
                'penyesuaian_kosong',
            ])],
            'quantity' => ['required', 'integer', 'min:0', 'max:10000'],
            'agent_id' => ['nullable', 'integer'],
        ]);

        $qty = (int) $data['quantity'];
        $ready = (int) Setting::getValue('stock_water_ready', 120);
        $empty = (int) Setting::getValue('stock_empty_gallons', 85);

        [$stockType, $movementType, $delta, $balanceAfter, $description] = match ($data['event_type']) {
            'galon_diisi' => (function () use (&$ready, &$empty, $qty): array {
                $ready += $qty;
                $empty = max(0, $empty - $qty);
                Setting::setValue('stock_water_ready', $ready, 'stock');
                Setting::setValue('stock_empty_gallons', $empty, 'stock');

                return ['air_siap_jual', 'masuk', $qty, $ready, 'Pengisian galon di depot'];
            })(),
            'beli_galon_baru' => (function () use (&$empty, $qty): array {
                $empty += $qty;
                Setting::setValue('stock_empty_gallons', $empty, 'stock');

                return ['galon_kosong', 'masuk', $qty, $empty, 'Beli galon baru (tambah aset depot)'];
            })(),
            'kembali_pelanggan' => (function () use (&$empty, $qty): array {
                $empty += $qty;
                Setting::setValue('stock_empty_gallons', $empty, 'stock');

                return ['galon_kosong', 'masuk', $qty, $empty, "Galon kosong kembali dari pelanggan (+{$qty} galon)"];
            })(),
            'galon_keluar' => (function () use (&$ready, $qty, $request): array {
                $ready = max(0, $ready - $qty);
                Setting::setValue('stock_water_ready', $ready, 'stock');

                $desc = 'Galon terisi diantar / keluar manual';
                if ($request->filled('agent_id')) {
                    $agent = Agent::find($request->input('agent_id'));
                    if ($agent) {
                        $agent->increment('monthly_gallons', $qty);
                        $desc = "Galon terisi diantar ke agen {$agent->name} (+{$qty} galon)";
                    }
                }

                return ['air_siap_jual', 'keluar', -$qty, $ready, $desc];
            })(),
            'kirim_agen' => (function () use (&$ready, $qty, $request): array {
                $ready = max(0, $ready - $qty);
                Setting::setValue('stock_water_ready', $ready, 'stock');

                $agentName = 'Agen';
                if ($request->filled('agent_id')) {
                    $agent = Agent::find($request->input('agent_id'));
                    if ($agent) {
                        $agent->increment('monthly_gallons', $qty);
                        $agentName = $agent->name;
                    }
                }

                return ['air_siap_jual', 'keluar', -$qty, $ready, "Kirim / Penjualan ke agen {$agentName} (+{$qty} galon)"];
            })(),
            'update_galon_agen' => (function () use ($ready, $qty, $request): array {
                $agentName = 'Agen';
                $diff = 0;
                if ($request->filled('agent_id')) {
                    $agent = Agent::find($request->input('agent_id'));
                    if ($agent) {
                        $oldG = (int) $agent->monthly_gallons;
                        $agent->update(['monthly_gallons' => $qty]);
                        $agentName = $agent->name;
                        $diff = $qty - $oldG;

                        return ['air_siap_jual', 'penyesuaian', $diff, $ready, "Ubah galon bulan ini {$agentName}: {$oldG} -> {$qty} galon"];
                    }
                }

                return ['air_siap_jual', 'penyesuaian', 0, $ready, "Ubah galon bulan ini agen menjadi {$qty} galon"];
            })(),
            'titip_galon_agen' => (function () use (&$empty, $qty, $request): array {
                $empty = max(0, $empty - $qty);
                Setting::setValue('stock_empty_gallons', $empty, 'stock');

                $agentName = 'Agen';
                if ($request->filled('agent_id')) {
                    $agent = Agent::find($request->input('agent_id'));
                    if ($agent) {
                        $agent->increment('loaned_gallons', $qty);
                        $agentName = $agent->name;
                    }
                }

                return ['galon_kosong', 'keluar', -$qty, $empty, "Titip wadah galon ke agen {$agentName} (+{$qty} galon)"];
            })(),
            'tarik_galon_agen' => (function () use (&$empty, $qty, $request): array {
                $empty += $qty;
                Setting::setValue('stock_empty_gallons', $empty, 'stock');

                $agentName = 'Agen';
                if ($request->filled('agent_id')) {
                    $agent = Agent::find($request->input('agent_id'));
                    if ($agent) {
                        $agent->update(['loaned_gallons' => max(0, (int) $agent->loaned_gallons - $qty)]);
                        $agentName = $agent->name;
                    }
                }

                return ['galon_kosong', 'masuk', $qty, $empty, "Tarik wadah galon dari agen {$agentName} (-{$qty} galon)"];
            })(),
            'galon_rusak' => (function () use (&$empty, $qty): array {
                $empty = max(0, $empty - $qty);
                Setting::setValue('stock_empty_gallons', $empty, 'stock');
                $damaged = (int) Setting::getValue('stock_damaged_gallons', 0) + $qty;
                Setting::setValue('stock_damaged_gallons', $damaged, 'stock');

                return ['galon_kosong', 'keluar', -$qty, $empty, "Galon rusak / afkir ({$qty} galon)"];
            })(),
            'penyesuaian_siap' => (function () use (&$ready, $qty): array {
                $diff = $qty - $ready;
                $ready = $qty;
                Setting::setValue('stock_water_ready', $ready, 'stock');

                return ['air_siap_jual', 'penyesuaian', $diff, $ready, 'Penyesuaian fisik galon terisi di depot'];
            })(),
            'penyesuaian_kosong' => (function () use (&$empty, $qty): array {
                $diff = $qty - $empty;
                $empty = $qty;
                Setting::setValue('stock_empty_gallons', $empty, 'stock');

                return ['galon_kosong', 'penyesuaian', $diff, $empty, 'Penyesuaian fisik galon kosong di depot'];
            })(),
        };

        $adminName = Auth::user()?->name ?? 'Admin';

        StockLog::create([
            'stock_type' => $stockType,
            'movement_type' => $movementType,
            'quantity' => $delta,
            'balance_after' => $balanceAfter,
            'description' => $description,
            'created_by' => $adminName,
        ]);

        ActivityLog::record(
            'stok',
            $description,
            "{$description}: {$qty} galon. Siap dijual: {$ready} galon, Kosong: {$empty} galon."
        );

        return back()->with('success', "{$description} ({$qty} galon) berhasil dicatat.");
    }

    /**
     * Menambahkan data barang baru ke tabel Data Barang.
     */
    public function storeInventoryItem(Request $request): RedirectResponse
    {
        $request->merge([
            'code' => strtoupper(trim((string) $request->input('code'))),
        ]);

        $data = $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('inventory_items', 'code')],
            'name' => ['required', 'string', 'max:150'],
            'unit' => ['required', 'string', 'max:30'],
            'purchase_price' => ['required', 'integer', 'min:0', 'max:100000000'],
            'selling_price' => ['required', 'integer', 'min:0', 'max:100000000'],
        ], [
            'code.unique' => 'Kode barang tersebut sudah terdaftar.',
        ]);

        $item = InventoryItem::create([
            'code' => $data['code'],
            'name' => $data['name'],
            'unit' => $data['unit'],
            'purchase_price' => (int) $data['purchase_price'],
            'selling_price' => (int) $data['selling_price'],
            'sort_order' => ((int) InventoryItem::max('sort_order')) + 1,
        ]);

        ActivityLog::record(
            'produk',
            'Tambah Data Barang',
            "Menambahkan barang {$item->code} ({$item->name}) — Beli Rp ".number_format($item->purchase_price, 0, ',', '.').', Jual Rp '.number_format($item->selling_price, 0, ',', '.')
        );

        return back()->with('success', "Barang {$item->code} ({$item->name}) berhasil ditambahkan.");
    }

    /**
     * Memperbarui data barang yang dipilih.
     */
    public function updateInventoryItem(Request $request, InventoryItem $item): RedirectResponse
    {
        $request->merge([
            'code' => strtoupper(trim((string) $request->input('code'))),
        ]);

        $data = $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('inventory_items', 'code')->ignore($item->id)],
            'name' => ['required', 'string', 'max:150'],
            'unit' => ['required', 'string', 'max:30'],
            'purchase_price' => ['required', 'integer', 'min:0', 'max:100000000'],
            'selling_price' => ['required', 'integer', 'min:0', 'max:100000000'],
        ], [
            'code.unique' => 'Kode barang tersebut sudah digunakan barang lain.',
        ]);

        $item->update([
            'code' => $data['code'],
            'name' => $data['name'],
            'unit' => $data['unit'],
            'purchase_price' => (int) $data['purchase_price'],
            'selling_price' => (int) $data['selling_price'],
        ]);

        ActivityLog::record(
            'produk',
            'Ubah Data Barang',
            "Memperbarui barang {$item->code} ({$item->name}) — Beli Rp ".number_format($item->purchase_price, 0, ',', '.').', Jual Rp '.number_format($item->selling_price, 0, ',', '.').', Keuntungan Rp '.number_format($item->profit(), 0, ',', '.')
        );

        return back()->with('success', "Data barang {$item->code} ({$item->name}) berhasil diperbarui.");
    }

    /**
     * Menghapus data barang dari daftar.
     */
    public function destroyInventoryItem(InventoryItem $item): RedirectResponse
    {
        $code = $item->code;
        $name = $item->name;
        $item->delete();

        ActivityLog::record(
            'produk',
            'Hapus Data Barang',
            "Menghapus barang {$code} ({$name})"
        );

        return back()->with('success', "Barang {$code} ({$name}) berhasil dihapus.");
    }

    public function adjustStock(Request $request)
    {
        $data = $request->validate([
            'stock_type' => ['required', Rule::in(['air_siap_jual', 'galon_kosong'])],
            'movement_type' => ['required', Rule::in(['masuk', 'keluar', 'penyesuaian'])],
            'quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'description' => ['required', 'string', 'max:255'],
        ]);

        $settingKey = $data['stock_type'] === 'air_siap_jual' ? 'stock_water_ready' : 'stock_empty_gallons';
        $currentBalance = (int) Setting::getValue($settingKey, 0);
        $qty = (int) $data['quantity'];

        if ($data['movement_type'] === 'masuk') {
            $newBalance = $currentBalance + $qty;
            $delta = $qty;
        } elseif ($data['movement_type'] === 'keluar') {
            $newBalance = max(0, $currentBalance - $qty);
            $delta = -$qty;
        } else {
            // Penyesuaian manual langsung menetapkan jumlah stok fisik saat ini
            $newBalance = $qty;
            $delta = $newBalance - $currentBalance;
        }

        Setting::setValue($settingKey, $newBalance, 'stock');

        $adminName = Auth::user()?->name ?? 'Admin';

        StockLog::create([
            'stock_type' => $data['stock_type'],
            'movement_type' => $data['movement_type'],
            'quantity' => $delta,
            'balance_after' => $newBalance,
            'description' => $data['description'],
            'created_by' => $adminName,
        ]);

        ActivityLog::record(
            'stok',
            'Mutasi Stok',
            "Mutasi {$data['stock_type']} ({$data['movement_type']}): {$delta} galon. Saldo akhir: {$newBalance} galon. Ket: {$data['description']}"
        );

        return back()->with('success', "Stok berhasil diperbarui. Saldo saat ini: {$newBalance} galon.");
    }

    public function storeLoan(Request $request)
    {
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:100'],
            'customer_phone' => ['required', 'string', 'max:25'],
            'quantity_loaned' => ['required', 'integer', 'min:1', 'max:200'],
            'loan_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $loan = GallonLoan::create([
            'customer_name' => $data['customer_name'],
            'customer_phone' => Order::normalizePhone($data['customer_phone']),
            'quantity_loaned' => (int) $data['quantity_loaned'],
            'quantity_returned' => 0,
            'loan_date' => $data['loan_date'],
            'status' => 'dipinjam',
            'notes' => $data['notes'] ?? 'Pencatatan manual pinjaman galon Beli Kemasan',
        ]);

        ActivityLog::record(
            'stok',
            'Catat Pinjaman Galon',
            "Mencatat pinjaman {$loan->quantity_loaned} galon a.n. {$loan->customer_name} ({$loan->customer_phone})"
        );

        return back()->with('success', "Data pinjaman galon a.n. {$loan->customer_name} berhasil dicatat.");
    }

    public function returnLoan(Request $request, GallonLoan $loan)
    {
        $remaining = $loan->remainingQty();

        $data = $request->validate([
            'return_qty' => ['required', 'integer', 'min:1', 'max:'.max(1, $remaining)],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $returnQty = (int) $data['return_qty'];
        $newReturned = min($loan->quantity_loaned, $loan->quantity_returned + $returnQty);
        $newStatus = $newReturned >= $loan->quantity_loaned ? 'kembali' : 'sebagian_kembali';

        $loan->update([
            'quantity_returned' => $newReturned,
            'returned_date' => now()->toDateString(),
            'status' => $newStatus,
            'notes' => $data['notes'] ?: $loan->notes,
        ]);

        // Tambahkan kembali ke stok galon kosong depot
        $emptyStock = (int) Setting::getValue('stock_empty_gallons', 85);
        $newEmptyStock = $emptyStock + $returnQty;
        Setting::setValue('stock_empty_gallons', $newEmptyStock, 'stock');

        StockLog::create([
            'stock_type' => 'galon_kosong',
            'movement_type' => 'masuk',
            'quantity' => $returnQty,
            'balance_after' => $newEmptyStock,
            'description' => "Pengembalian galon pinjam dari {$loan->customer_name} ({$loan->customer_phone})",
            'created_by' => Auth::user()?->name ?? 'Admin',
        ]);

        ActivityLog::record(
            'stok',
            'Pengembalian Galon Pinjam',
            "Pelanggan {$loan->customer_name} mengembalikan {$returnQty} galon pinjam. Status: {$newStatus}"
        );

        return back()->with('success', "{$returnQty} galon pinjam dari {$loan->customer_name} telah tercatat kembali ke stok galon kosong.");
    }

    /**
     * Hapus satu baris catatan riwayat stok (tidak mengubah angka stok saat ini).
     */
    public function destroyStockLog(StockLog $stockLog): RedirectResponse
    {
        $user = Auth::user();
        if ($user && method_exists($user, 'isManager') && $user->isManager()) {
            return back()->with('error', 'Akun Manager hanya memiliki akses baca saja.');
        }

        $desc = $stockLog->description ?: $stockLog->stockTypeLabel();
        $qty = (int) $stockLog->quantity;

        $stockLog->delete();

        $adminName = $user?->name ?? 'Admin';
        ActivityLog::record(
            'stok',
            'Hapus Riwayat Stok',
            "Menghapus 1 catatan riwayat stok ({$desc}, {$qty} galon) oleh {$adminName}."
        );

        return redirect()->route('admin.products-stock.index')->with('success', 'Catatan riwayat stok berhasil dihapus.');
    }

    /**
     * Reset / kosongkan seluruh riwayat stok (tidak mengubah angka stok saat ini).
     */
    public function resetStockLogs(): RedirectResponse
    {
        $user = Auth::user();
        if ($user && method_exists($user, 'isManager') && $user->isManager()) {
            return back()->with('error', 'Akun Manager hanya memiliki akses baca saja.');
        }

        $deletedCount = StockLog::query()->delete();

        $adminName = $user?->name ?? 'Admin';
        ActivityLog::record(
            'stok',
            'Reset Riwayat Stok',
            "Mereset seluruh riwayat stok ({$deletedCount} catatan dihapus) oleh {$adminName}."
        );

        return redirect()->route('admin.products-stock.index')->with('success', "Seluruh riwayat stok ({$deletedCount} catatan) berhasil direset.");
    }
}
