<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\GallonLoan;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\ServiceArea;
use App\Models\Setting;
use App\Support\AdminBootstrap;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    /**
     * Menampilkan beranda TOYA+ beserta drawer keranjang pemesanan.
     */
    public function home(Request $request): View
    {
        return view('welcome', $this->checkoutViewData($request->query('produk')));
    }

    /**
     * Menampilkan formulir pemesanan.
     */
    public function create(Request $request): View
    {
        return view('checkout', $this->checkoutViewData($request->query('produk')));
    }

    /**
     * Menyiapkan data katalog, harga aktif, area layanan, dan pengaturan untuk form keranjang.
     *
     * @return array<string, mixed>
     */
    protected function checkoutViewData(?string $preselectedProduct = null): array
    {
        $areaShippingCosts = [];

        try {
            if (Schema::hasTable('service_areas')) {
                $areaShippingCosts = ServiceArea::where('is_active', true)
                    ->pluck('shipping_cost', 'desa')
                    ->map(fn ($cost): int => max(0, (int) $cost))
                    ->toArray();
            }
        } catch (\Throwable) {
        }

        return [
            'serviceAreas' => Order::serviceAreas(),
            'areaShippingCosts' => $areaShippingCosts,
            'freeShippingMinQty' => Order::freeShippingMinQty(),
            'baseShippingCost' => Order::baseShippingCost(),
            'priceIsiUlang' => Order::currentPriceIsiUlang(),
            'priceGalonBaru' => Order::currentPriceGalonBaru(),
            'bankInfo' => Order::bankInfo(),
            'qrisImage' => Order::qrisImagePath(),
            'turnstileSiteKey' => config('services.turnstile.site_key'),
            'maxDailyOrders' => (int) Setting::getValue('max_daily_orders', env('TOYA_MAX_DAILY_ORDERS', Order::MAX_ORDERS_PER_PHONE_PER_DAY)),
            'storeIsOpen' => (string) Setting::getValue('store_is_open', '1') === '1',
            'storeClosedMessage' => (string) Setting::getValue('store_closed_message', ''),
            'preselectedProduct' => in_array($preselectedProduct, ['isi_ulang', 'galon_baru'], true) ? $preselectedProduct : null,
        ];
    }

    /**
     * Mencari data pelanggan lama berdasarkan nomor WhatsApp yang sudah terdaftar
     * untuk mengisi nama, area layanan, alamat, patokan, dan lokasi Maps secara otomatis.
     */
    public function lookupCustomer(Request $request): JsonResponse
    {
        $phone = Order::normalizePhone((string) $request->query('phone', ''));

        if (strlen($phone) < 11 || ! str_starts_with($phone, '628')) {
            return response()->json(['found' => false]);
        }

        try {
            if (Schema::hasTable('customers')) {
                $customer = Customer::where('phone', $phone)->first();
                if ($customer) {
                    return response()->json([
                        'found' => true,
                        'customer_name' => $customer->name,
                        'service_area' => $customer->service_area,
                        'address' => $customer->address !== 'Ambil sendiri di depot' ? $customer->address : '',
                        'landmark' => $customer->landmark,
                        'maps_link' => $customer->maps_link,
                    ]);
                }
            }

            $lastOrder = Order::where('customer_phone', $phone)
                ->latest('id')
                ->first();
        } catch (\Throwable) {
            return response()->json(['found' => false]);
        }

        if (! $lastOrder) {
            return response()->json(['found' => false]);
        }

        return response()->json([
            'found' => true,
            'customer_name' => $lastOrder->customer_name,
            'service_area' => $lastOrder->service_area,
            'address' => $lastOrder->address !== 'Ambil sendiri di depot' ? $lastOrder->address : '',
            'landmark' => $lastOrder->landmark,
            'maps_link' => $lastOrder->maps_link,
        ]);
    }

    /**
     * Memproses pesanan: validasi, cek anti-spam, simpan ke DB terlebih dahulu,
     * lalu arahkan ke halaman sukses yang memiliki pratinjau WA & tombol "Kirim ke WhatsApp".
     */
    public function store(Request $request)
    {
        AdminBootstrap::ensureCatalogAndSettings();

        // 0. Cek apakah toko sedang tutup sementara
        if ((string) Setting::getValue('store_is_open', '1') === '0') {
            throw ValidationException::withMessages([
                'customer_name' => (string) Setting::getValue(
                    'store_closed_message',
                    'Mohon maaf, Depot TOYA+ sedang tutup sementara. Silakan hubungi WhatsApp Admin.'
                ),
            ]);
        }

        // 1. Anti-spam: Honeypot (jika diisi oleh bot, tolak)
        if ($request->filled('website')) {
            throw ValidationException::withMessages([
                'customer_name' => 'Permintaan terdeteksi sebagai aktivitas otomatis (spam).',
            ]);
        }

        // 2. Dukungan kompatibilitas mundur jika request memakai input lama (product_type + quantity)
        if (! $request->has('qty_isi_ulang') && ! $request->has('qty_galon_baru') && $request->has('product_type')) {
            $legacyQty = max(0, (int) $request->input('quantity', 1));
            $request->merge([
                'qty_isi_ulang' => $request->input('product_type') === 'isi_ulang' ? $legacyQty : 0,
                'qty_galon_baru' => $request->input('product_type') === 'galon_baru' ? $legacyQty : 0,
            ]);
        }

        // 3. Validasi & Normalisasi Nomor WhatsApp (hanya terima angka, ubah 08xxx -> 628xxx)
        $rawPhone = trim((string) $request->input('customer_phone', ''));
        if ($rawPhone !== '' && ! preg_match('/^[0-9]+$/', $rawPhone)) {
            throw ValidationException::withMessages([
                'customer_phone' => 'Nomor WhatsApp hanya boleh berisi angka (0-9) tanpa spasi atau simbol.',
            ]);
        }

        $normalizedPhone = Order::normalizePhone($rawPhone);
        $request->merge([
            'customer_phone' => $normalizedPhone,
            'qty_isi_ulang' => (int) $request->input('qty_isi_ulang', 0),
            'qty_galon_baru' => (int) $request->input('qty_galon_baru', 0),
        ]);

        // Cek nomor diblokir di tabel customers
        try {
            if (Schema::hasTable('customers')) {
                $blockedCustomer = Customer::where('phone', $normalizedPhone)->where('is_blocked', true)->first();
                if ($blockedCustomer) {
                    throw ValidationException::withMessages([
                        'customer_phone' => 'Nomor WhatsApp ini dibatasi untuk melakukan pemesanan otomatis. Silakan hubungi Admin Depot TOYA+.',
                    ]);
                }
            }
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable) {
        }

        $serviceAreas = Order::serviceAreas();
        $isDiantar = $request->input('delivery_method') === 'diantar';

        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:100'],
            'customer_phone' => [
                'required',
                'string',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $val = (string) $value;
                    if (! preg_match('/^[0-9]+$/', $val)) {
                        $fail('Nomor WhatsApp hanya boleh berisi angka.');

                        return;
                    }
                    if (! str_starts_with($val, '628')) {
                        $fail('Nomor WhatsApp harus diawali 08 atau 628 (contoh: 081234567890).');

                        return;
                    }
                    if (strlen($val) < 11) {
                        $fail('Nomor WhatsApp terlalu pendek (minimal 10 digit saat ditulis 08xxx).');

                        return;
                    }
                    if (strlen($val) > 15) {
                        $fail('Nomor WhatsApp terlalu panjang (maksimal 15 digit).');
                    }
                },
            ],
            'qty_isi_ulang' => ['required', 'integer', 'min:0', 'max:1000'],
            'qty_galon_baru' => ['required', 'integer', 'min:0', 'max:1000'],
            'delivery_method' => ['required', Rule::in(['diantar', 'ambil_sendiri'])],
            'service_area' => [
                'nullable',
                'string',
                'max:255',
            ],
            'address' => [
                $isDiantar ? 'required' : 'nullable',
                'string',
                'max:1000',
            ],
            'landmark' => ['nullable', 'string', 'max:255'],
            'maps_link' => ['nullable', 'string', 'max:500'],
            'delivery_date' => ['nullable', 'date'],
            'payment_method' => ['required', Rule::in(['cod', 'transfer', 'qris'])],
            'notes' => ['nullable', 'string', 'max:1000'],
            'extra_products' => ['nullable', 'array'],
            'extra_products.*' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'custom_fields' => ['nullable', 'array'],
            'custom_fields.*' => ['nullable', 'string', 'max:500'],
        ], [
            'customer_name.required' => 'Nama lengkap wajib diisi.',
            'customer_phone.required' => 'Nomor WhatsApp wajib diisi.',
            'service_area.required' => 'Pilih Desa/Kecamatan area layanan pengantaran.',
            'address.required' => 'Detail alamat lengkap wajib diisi untuk pengantaran.',
        ]);

        // Validasi kolom kustom / opsional yang ditandai wajib di Pengaturan → Toko → Formulir Pesanan
        $configuredFields = Setting::orderFormFields();
        $customNotesLines = [];
        $submittedCustom = (array) ($data['custom_fields'] ?? []);
        foreach ($configuredFields as $cf) {
            $cfKey = (string) ($cf['key'] ?? '');
            $cfLabel = (string) ($cf['label'] ?? '');
            $cfRequired = ! empty($cf['required']);
            if (in_array($cfKey, ['customer_name', 'customer_phone', 'address'], true)) {
                continue;
            }
            if (in_array($cfKey, ['landmark', 'delivery_date', 'notes'], true)) {
                if ($cfRequired && trim((string) ($data[$cfKey] ?? '')) === '') {
                    throw ValidationException::withMessages([
                        $cfKey => "{$cfLabel} wajib diisi.",
                    ]);
                }

                continue;
            }
            $val = trim((string) ($submittedCustom[$cfKey] ?? ''));
            if ($cfRequired && $val === '') {
                throw ValidationException::withMessages([
                    'custom_fields.'.$cfKey => "{$cfLabel} wajib diisi.",
                ]);
            }
            if ($val !== '') {
                $customNotesLines[] = "{$cfLabel}: {$val}";
            }
        }

        // 4. Pastikan total minimal 1 item (Isi Ulang, Beli Kemasan, atau produk tambahan katalog)
        $qtyIsiUlang = (int) $data['qty_isi_ulang'];
        $qtyGalonBaru = (int) $data['qty_galon_baru'];

        $extraOrderItems = [];
        $extraQtyTotal = 0;
        $extraSubtotalTotal = 0;
        $rawExtraProducts = (array) ($data['extra_products'] ?? []);
        if (! empty($rawExtraProducts) && Schema::hasTable('products')) {
            $extraIds = array_map('intval', array_keys($rawExtraProducts));
            $activeExtras = Product::whereIn('id', $extraIds)
                ->where('is_active', true)
                ->get()
                ->keyBy('id');

            foreach ($rawExtraProducts as $prodId => $rawQty) {
                $qty = max(0, min(1000, (int) $rawQty));
                $prod = $activeExtras->get((int) $prodId);
                if ($qty > 0 && $prod) {
                    $lineSub = $qty * (int) $prod->price;
                    $extraQtyTotal += $qty;
                    $extraSubtotalTotal += $lineSub;
                    $extraOrderItems[] = [
                        'product_code' => $prod->code ?: ('prod_'.$prod->id),
                        'product_name' => $prod->name,
                        'quantity' => $qty,
                        'unit_price' => (int) $prod->price,
                        'subtotal' => $lineSub,
                    ];
                }
            }
        }

        $totalQty = $qtyIsiUlang + $qtyGalonBaru + $extraQtyTotal;

        if ($totalQty < 1) {
            throw ValidationException::withMessages([
                'qty_isi_ulang' => 'Pilih minimal 1 produk untuk dipesan.',
            ]);
        }

        // 5. Anti-spam: Verifikasi Cloudflare Turnstile (jika dikonfigurasi di .env)
        $turnstileSiteKey = config('services.turnstile.site_key');
        $turnstileSecretKey = config('services.turnstile.secret_key');

        if (! empty($turnstileSiteKey) && ! empty($turnstileSecretKey)) {
            $token = (string) $request->input('cf-turnstile-response', '');
            if (empty($token)) {
                throw ValidationException::withMessages([
                    'captcha' => 'Mohon selesaikan verifikasi keamanan (Captcha) terlebih dahulu.',
                ]);
            }

            $response = Http::asForm()->timeout(5)->post(
                'https://challenges.cloudflare.com/turnstile/v0/siteverify',
                [
                    'secret' => $turnstileSecretKey,
                    'response' => $token,
                    'remoteip' => $request->ip(),
                ]
            );

            if (! $response->successful() || ! $response->json('success')) {
                throw ValidationException::withMessages([
                    'captcha' => 'Verifikasi keamanan gagal atau kedaluwarsa. Silakan coba lagi.',
                ]);
            }
        }

        // 6. Anti-spam: Batasi jumlah pesanan per nomor WhatsApp per hari
        $configuredMax = (int) Setting::getValue('max_daily_orders', env('TOYA_MAX_DAILY_ORDERS', 20));
        $maxDailyOrders = max(20, $configuredMax);
        $todayOrderCount = Order::where('customer_phone', $data['customer_phone'])
            ->whereDate('created_at', now()->toDateString())
            ->count();

        if ($todayOrderCount >= $maxDailyOrders) {
            throw ValidationException::withMessages([
                'customer_phone' => "Nomor WhatsApp ini telah mencapai batas maksimal {$maxDailyOrders} pesanan hari ini. Silakan hubungi admin via WhatsApp jika ada perubahan pesanan.",
            ]);
        }

        // 7. Kalkulasi harga di server, ongkir dinamis (gratis jika ambil sendiri atau >= 5 galon), & jenis produk
        $priceIsiUlang = Order::currentPriceIsiUlang();
        $priceGalonBaru = Order::currentPriceGalonBaru();
        $subtotalIsiUlang = $qtyIsiUlang * $priceIsiUlang;
        $subtotalGalonBaru = $qtyGalonBaru * $priceGalonBaru;
        $subtotal = $subtotalIsiUlang + $subtotalGalonBaru + $extraSubtotalTotal;
        $shippingCost = Order::calculateShippingCost($data['delivery_method'], $totalQty, $data['service_area'] ?? null);
        $total = $subtotal + $shippingCost;

        $activeKinds = ($qtyIsiUlang > 0 ? 1 : 0) + ($qtyGalonBaru > 0 ? 1 : 0) + (! empty($extraOrderItems) ? 1 : 0);
        if ($activeKinds > 1 || ! empty($extraOrderItems)) {
            $productType = 'campuran';
            $unitPrice = (int) round($subtotal / max(1, $totalQty));
        } elseif ($qtyGalonBaru > 0) {
            $productType = 'galon_baru';
            $unitPrice = $priceGalonBaru;
        } else {
            $productType = 'isi_ulang';
            $unitPrice = $priceIsiUlang;
        }

        $combinedNotes = trim((string) ($data['notes'] ?? ''));
        if (! empty($customNotesLines)) {
            $customNotesText = implode(' | ', $customNotesLines);
            $combinedNotes = $combinedNotes !== '' ? ($combinedNotes.' | '.$customNotesText) : $customNotesText;
        }

        $orderNumber = 'TY-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));

        $isCod = $data['payment_method'] === 'cod';
        $initialStatus = 'menunggu_konfirmasi';

        // 8. Simpan ke database TERLEBIH DAHULU sebelum membuka WhatsApp
        $orderPayload = [
            'order_number' => $orderNumber,
            'customer_name' => $data['customer_name'],
            'customer_phone' => $data['customer_phone'],
            'service_area' => $isDiantar ? ($data['service_area'] ?? null) : null,
            'address' => $isDiantar ? $data['address'] : 'Ambil sendiri di depot',
            'landmark' => $isDiantar ? ($data['landmark'] ?? null) : null,
            'maps_link' => $isDiantar ? ($data['maps_link'] ?? null) : null,
            'notes' => $combinedNotes !== '' ? $combinedNotes : null,
            'product_type' => $productType,
            'qty_isi_ulang' => $qtyIsiUlang,
            'qty_galon_baru' => $qtyGalonBaru,
            'quantity' => $totalQty,
            'unit_price' => $unitPrice,
            'shipping_cost' => $shippingCost,
            'total' => $total,
            'delivery_method' => $data['delivery_method'],
            'delivery_date' => $data['delivery_date'] ?? now()->toDateString(),
            'payment_method' => $data['payment_method'],
            'status' => $initialStatus,
            'payment_status' => 'belum_dibayar',
            'is_manual' => false,
            'order_source' => 'whatsapp',
        ];

        if ($isCod && Schema::hasColumn('orders', 'confirmed_at')) {
            $orderPayload['confirmed_at'] = now();
        }

        try {
            $existingCols = Schema::getColumnListing('orders');
            if (! empty($existingCols)) {
                $orderPayload = array_intersect_key($orderPayload, array_flip($existingCols));
            }
        } catch (\Throwable) {
        }

        $order = Order::create($orderPayload);

        // 9. Sinkronisasi data ke tabel Pelanggan, Item Pesanan, Riwayat Status, dan Pinjaman Galon (jika tabel tersedia)
        $this->syncOrderRelations($order, $priceIsiUlang, $priceGalonBaru, $extraOrderItems);

        return redirect()
            ->route('order.success', ['orderNumber' => $order->order_number])
            ->with('auto_open_wa', true)
            ->with('success', 'Pesanan berhasil tercatat di sistem! Silakan lanjutkan konfirmasi ke WhatsApp Admin.');
    }

    /**
     * Sinkronisasi relasi pendukung untuk Admin Panel.
     *
     * @param  array<int, array{product_code: string, product_name: string, quantity: int, unit_price: int, subtotal: int}>  $extraOrderItems
     */
    protected function syncOrderRelations(Order $order, int $priceIsiUlang, int $priceGalonBaru, array $extraOrderItems = []): void
    {
        try {
            $customer = null;
            if (Schema::hasTable('customers')) {
                if ($order->status === 'menunggu_konfirmasi') {
                    // Jangan buat data pelanggan baru sebelum pesanan diterima (ACC) Admin.
                    // Jika pelanggan lama sudah terdaftar, cukup tautkan customer_id tanpa mengubah statistiknya.
                    $customer = Customer::where('phone', $order->customer_phone)->first();
                    if ($customer && Schema::hasColumn('orders', 'customer_id')) {
                        $order->update(['customer_id' => $customer->id]);
                    }
                } else {
                    $customer = Customer::firstOrNew(['phone' => $order->customer_phone]);
                    // Kunci data pelanggan lama: jika profil sudah ada, jangan timpa nama & alamat utama
                    if (empty($customer->name)) {
                        $customer->name = $order->customer_name;
                    }
                    if ($order->delivery_method === 'diantar') {
                        if (empty($customer->service_area)) {
                            $customer->service_area = $order->service_area;
                        }
                        if (empty($customer->address) || $customer->address === 'Ambil sendiri di depot') {
                            $customer->address = $order->address;
                        }
                        if (empty($customer->landmark)) {
                            $customer->landmark = $order->landmark;
                        }
                        if (empty($customer->maps_link)) {
                            $customer->maps_link = $order->maps_link;
                        }
                    }
                    $customer->total_orders = (int) $customer->total_orders + 1;
                    $customer->total_spent = (int) $customer->total_spent + (int) $order->total;
                    $customer->save();

                    if (Schema::hasColumn('orders', 'customer_id')) {
                        $order->update(['customer_id' => $customer->id]);
                    }
                }
            }

            if (Schema::hasTable('order_items')) {
                if ($order->qty_isi_ulang > 0) {
                    OrderItem::create([
                        'order_id' => $order->id,
                        'product_code' => 'isi_ulang',
                        'product_name' => 'Air Isi Ulang Galon 19L',
                        'quantity' => $order->qty_isi_ulang,
                        'unit_price' => $priceIsiUlang,
                        'subtotal' => $order->qty_isi_ulang * $priceIsiUlang,
                    ]);
                }
                if ($order->qty_galon_baru > 0) {
                    OrderItem::create([
                        'order_id' => $order->id,
                        'product_code' => 'galon_baru',
                        'product_name' => 'Beli Kemasan (Isi + Sewa Galon)',
                        'quantity' => $order->qty_galon_baru,
                        'unit_price' => $priceGalonBaru,
                        'subtotal' => $order->qty_galon_baru * $priceGalonBaru,
                    ]);
                }
                foreach ($extraOrderItems as $exItem) {
                    OrderItem::create([
                        'order_id' => $order->id,
                        'product_code' => $exItem['product_code'],
                        'product_name' => $exItem['product_name'],
                        'quantity' => $exItem['quantity'],
                        'unit_price' => $exItem['unit_price'],
                        'subtotal' => $exItem['subtotal'],
                    ]);
                }
            }

            if (Schema::hasTable('order_status_histories')) {
                $statusNote = $order->status === 'dikonfirmasi'
                    ? 'Pesanan COD otomatis terkonfirmasi oleh sistem & siap diproses pengantaran.'
                    : 'Pesanan dibuat oleh pelanggan melalui website (Menunggu verifikasi pembayaran).';

                OrderStatusHistory::create([
                    'order_id' => $order->id,
                    'status' => $order->status,
                    'note' => $statusNote,
                    'changed_by' => 'Pelanggan ('.$order->customer_name.')',
                ]);
            }

            if ($order->status !== 'menunggu_konfirmasi' && $order->qty_galon_baru > 0 && Schema::hasTable('gallon_loans')) {
                GallonLoan::create([
                    'customer_id' => $customer?->id,
                    'order_id' => $order->id,
                    'customer_name' => $order->customer_name,
                    'customer_phone' => $order->customer_phone,
                    'quantity_loaned' => $order->qty_galon_baru,
                    'quantity_returned' => 0,
                    'loan_date' => $order->delivery_date ?? now()->toDateString(),
                    'status' => 'dipinjam',
                    'notes' => 'Otomatis dari pesanan '.$order->order_number.' (Beli Kemasan)',
                ]);
            }

            ActivityLog::record(
                'pesanan',
                'Pesanan Baru Website',
                "Pesanan baru {$order->order_number} dari {$order->customer_name} ({$order->quantity} galon - Rp ".number_format($order->total, 0, ',', '.').')',
                $order->order_number
            );
        } catch (\Throwable) {
            // Jangan gagalkan alur pemesanan pelanggan bila tabel pendukung belum dimigrasi
        }
    }

    /**
     * Menampilkan halaman sukses pesanan beserta pratinjau pesan WA, info pembayaran & tombol "Kirim ke WhatsApp".
     */
    public function success(string $orderNumber)
    {
        $order = Order::where('order_number', $orderNumber)->firstOrFail();

        return view('order-success', [
            'order' => $order,
            'whatsappUrl' => $order->whatsappUrl(),
            'whatsappMessage' => $order->whatsappMessage(),
            'bankInfo' => Order::bankInfo(),
            'qrisImage' => Order::qrisImagePath(),
            'depotAddress' => Setting::getValue('depot_address', 'Jl. Wayu, Tritih, Cilacap'),
            'storePhone' => Setting::getValue('store_phone', Setting::getValue('admin_wa', '0812-0000-0000')),
        ]);
    }

    /**
     * Menampilkan halaman Cek Status Pesanan berdasarkan Nomor Pesanan atau Nomor WhatsApp.
     */
    public function track(Request $request, ?string $orderNumber = null)
    {
        $query = trim((string) ($orderNumber ?: $request->query('q', '')));
        $order = null;
        $ordersByPhone = collect();

        if ($query !== '') {
            if (str_starts_with(strtoupper($query), 'TY-')) {
                $order = Order::where('order_number', strtoupper($query))->first();
            } else {
                $normalizedPhone = Order::normalizePhone($query);
                if (strlen($normalizedPhone) >= 10) {
                    $ordersByPhone = Order::where('customer_phone', $normalizedPhone)
                        ->latest('id')
                        ->limit(5)
                        ->get();
                    $order = $ordersByPhone->first();
                }
            }
        }

        return view('order-track', [
            'query' => $query,
            'order' => $order,
            'ordersByPhone' => $ordersByPhone,
        ]);
    }
}
