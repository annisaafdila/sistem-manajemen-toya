<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\GallonLoan;
use App\Models\InventoryItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminKasirController extends Controller
{
    /**
     * Menampilkan antarmuka kasir (POS) depot TOYA+.
     */
    public function index(Request $request): View
    {
        $nextCustomerCode = Customer::generateCustomerCode();

        // Ambil daftar pinjaman galon aktif per nomor telepon pelanggan
        $activeLoansMap = [];
        if (Schema::hasTable('gallon_loans')) {
            $rawLoans = GallonLoan::whereIn('status', ['dipinjam', 'sebagian_kembali'])->get();
            foreach ($rawLoans as $loan) {
                $normPhone = Order::normalizePhone($loan->customer_phone);
                $activeLoansMap[$normPhone] = ($activeLoansMap[$normPhone] ?? 0) + $loan->remainingQty();
            }
        }

        // Ambil daftar pelanggan aktif terbaru untuk pencarian cepat & autofill kasir
        $rawCustomers = Customer::query()
            ->orderByDesc('updated_at')
            ->limit(250)
            ->get();

        $quickCustomers = [];
        $preselectedCustomer = null;
        $requestedCustomerId = $request->query('customer_id');

        foreach ($rawCustomers as $c) {
            $lastOrder = null;
            $hasAnyOrder = false;
            try {
                $lastOrder = $c->ordersById()->whereNotIn('status', ['menunggu_konfirmasi', 'dibatalkan'])->latest('created_at')->first()
                    ?: $c->orders()->whereNotIn('status', ['menunggu_konfirmasi', 'dibatalkan'])->latest('created_at')->first();
                if (! $lastOrder) {
                    $hasAnyOrder = $c->ordersById()->exists() || $c->orders()->exists();
                }
            } catch (\Throwable) {
            }

            // Jangan tampilkan pelanggan yang seluruh pesanannya masih menunggu ACC / dibatalkan
            if (! $lastOrder && $hasAnyOrder) {
                continue;
            }

            $lastOrderDiff = $lastOrder && $lastOrder->created_at
                ? $lastOrder->created_at->diffForHumans()
                : 'Belum ada riwayat';

            $usualPrice = $lastOrder?->unit_price
                ?: ($lastOrder?->items()->first()?->unit_price ?: 7000);

            $normCustPhone = Order::normalizePhone($c->phone);
            $activeLoanGallons = $activeLoansMap[$normCustPhone] ?? 0;
            $unpaidReceivable = $c->unpaidReceivables();
            $unpaidCount = $c->unpaidOrdersCount();

            $itemData = [
                'id' => $c->id,
                'customer_code' => $c->customer_code ?: 'CU-'.$c->id,
                'name' => $c->name,
                'phone' => $c->phone,
                'display_phone' => preg_match('/^WALKIN-/i', (string) $c->phone) ? '-' : $c->phone,
                'gender' => $c->gender,
                'gender_label' => $c->genderLabel() ?: '-',
                'last_order_diff' => $lastOrderDiff,
                'usual_price' => (int) $usualPrice,
                'usual_price_formatted' => number_format((int) $usualPrice, 0, ',', '.'),
                'active_loan_gallons' => (int) $activeLoanGallons,
                'unpaid_receivable' => $unpaidReceivable,
                'unpaid_receivable_formatted' => number_format($unpaidReceivable, 0, ',', '.'),
                'unpaid_orders_count' => $unpaidCount,
            ];

            $quickCustomers[] = $itemData;

            if ($requestedCustomerId && (string) $c->id === (string) $requestedCustomerId) {
                $preselectedCustomer = $itemData;
            }
        }

        // Ambil produk bawaan TOYA+ untuk tombol cepat (Isi Ulang 6k, 7k, 8k, Beli Kemasan 10k)
        $quickProducts = [
            [
                'code' => 'TY-102',
                'name' => 'Isi Ulang',
                'full_name' => 'Air Isi Ulang Toya+ 6k',
                'price' => 6000,
                'price_formatted' => '6.000',
                'type' => 'isi_ulang',
            ],
            [
                'code' => 'TY-101',
                'name' => 'Isi Ulang',
                'full_name' => 'Air Isi Ulang Toya+ 7k',
                'price' => 7000,
                'price_formatted' => '7.000',
                'type' => 'isi_ulang',
            ],
            [
                'code' => 'TY-104',
                'name' => 'Isi Ulang',
                'full_name' => 'Air Isi Ulang Toya+ 8k',
                'price' => 8000,
                'price_formatted' => '8.000',
                'type' => 'isi_ulang',
            ],
            [
                'code' => 'TY-105',
                'name' => 'Beli Kemasan',
                'full_name' => 'Air Isi Ulang Toya+ 10k',
                'price' => 10000,
                'price_formatted' => '10.000',
                'type' => 'isi_ulang',
            ],
        ];

        // Produk lainnya (Galon Kran, Galon Baru, Air 5k, dll)
        $otherProducts = [
            [
                'code' => 'TY-103',
                'name' => 'Air Isi Ulang Toya+ 5k',
                'price' => 5000,
                'price_formatted' => '5.000',
                'type' => 'isi_ulang',
            ],
            [
                'code' => 'TY-201',
                'name' => 'Galon Toya+ Kran',
                'price' => 45000,
                'price_formatted' => '45.000',
                'type' => 'galon_baru',
            ],
            [
                'code' => 'TY-202',
                'name' => 'Galon + Air Isi Ulang Toya+',
                'price' => 50000,
                'price_formatted' => '50.000',
                'type' => 'galon_baru',
            ],
            [
                'code' => 'TY-203',
                'name' => 'Galon + Air Isi Ulang Toya+ (Refill)',
                'price' => 45000,
                'price_formatted' => '45.000',
                'type' => 'galon_baru',
            ],
        ];

        // Sinkronisasi dengan database jika ada InventoryItem tambahan
        try {
            if (Schema::hasTable('inventory_items')) {
                $dbItems = InventoryItem::orderBy('sort_order')->get();
                if ($dbItems->isNotEmpty()) {
                    $otherProducts = [];
                    foreach ($dbItems as $dbIt) {
                        $isQuick = in_array($dbIt->code, ['TY-101', 'TY-102', 'TY-104', 'TY-105'], true);
                        if (! $isQuick) {
                            $otherProducts[] = [
                                'code' => $dbIt->code,
                                'name' => $dbIt->name,
                                'price' => (int) $dbIt->selling_price,
                                'price_formatted' => number_format((int) $dbIt->selling_price, 0, ',', '.'),
                                'type' => str_starts_with($dbIt->code, 'TY-1') ? 'isi_ulang' : 'galon_baru',
                            ];
                        }
                    }
                }
            }
        } catch (\Throwable) {
        }

        return view('admin.kasir.index', [
            'nextCustomerCode' => $nextCustomerCode,
            'quickCustomers' => $quickCustomers,
            'preselectedCustomer' => $preselectedCustomer,
            'quickProducts' => $quickProducts,
            'otherProducts' => $otherProducts,
            'flashNota' => session('flash_nota_data'),
        ]);
    }

    /**
     * Endpoint live search pelanggan untuk modal kasir.
     */
    public function searchCustomers(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));

        $query = Customer::query();

        if ($q !== '') {
            $query->where(function ($b) use ($q): void {
                $b->where('name', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%")
                    ->orWhere('customer_code', 'like', "%{$q}%");
            });
        }

        $customers = $query->orderByDesc('updated_at')
            ->limit(20)
            ->get();

        $results = $customers->map(function ($c): array {
            $lastOrder = null;
            try {
                $lastOrder = $c->ordersById()->latest('created_at')->first()
                    ?: $c->orders()->latest('created_at')->first();
            } catch (\Throwable) {
            }

            $lastOrderDiff = $lastOrder && $lastOrder->created_at
                ? $lastOrder->created_at->diffForHumans()
                : 'Belum ada riwayat';

            $usualPrice = $lastOrder?->unit_price
                ?: ($lastOrder?->items()->first()?->unit_price ?: 7000);

            $unpaidReceivable = $c->unpaidReceivables();
            $unpaidCount = $c->unpaidOrdersCount();

            return [
                'id' => $c->id,
                'customer_code' => $c->customer_code ?: 'CU-'.$c->id,
                'name' => $c->name,
                'phone' => $c->phone,
                'display_phone' => preg_match('/^WALKIN-/i', (string) $c->phone) ? '-' : $c->phone,
                'gender' => $c->gender,
                'gender_label' => $c->genderLabel() ?: '-',
                'last_order_diff' => $lastOrderDiff,
                'usual_price' => (int) $usualPrice,
                'usual_price_formatted' => number_format((int) $usualPrice, 0, ',', '.'),
                'unpaid_receivable' => $unpaidReceivable,
                'unpaid_receivable_formatted' => number_format($unpaidReceivable, 0, ',', '.'),
                'unpaid_orders_count' => $unpaidCount,
            ];
        });

        return response()->json($results);
    }

    /**
     * Menyimpan transaksi penjualan kasir langsung, mencetak nota, dan memperbarui rekap.
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $customerMode = $request->input('customer_mode', 'existing');

        $rules = [
            'customer_mode' => ['required', Rule::in(['existing', 'new', 'general'])],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_code' => ['nullable', 'string', 'max:30'],
            'items.*.product_name' => ['required', 'string', 'max:100'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000'],
            'items.*.unit_price' => ['required', 'integer', 'min:100', 'max:1000000'],
            'payment_method' => ['required', Rule::in(['tunai', 'qris', 'transfer', 'piutang'])],
            'paid_amount' => ['nullable', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'loan_gallon' => ['nullable'],
            'loan_quantity' => ['nullable', 'integer', 'min:1', 'max:50'],
        ];

        if ($customerMode === 'existing') {
            $rules['selected_customer_id'] = ['required', 'integer', 'exists:customers,id'];
        } elseif ($customerMode === 'new') {
            $rules['customer_name'] = ['required', 'string', 'max:100'];
            $rules['customer_phone'] = ['nullable', 'string', 'max:30'];
            $rules['customer_code'] = ['nullable', 'string', 'max:30'];
            $rules['customer_gender'] = ['nullable', Rule::in(['laki_laki', 'perempuan'])];
        }

        $validated = $request->validate($rules, [
            'items.required' => 'Keranjang belanja masih kosong. Silakan pilih barang terlebih dahulu.',
            'items.min' => 'Keranjang belanja minimal berisi 1 barang.',
            'selected_customer_id.required' => 'Pilih pelanggan lama terlebih dahulu atau ganti ke tab Pelanggan Baru / Umum.',
            'customer_name.required' => 'Nama pelanggan baru wajib diisi.',
            'payment_method.required' => 'Pilih metode pembayaran (Cash, QRIS, Transfer, atau Piutang).',
        ]);

        return DB::transaction(function () use ($request, $validated, $customerMode) {
            // 1. Tentukan Data Pelanggan
            $customer = null;
            if ($customerMode === 'existing') {
                $customer = Customer::find($validated['selected_customer_id']);
            } elseif ($customerMode === 'new') {
                $custCode = ! empty($validated['customer_code'])
                    ? Str::upper(trim((string) $validated['customer_code']))
                    : Customer::generateCustomerCode();

                $phone = ! empty($validated['customer_phone'])
                    ? Order::normalizePhone((string) $validated['customer_phone'])
                    : Customer::makePlaceholderPhone($custCode);

                $customer = Customer::create([
                    'customer_code' => $custCode,
                    'name' => trim((string) $validated['customer_name']),
                    'phone' => $phone,
                    'gender' => $validated['customer_gender'] ?? null,
                    'service_area' => 'Depot',
                    'address' => 'Ambil sendiri di depot',
                    'total_orders' => 0,
                    'total_spent' => 0,
                ]);
            } else {
                // Pelanggan Umum Depot (Walk-in tanpa identitas khusus)
                $customer = Customer::firstOrCreate(
                    ['phone' => '080000000000'],
                    [
                        'customer_code' => 'CU-10000',
                        'name' => 'Pelanggan Umum Depot',
                        'gender' => null,
                        'service_area' => 'Depot',
                        'address' => 'Ambil sendiri di depot',
                        'total_orders' => 0,
                        'total_spent' => 0,
                    ]
                );
            }

            // 2. Kalkulasi Item Keranjang
            $items = $validated['items'];
            $totalAmount = 0;
            $totalQty = 0;
            $qtyIsiUlang = 0;
            $qtyGalonBaru = 0;
            $firstUnitPrice = 7000;

            foreach ($items as $index => $item) {
                $qty = (int) $item['quantity'];
                $price = (int) $item['unit_price'];
                $subtotal = $qty * $price;
                $totalAmount += $subtotal;
                $totalQty += $qty;

                if ($index === 0) {
                    $firstUnitPrice = $price;
                }

                $code = (string) ($item['product_code'] ?? '');
                $name = (string) ($item['product_name'] ?? '');

                if (str_starts_with($code, 'TY-1') || stripos($name, 'isi ulang') !== false) {
                    $qtyIsiUlang += $qty;
                } else {
                    $qtyGalonBaru += $qty;
                }
            }

            $productType = 'isi_ulang';
            if ($qtyIsiUlang > 0 && $qtyGalonBaru > 0) {
                $productType = 'paket_lengkap';
            } elseif ($qtyGalonBaru > 0 && $qtyIsiUlang === 0) {
                $productType = 'galon_baru';
            }

            // 3. Status Pembayaran & Kas
            $paymentMethod = $validated['payment_method'];
            $paidInput = isset($validated['paid_amount']) ? (int) $validated['paid_amount'] : null;

            $paidAmount = 0;
            $paymentStatus = 'belum_dibayar';
            $paidAt = null;

            if ($paymentMethod === 'piutang') {
                $paymentStatus = 'belum_dibayar';
                $paidAmount = 0;
                $paidAt = null;
            } elseif ($paymentMethod === 'tunai') {
                $paidAmount = $paidInput !== null && $paidInput > 0 ? $paidInput : $totalAmount;
                $paymentStatus = $paidAmount >= $totalAmount ? 'lunas' : 'sebagian';
                $paidAt = now();
            } else {
                // QRIS / Transfer langsung lunas sesuai total
                $paidAmount = $totalAmount;
                $paymentStatus = 'lunas';
                $paidAt = now();
            }

            $cashierName = Auth::user()?->name ?? 'Kasir TOYA';
            $orderNumber = 'TY-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));

            // 4. Buat Record Order
            $order = Order::create([
                'order_number' => $orderNumber,
                'customer_id' => $customer->id,
                'customer_name' => $customer->name,
                'customer_phone' => $customer->phone,
                'service_area' => $customer->service_area ?? 'Depot',
                'address' => 'Ambil sendiri di depot',
                'delivery_method' => 'ambil_sendiri',
                'order_source' => 'langsung',
                'status' => 'selesai',
                'payment_method' => $paymentMethod,
                'payment_status' => $paymentStatus,
                'paid_amount' => $paidAmount,
                'paid_at' => $paidAt,
                'shipping_cost' => 0,
                'total' => $totalAmount,
                'quantity' => $totalQty,
                'qty_isi_ulang' => $qtyIsiUlang,
                'qty_galon_baru' => $qtyGalonBaru,
                'product_type' => $productType,
                'unit_price' => $firstUnitPrice,
                'is_manual' => true,
                'cashier_name' => $cashierName,
                'notes' => $validated['notes'] ?? null,
            ]);

            // 5. Simpan Item Detail ke OrderItems
            foreach ($items as $item) {
                $qty = (int) $item['quantity'];
                $price = (int) $item['unit_price'];
                $subtotal = $qty * $price;

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_code' => $item['product_code'] ?? null,
                    'product_name' => $item['product_name'],
                    'quantity' => $qty,
                    'unit_price' => $price,
                    'subtotal' => $subtotal,
                ]);
            }

            // 6. Generate Nomor Nota Resmi
            $order->ensureInvoiceNumber($cashierName);

            // 7. Update Riwayat Akumulasi Pelanggan
            $customer->increment('total_orders', 1);
            $customer->increment('total_spent', $totalAmount);

            // 7b. Catat Pinjam Galon Kosong jika dicentang oleh Kasir
            $isLoan = $request->boolean('loan_gallon');
            $loanQty = (int) $request->input('loan_quantity', 0);
            if ($isLoan && $loanQty <= 0) {
                $loanQty = $qtyIsiUlang > 0 ? $qtyIsiUlang : 1;
            }
            if ($isLoan && $loanQty > 0 && Schema::hasTable('gallon_loans')) {
                GallonLoan::create([
                    'customer_id' => $customer->id,
                    'order_id' => $order->id,
                    'customer_name' => $customer->name,
                    'customer_phone' => $customer->phone,
                    'quantity_loaned' => $loanQty,
                    'quantity_returned' => 0,
                    'loan_date' => now()->toDateString(),
                    'status' => 'dipinjam',
                    'notes' => 'Pinjam galon saat transaksi kasir '.$order->invoice_number,
                ]);

                try {
                    $curEmpty = (int) Setting::getValue('stock_empty_gallons', 85);
                    Setting::setValue('stock_empty_gallons', max(0, $curEmpty - $loanQty), 'stock');
                } catch (\Throwable) {
                }
            }

            // 8. Catat Logbook Aktivitas
            ActivityLog::record(
                'pesanan',
                'Kasir Depot',
                "Transaksi kasir {$order->invoice_number} ({$order->order_number}) berhasil dicatat untuk {$customer->name} senilai Rp ".number_format($totalAmount, 0, ',', '.'),
                $order->order_number
            );

            // 9. Format Data Nota Thermal
            $changeAmount = ($paymentMethod === 'tunai' && $paidAmount > $totalAmount)
                ? ($paidAmount - $totalAmount)
                : 0;

            $orderDateOnly = $order->created_at ? $order->created_at->toDateString() : now()->toDateString();
            $queueNo = Order::whereDate('created_at', $orderDateOnly)->where('id', '<=', $order->id)->count();
            if ($queueNo <= 0) {
                $queueNo = 1;
            }

            $settings = Setting::getAllMerged();
            $depotAddress = trim((string) ($settings['receipt_address'] ?? ''))
                ?: (trim((string) ($settings['depot_address'] ?? '')) ?: 'Jl. Wayu, Tritih, Cilacap');
            $storePhone = trim((string) ($settings['receipt_phone'] ?? ''))
                ?: (trim((string) ($settings['admin_wa'] ?? '')) ?: '0812-0000-0000');
            $receiptFooter = trim((string) ($settings['receipt_footer_note'] ?? ''))
                ?: 'Terimakasih telah memilih toya';

            $notaData = [
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'invoice_number' => $order->invoice_number,
                'queue_no' => $queueNo,
                'date_str' => Carbon::now()->translatedFormat('d M Y'),
                'time_str' => Carbon::now()->format('H:i'),
                'customer_name' => $order->customer_name,
                'customer_phone' => $order->customer_phone,
                'operator' => $order->cashier_name ?: 'Kasir TOYA',
                'courier_name' => $order->courier_name ?: ($order->delivery_method === 'ambil_sendiri' ? 'Ambil Sendiri' : 'Belum ditentukan'),
                'delivery_method' => $order->delivery_method,
                'delivery_method_label' => $order->delivery_method === 'diantar' ? 'Diantar' : 'Ambil Sendiri',
                'destination' => $order->service_area ?: ($order->address ?: '-'),
                'items' => $order->items->map(fn ($it): array => [
                    'name' => $it->product_name,
                    'code' => $it->product_code,
                    'qty' => $it->quantity,
                    'price' => $it->unit_price,
                    'price_formatted' => number_format($it->unit_price, 0, ',', '.'),
                    'subtotal' => $it->subtotal,
                    'subtotal_formatted' => number_format($it->subtotal, 0, ',', '.'),
                ])->toArray(),
                'subtotal' => (int) $totalAmount,
                'shipping_cost' => (int) $order->shipping_cost,
                'total' => $order->total,
                'total_formatted' => number_format($order->total, 0, ',', '.'),
                'payment_method' => $order->payment_method,
                'payment_method_label' => match ($order->payment_method) {
                    'tunai' => 'Cash',
                    'qris' => 'QRIS',
                    'transfer' => 'Transfer',
                    'piutang' => 'Piutang',
                    default => ucfirst($order->payment_method),
                },
                'payment_status' => $order->payment_status,
                'paid_amount' => $order->paid_amount ?: $order->total,
                'paid_amount_formatted' => number_format($order->paid_amount ?: $order->total, 0, ',', '.'),
                'change_amount' => $changeAmount,
                'change_amount_formatted' => number_format($changeAmount, 0, ',', '.'),
                'remaining_receivable' => (int) $order->remainingReceivable(),
                'depot_address' => $depotAddress,
                'store_phone' => $storePhone,
                'footer_text' => $receiptFooter,
                'print_url' => route('admin.orders.print-invoice', ['order' => $order->id, 'format' => 'thermal58', 'autoprint' => '1']),
                'print_url_58' => route('admin.orders.print-invoice', ['order' => $order->id, 'format' => 'thermal58', 'autoprint' => '1']),
                'print_url_80' => route('admin.orders.print-invoice', ['order' => $order->id, 'format' => 'thermal80', 'autoprint' => '1']),
                'has_real_wa' => $order->resolvedRealPhone() !== null,
                'wa_url' => $order->whatsappNotaUrl($cashierName),
            ];

            if ($request->expectsJson() || $request->isXmlHttpRequest()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Transaksi kasir berhasil disimpan.',
                    'nota_data' => $notaData,
                ]);
            }

            return redirect()
                ->route('admin.kasir.index')
                ->with('success', 'Transaksi kasir berhasil dicatat!')
                ->with('flash_nota_data', $notaData);
        });
    }

    /**
     * Mencatat pengembalian galon pinjaman dari pelanggan langsung di kasir POS.
     */
    public function returnLoanKasir(Request $request): JsonResponse
    {
        $request->validate([
            'customer_phone' => ['required', 'string'],
            'return_qty' => ['required', 'integer', 'min:1'],
        ]);

        $rawPhone = trim($request->customer_phone);
        $normPhone = Order::normalizePhone($rawPhone);
        $phone = $rawPhone;
        $loans = GallonLoan::where(function ($q) use ($rawPhone, $normPhone) {
            $q->where('customer_phone', $rawPhone)
                ->orWhere('customer_phone', $normPhone);
        })
            ->whereIn('status', ['dipinjam', 'sebagian_kembali'])
            ->orderBy('id', 'asc')
            ->get();

        if ($loans->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'Tidak ditemukan catatan pinjaman galon aktif untuk nomor ini.'], 404);
        }

        $rem = (int) $request->return_qty;
        $actualReturned = 0;

        foreach ($loans as $loan) {
            if ($rem <= 0) {
                break;
            }
            $can = $loan->remainingQty();
            $qty = min($rem, $can);
            $newRet = $loan->quantity_returned + $qty;
            $newStatus = $newRet >= $loan->quantity_loaned ? 'kembali' : 'sebagian_kembali';

            $loan->update([
                'quantity_returned' => $newRet,
                'returned_date' => now()->toDateString(),
                'status' => $newStatus,
            ]);

            $rem -= $qty;
            $actualReturned += $qty;
        }

        try {
            $curEmpty = (int) Setting::getValue('stock_empty_gallons', 85);
            Setting::setValue('stock_empty_gallons', $curEmpty + $actualReturned, 'stock');
        } catch (\Throwable) {
        }

        $cashierName = Auth::user()?->name ?? 'Kasir';
        ActivityLog::record(
            'stok',
            'Pengembalian Galon Pinjaman Kasir',
            "Kasir {$cashierName} menerima pengembalian {$actualReturned} galon kosong dari pelanggan ({$phone})."
        );

        $newActiveTotal = (int) GallonLoan::where('customer_phone', $phone)
            ->whereIn('status', ['dipinjam', 'sebagian_kembali'])
            ->selectRaw('COALESCE(SUM(quantity_loaned - quantity_returned), 0) as rem')
            ->value('rem');

        return response()->json([
            'success' => true,
            'message' => "Berhasil mencatat pengembalian {$actualReturned} galon kosong dari pelanggan.",
            'returned_qty' => $actualReturned,
            'remaining_loans' => $newActiveTotal,
        ]);
    }
}
