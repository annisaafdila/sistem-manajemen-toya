<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Courier;
use App\Models\GallonLoan;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductPriceHistory;
use App\Models\ServiceArea;
use App\Models\Setting;
use App\Models\StockLog;
use App\Models\User;
use App\Services\DatabaseBackupService;
use App\Support\AdminBootstrap;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class AdminSettingController extends Controller
{
    /**
     * Halaman terpadu Pengaturan: Toko & Akun, Produk, serta Stok & Galon Pinjam.
     */
    public function index(Request $request): View
    {
        AdminBootstrap::ensureCatalogAndSettings();

        $authUser = Auth::user();
        $canViewGeneralSettings = ! $authUser || (! (method_exists($authUser, 'isStaff') && $authUser->isStaff()) && ! (method_exists($authUser, 'isKasir') && $authUser->isKasir()));

        $requestedTab = (string) $request->query('tab', 'umum');
        $requestedSub = (string) $request->query('sub', 'main');
        if ($requestedTab === 'produk') {
            $requestedTab = 'umum';
            $requestedSub = 'produk';
        }
        $allowedTabs = $canViewGeneralSettings ? ['umum', 'akun', 'cadangan'] : ['umum'];
        $activeTab = in_array($requestedTab, $allowedTabs, true)
            ? $requestedTab
            : 'umum';
        $tokoSubTab = in_array($requestedSub, ['main', 'produk', 'faq'], true)
            ? $requestedSub
            : 'main';

        $generalData = $canViewGeneralSettings
            ? $this->loadGeneralTabData()
            : [
                'settings' => [],
                'priceIsiUlang' => 0,
                'priceGalonBaru' => 0,
                'shippingCost' => 0,
                'serviceAreasText' => '',
                'users' => collect(),
                'faqItems' => [],
                'orderFormFields' => [],
            ];

        $productData = $this->loadProductTabData();
        $stockData = $this->loadStockTabData($request);
        $activityData = $this->loadActivityTabData($request);

        return view('admin.settings.index', array_merge(
            [
                'activeTab' => $activeTab,
                'tokoSubTab' => $tokoSubTab,
                'canViewGeneralSettings' => $canViewGeneralSettings,
                'backupList' => (new DatabaseBackupService)->listBackups(),
            ],
            $generalData,
            $productData,
            $stockData,
            $activityData,
        ));
    }

    /**
     * Muat data konfigurasi toko dan daftar akun pengguna.
     *
     * @return array<string, mixed>
     */
    protected function loadGeneralTabData(): array
    {
        return [
            'settings' => Setting::getAllMerged(),
            'priceIsiUlang' => Order::currentPriceIsiUlang(),
            'priceGalonBaru' => Order::currentPriceGalonBaru(),
            'shippingCost' => Order::baseShippingCost(),
            'serviceAreasText' => implode("\n", Order::serviceAreas()),
            'users' => Schema::hasTable('users') ? User::orderBy('id')->get() : collect(),
            'faqItems' => Setting::faqItems(),
            'orderFormFields' => Setting::orderFormFields(),
        ];
    }

    /**
     * Muat daftar produk aktif/nonaktif dan riwayat perubahan harga.
     *
     * @return array<string, mixed>
     */
    protected function loadProductTabData(): array
    {
        $products = Schema::hasTable('products')
            ? Product::orderBy('sort_order')->orderBy('id')->get()
            : collect();

        $priceHistories = Schema::hasTable('product_price_histories')
            ? ProductPriceHistory::with('product')->latest('id')->limit(20)->get()
            : collect();

        return [
            'products' => $products,
            'priceHistories' => $priceHistories,
        ];
    }

    /**
     * Muat saldo stok galon, daftar pinjaman galon, dan riwayat mutasi stok.
     *
     * @return array<string, mixed>
     */
    protected function loadStockTabData(Request $request): array
    {
        $stockWaterReady = (int) Setting::getValue('stock_water_ready', 120);
        $stockEmptyGallons = (int) Setting::getValue('stock_empty_gallons', 85);
        $stockMinAlert = (int) Setting::getValue('stock_min_alert', 20);

        $gallonLoans = collect();
        $totalBorrowedGallons = 0;
        if (Schema::hasTable('gallon_loans')) {
            $loansQuery = GallonLoan::query();
            if ($request->filled('loan_status')) {
                $loansQuery->where('status', (string) $request->query('loan_status'));
            }
            if ($request->filled('q')) {
                $q = trim((string) $request->query('q'));
                $loansQuery->where(function ($sub) use ($q) {
                    $sub->where('customer_name', 'like', "%{$q}%")
                        ->orWhere('customer_phone', 'like', "%{$q}%");
                });
            }

            $gallonLoans = $loansQuery->latest('id')->paginate(15)->withQueryString();
            $totalBorrowedGallons = (int) GallonLoan::where('status', '!=', 'kembali')
                ->selectRaw('COALESCE(SUM(quantity_loaned - quantity_returned), 0) as rem')
                ->value('rem');
        }

        $stockLogs = Schema::hasTable('stock_logs')
            ? StockLog::latest('id')->limit(30)->get()
            : collect();

        return [
            'stockWaterReady' => $stockWaterReady,
            'stockEmptyGallons' => $stockEmptyGallons,
            'stockMinAlert' => $stockMinAlert,
            'totalBorrowedGallons' => $totalBorrowedGallons,
            'gallonLoans' => $gallonLoans,
            'stockLogs' => $stockLogs,
        ];
    }

    /**
     * Muat riwayat aktivitas sistem (audit trail & logbook).
     *
     * @return array<string, mixed>
     */
    protected function loadActivityTabData(Request $request): array
    {
        $module = trim((string) $request->query('module', ''));
        $role = trim((string) $request->query('role', ''));
        $search = trim((string) $request->query('q', ''));
        $dateFrom = trim((string) $request->query('date_from', ''));
        $dateTo = trim((string) $request->query('date_to', ''));

        $logs = collect();
        $moduleCounts = [
            'all' => 0,
            'logbook' => 0,
            'pesanan' => 0,
            'keuangan' => 0,
            'stok' => 0,
            'produk' => 0,
            'pengaturan' => 0,
            'presensi' => 0,
        ];

        if (Schema::hasTable('activity_logs')) {
            $query = ActivityLog::query();

            if ($module !== '') {
                $query->where('module', $module);
            }

            if ($role !== '') {
                $query->where('user_role', $role);
            }

            if ($search !== '') {
                $query->where(function ($q) use ($search) {
                    $q->where('user_name', 'like', "%{$search}%")
                        ->orWhere('action', 'like', "%{$search}%")
                        ->orWhere('target_ref', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            }

            if ($dateFrom !== '') {
                $query->whereDate('created_at', '>=', $dateFrom);
            }

            if ($dateTo !== '') {
                $query->whereDate('created_at', '<=', $dateTo);
            }

            $logs = $query->latest('created_at')->latest('id')->paginate(25)->withQueryString();

            $moduleCounts = [
                'all' => ActivityLog::count(),
                'logbook' => ActivityLog::where('module', 'logbook')->count(),
                'pesanan' => ActivityLog::where('module', 'pesanan')->count(),
                'keuangan' => ActivityLog::whereIn('module', ['keuangan', 'laporan'])->count(),
                'stok' => ActivityLog::where('module', 'stok')->count(),
                'produk' => ActivityLog::whereIn('module', ['produk', 'katalog'])->count(),
                'pengaturan' => ActivityLog::where('module', 'pengaturan')->count(),
                'presensi' => ActivityLog::where('module', 'presensi')->count(),
            ];
        }

        return [
            'activityLogs' => $logs,
            'activityModuleCounts' => $moduleCounts,
            'activityModule' => $module,
            'activityRole' => $role,
            'activitySearch' => $search,
            'activityDateFrom' => $dateFrom,
            'activityDateTo' => $dateTo,
            // Aliases agar kompatibel langsung dengan view index logbook/activity
            'logs' => $logs,
            'moduleCounts' => $moduleCounts,
            'module' => $module,
            'role' => $role,
            'search' => $search,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
        ];
    }

    public function updateSettings(Request $request)
    {
        $data = $request->validate([
            // 1. Informasi Usaha & Operasional
            'business_name' => ['required', 'string', 'max:120'],
            'admin_wa' => ['required', 'string', 'max:25'],
            'depot_address' => ['nullable', 'string', 'max:255'],
            'operational_hours' => ['nullable', 'string', 'max:120'],
            'store_is_open' => ['nullable', 'in:0,1'],
            'store_closed_message' => ['nullable', 'string', 'max:500'],
            'delivery_estimate' => ['nullable', 'string', 'max:120'],
            'hero_tagline' => ['nullable', 'string', 'max:200'],
            'promo_banner_text' => ['nullable', 'string', 'max:500'],

            // 2. Harga Produk, Ongkir & Kebijakan
            'price_isi_ulang' => ['required', 'integer', 'min:0'],
            'price_galon_baru' => ['required', 'integer', 'min:0'],
            'base_shipping_cost' => ['required', 'integer', 'min:0'],
            'free_shipping_min_qty' => ['required', 'integer', 'min:1'],
            'max_daily_orders' => ['required', 'integer', 'min:1', 'max:100'],
            'service_areas_text' => ['nullable', 'string', 'max:2000'],
            'empty_gallon_terms' => ['nullable', 'string', 'max:500'],
            'price_note_text' => ['nullable', 'string', 'max:500'],

            // 3. Pembayaran & Rekening
            'payment_cod_active' => ['nullable'],
            'payment_transfer_active' => ['nullable'],
            'payment_qris_active' => ['nullable'],
            'bank_name' => ['nullable', 'string', 'max:60'],
            'bank_account' => ['nullable', 'string', 'max:60'],
            'bank_holder' => ['nullable', 'string', 'max:100'],
            'bank_name_2' => ['nullable', 'string', 'max:60'],
            'bank_account_2' => ['nullable', 'string', 'max:60'],
            'bank_holder_2' => ['nullable', 'string', 'max:100'],
            'qris_image' => ['nullable', 'string', 'max:255'],

            // 4. Struk Thermal Kasir
            'receipt_header_title' => ['nullable', 'string', 'max:120'],
            'receipt_address' => ['nullable', 'string', 'max:255'],
            'receipt_phone' => ['nullable', 'string', 'max:30'],
            'receipt_footer_note' => ['nullable', 'string', 'max:255'],

            // 5. Template Pesan WhatsApp
            'wa_tpl_confirm' => ['nullable', 'string', 'max:1000'],
            'wa_tpl_delivering' => ['nullable', 'string', 'max:1000'],
            'wa_tpl_completed' => ['nullable', 'string', 'max:1000'],
            'wa_tpl_bill' => ['nullable', 'string', 'max:1000'],

            // 6. Lokasi & Presensi GPS
            'attendance_depot_name' => ['nullable', 'string', 'max:120'],
            'attendance_depot_lat' => ['nullable', 'string', 'max:40'],
            'attendance_depot_lng' => ['nullable', 'string', 'max:40'],
            'attendance_radius_meters' => ['nullable', 'integer', 'min:10', 'max:5000'],
            'attendance_work_start' => ['nullable', 'string', 'max:10'],
            'attendance_work_end' => ['nullable', 'string', 'max:10'],
            'attendance_late_tolerance' => ['nullable', 'integer', 'min:0', 'max:120'],
            'attendance_work_days' => ['nullable', 'integer', 'min:5', 'max:7'],

            // 7. Peringatan Stok
            'stock_min_alert' => ['nullable', 'integer', 'min:1', 'max:1000'],

            // 8. Berkas Gambar Upload
            'qris_file' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp,svg', 'max:5120'],
            'logo_file' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp,svg', 'max:3072'],
        ], [
            'business_name.required' => 'Nama usaha wajib diisi.',
            'admin_wa.required' => 'Nomor WhatsApp admin wajib diisi.',
            'price_isi_ulang.min' => 'Harga isi ulang tidak boleh bernilai negatif.',
            'price_galon_baru.min' => 'Harga beli kemasan tidak boleh bernilai negatif.',
            'base_shipping_cost.min' => 'Ongkos kirim tidak boleh bernilai negatif.',
            'service_areas_text.required' => 'Daftar desa dan kecamatan yang dilayani wajib diisi.',
        ]);

        $normalizedWa = Order::normalizePhone($data['admin_wa']);

        Setting::setValue('business_name', $data['business_name']);
        Setting::setValue('admin_wa', $normalizedWa);
        Setting::setValue('price_isi_ulang', (int) $data['price_isi_ulang']);
        Setting::setValue('price_galon_baru', (int) $data['price_galon_baru']);
        Setting::setValue('base_shipping_cost', (int) $data['base_shipping_cost']);
        Setting::setValue('free_shipping_min_qty', (int) $data['free_shipping_min_qty']);
        Setting::setValue('max_daily_orders', (int) $data['max_daily_orders']);
        if ($request->has('service_areas_text')) {
            Setting::setValue('service_areas_text', (string) ($data['service_areas_text'] ?? ''));
        }

        // Checkboxes & radio values
        if ($request->has('store_is_open')) {
            Setting::setValue('store_is_open', $request->input('store_is_open', '1') === '0' ? '0' : '1');
        }
        Setting::setValue('payment_cod_active', $request->has('payment_cod_active') ? '1' : '0');
        Setting::setValue('payment_transfer_active', $request->has('payment_transfer_active') ? '1' : '0');
        Setting::setValue('payment_qris_active', $request->has('payment_qris_active') ? '1' : '0');

        // Optional text & numeric fields
        $fields = [
            'depot_address', 'operational_hours', 'store_closed_message',
            'delivery_estimate', 'hero_tagline', 'promo_banner_text',
            'empty_gallon_terms', 'price_note_text',
            'bank_name', 'bank_account', 'bank_holder',
            'bank_name_2', 'bank_account_2', 'bank_holder_2',
            'qris_image',
            'receipt_header_title', 'receipt_address', 'receipt_phone', 'receipt_footer_note',
            'wa_tpl_confirm', 'wa_tpl_delivering', 'wa_tpl_completed', 'wa_tpl_bill',
            'attendance_depot_name', 'attendance_depot_lat', 'attendance_depot_lng',
            'attendance_radius_meters', 'attendance_work_start', 'attendance_work_end',
            'attendance_late_tolerance', 'attendance_work_days',
            'stock_min_alert',
        ];

        foreach ($fields as $field) {
            if ($request->has($field)) {
                Setting::setValue($field, (string) ($data[$field] ?? ''));
            }
        }

        // Simpan daftar FAQ halaman depan jika form FAQ ikut dikirim
        if ($request->has('faq_form_submitted')) {
            $questions = (array) $request->input('faq_questions', []);
            $answers = (array) $request->input('faq_answers', []);
            $faqList = [];
            $maxCount = max(count($questions), count($answers));
            for ($i = 0; $i < $maxCount; $i++) {
                $q = trim((string) ($questions[$i] ?? ''));
                $a = trim((string) ($answers[$i] ?? ''));
                if ($q !== '' && $a !== '') {
                    $faqList[] = [
                        'question' => mb_substr($q, 0, 255),
                        'answer' => mb_substr($a, 0, 1500),
                    ];
                }
            }
            Setting::setValue('faq_items', json_encode($faqList, JSON_UNESCAPED_UNICODE), 'general');
        }

        // Simpan pengaturan kolom Formulir Pesanan jika dikirim
        if ($request->has('order_form_submitted')) {
            $keys = (array) $request->input('form_field_keys', []);
            $labels = (array) $request->input('form_field_labels', []);
            $placeholders = (array) $request->input('form_field_placeholders', []);
            $types = (array) $request->input('form_field_types', []);
            $requiredFlags = (array) $request->input('form_field_required', []);

            $coreKeys = ['customer_name', 'customer_phone', 'address'];
            $fieldsList = [];
            $usedKeys = [];
            $maxFields = max(count($keys), count($labels));

            for ($i = 0; $i < $maxFields; $i++) {
                $label = trim((string) ($labels[$i] ?? ''));
                if ($label === '') {
                    continue;
                }
                $rawKey = trim((string) ($keys[$i] ?? ''));
                if ($rawKey === '') {
                    $rawKey = 'custom_'.preg_replace('/[^a-z0-9]+/', '_', strtolower($label));
                }
                $key = trim((string) preg_replace('/[^a-z0-9_]/', '_', strtolower($rawKey)), '_');
                if ($key === '') {
                    $key = 'custom_field_'.($i + 1);
                }
                while (in_array($key, $usedKeys, true)) {
                    $key .= '_'.($i + 1);
                }
                $usedKeys[] = $key;

                $isCore = in_array($key, $coreKeys, true);
                $type = in_array((string) ($types[$i] ?? 'text'), ['text', 'tel', 'number', 'textarea', 'date'], true)
                    ? (string) $types[$i]
                    : 'text';

                $fieldsList[] = [
                    'key' => $key,
                    'label' => mb_substr($label, 0, 100),
                    'placeholder' => mb_substr(trim((string) ($placeholders[$i] ?? '')), 0, 180),
                    'type' => $type,
                    'required' => $isCore ? true : ((string) ($requiredFlags[$i] ?? '0') === '1'),
                    'is_core' => $isCore,
                ];
            }

            if (! empty($fieldsList)) {
                Setting::setValue('order_form_fields', json_encode($fieldsList, JSON_UNESCAPED_UNICODE), 'general');
            }
        }

        // Unggah Gambar QRIS Baru (jika diunggah)
        if ($request->hasFile('qris_file')) {
            $qrisFile = $request->file('qris_file');
            $qrisName = 'qris_'.time().'_'.bin2hex(random_bytes(4)).'.'.$qrisFile->getClientOriginalExtension();
            $targetDir = public_path('uploads/qris');
            if (! file_exists($targetDir)) {
                mkdir($targetDir, 0755, true);
            }
            $qrisFile->move($targetDir, $qrisName);
            Setting::setValue('qris_image', 'uploads/qris/'.$qrisName);
        }

        // Unggah Logo Usaha Baru (jika diunggah)
        if ($request->hasFile('logo_file')) {
            $logoFile = $request->file('logo_file');
            $logoName = 'logo_'.time().'_'.bin2hex(random_bytes(4)).'.'.$logoFile->getClientOriginalExtension();
            $targetDir = public_path('uploads/logo');
            if (! file_exists($targetDir)) {
                mkdir($targetDir, 0755, true);
            }
            $logoFile->move($targetDir, $logoName);
            Setting::setValue('app_logo', 'uploads/logo/'.$logoName);
        }

        // Sinkronisasi harga ke tabel products tanpa mengubah riwayat harga pesanan lama
        try {
            if (Schema::hasTable('products')) {
                $adminName = Auth::user()?->name ?? 'Admin';

                $prodIsi = Product::where('code', 'isi_ulang')->first();
                if ($prodIsi && (int) $prodIsi->price !== (int) $data['price_isi_ulang']) {
                    $old = (int) $prodIsi->price;
                    $prodIsi->update(['price' => (int) $data['price_isi_ulang']]);
                    if (Schema::hasTable('product_price_histories')) {
                        ProductPriceHistory::create([
                            'product_id' => $prodIsi->id,
                            'old_price' => $old,
                            'new_price' => (int) $data['price_isi_ulang'],
                            'changed_by' => $adminName,
                        ]);
                    }
                }

                $prodBaru = Product::where('code', 'galon_baru')->first();
                if ($prodBaru && (int) $prodBaru->price !== (int) $data['price_galon_baru']) {
                    $old = (int) $prodBaru->price;
                    $prodBaru->update(['price' => (int) $data['price_galon_baru']]);
                    if (Schema::hasTable('product_price_histories')) {
                        ProductPriceHistory::create([
                            'product_id' => $prodBaru->id,
                            'old_price' => $old,
                            'new_price' => (int) $data['price_galon_baru'],
                            'changed_by' => $adminName,
                        ]);
                    }
                }
            }

            // Sinkronisasi daftar Desa/Kecamatan ke tabel service_areas
            if (Schema::hasTable('service_areas')) {
                $lines = array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $data['service_areas_text']) ?: [])));
                if (! empty($lines)) {
                    ServiceArea::query()->update(['is_active' => false]);
                    foreach ($lines as $desaName) {
                        ServiceArea::updateOrCreate(
                            ['desa' => $desaName],
                            [
                                'kecamatan' => 'Cilacap Utara',
                                'shipping_cost' => (int) $data['base_shipping_cost'],
                                'is_active' => true,
                            ]
                        );
                    }
                }
            }
        } catch (\Throwable) {
        }

        Setting::flushCache();

        ActivityLog::record(
            'pengaturan',
            'Simpan Pengaturan Website',
            'Memperbarui konfigurasi nama usaha, nomor WA, harga produk, ongkos kirim, area layanan, dan rekening.'
        );

        return back()->with('success', 'Pengaturan website TOYA berhasil disimpan.');
    }

    public function storeUser(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'role' => ['required', Rule::in(['admin', 'owner', 'staff', 'manager', 'kasir'])],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $newUser = User::create([
            'name' => trim((string) $data['name']),
            'email' => trim((string) $data['email']),
            'role' => $data['role'],
            'password' => Hash::make($data['password']),
            'is_active' => true,
        ]);

        $courierMsg = '';
        if ($newUser->role === 'staff' && Schema::hasTable('couriers')) {
            $existingCourier = Courier::whereRaw('LOWER(name) = ?', [mb_strtolower($newUser->name)])->first();
            if (! $existingCourier) {
                Courier::create([
                    'name' => $newUser->name,
                    'role_title' => 'Pengantar',
                    'is_active' => true,
                ]);
                $courierMsg = ' Profil pengantar juga otomatis ditambahkan ke menu Pengantar.';
            } else {
                $existingCourier->update(['is_active' => true]);
            }
        }

        ActivityLog::record(
            'pengaturan',
            'Tambah Akun Pengguna',
            "Menambahkan akun {$newUser->name} ({$newUser->email}) dengan peran {$newUser->roleLabel()}"
        );

        return back()->with('success', "Akun pengguna {$newUser->name} berhasil ditambahkan.{$courierMsg}");
    }

    public function updateUser(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'email' => ['sometimes', 'required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['nullable', Rule::in(['admin', 'owner', 'staff', 'manager', 'kasir'])],
            'password' => ['nullable', 'string', 'min:6'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $oldName = (string) $user->name;
        $oldRole = (string) $user->role;

        $upd = [];
        if (! empty($data['name'])) {
            $upd['name'] = trim((string) $data['name']);
        }
        if (! empty($data['email'])) {
            $upd['email'] = trim((string) $data['email']);
        }
        if (! empty($data['role'])) {
            $upd['role'] = $data['role'];
        }
        if (! empty($data['password'])) {
            $upd['password'] = Hash::make($data['password']);
        }
        if ($request->has('is_active')) {
            $upd['is_active'] = $request->boolean('is_active');
        }

        if (! empty($upd)) {
            $user->update($upd);

            if (($oldRole === 'staff' || $user->role === 'staff') && Schema::hasTable('couriers')) {
                $linkedCourier = Courier::whereRaw('LOWER(name) = ?', [mb_strtolower(trim($oldName))])->first()
                    ?? Courier::whereRaw('LOWER(name) = ?', [mb_strtolower(trim((string) $user->name))])->first();

                $mappedCourierRole = $user->role === 'kasir' ? 'Kasir' : 'Pengantar';

                if ($linkedCourier) {
                    $courierUpd = [
                        'is_active' => (bool) ($user->is_active ?? true),
                    ];
                    if (in_array($user->role, ['staff', 'kasir'], true)) {
                        $courierUpd['role_title'] = $mappedCourierRole;
                    }
                    $newNameTaken = strcasecmp($oldName, (string) $user->name) !== 0
                        && Courier::whereRaw('LOWER(name) = ?', [mb_strtolower(trim((string) $user->name))])
                            ->where('id', '!=', $linkedCourier->id)
                            ->exists();
                    if (! $newNameTaken) {
                        $courierUpd['name'] = $user->name;
                    }
                    $linkedCourier->update($courierUpd);

                    if ($oldName !== $user->name && ! $newNameTaken && Schema::hasColumn('orders', 'courier_name')) {
                        Order::where('courier_name', $oldName)
                            ->whereIn('status', ['menunggu_konfirmasi', 'dikonfirmasi', 'diproses', 'dikirim'])
                            ->update(['courier_name' => $user->name]);
                    }
                } elseif ($user->role === 'staff' && ($user->is_active ?? true)) {
                    Courier::create([
                        'name' => $user->name,
                        'role_title' => 'Pengantar',
                        'is_active' => true,
                    ]);
                }
            }

            ActivityLog::record(
                'pengaturan',
                'Ubah Data Akun',
                "Memperbarui akun {$user->name} ({$user->email})"
            );
        }

        return back()->with('success', "Data akun {$user->name} berhasil diperbarui.");
    }

    public function destroyUser(User $user)
    {
        if ($user->id === Auth::id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri yang sedang digunakan login.');
        }

        if ($user->role === 'owner' && User::where('role', 'owner')->count() <= 1) {
            return back()->with('error', 'Akun pemilik utama (Owner) terakhir tidak dapat dihapus.');
        }

        $userName = $user->name;
        $userEmail = $user->email;
        $userRole = (string) $user->role;

        if ($userRole === 'staff' && Schema::hasTable('couriers')) {
            $linkedCourier = Courier::whereRaw('LOWER(name) = ?', [mb_strtolower(trim($userName))])->first();
            if ($linkedCourier) {
                $linkedCourier->update(['is_active' => false]);
            }
        }

        $user->delete();

        ActivityLog::record(
            'pengaturan',
            'Hapus Akun Pengguna',
            "Menghapus akun pengguna {$userName} ({$userEmail})"
        );

        return back()->with('success', "Akun {$userName} berhasil dihapus.");
    }

    public function downloadBackup()
    {
        return app(AdminBackupController::class)->downloadDirect();
    }
}
