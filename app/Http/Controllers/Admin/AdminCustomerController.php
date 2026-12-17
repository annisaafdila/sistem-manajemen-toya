<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Setting;
use App\Support\ToyaExcelReportBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminCustomerController extends Controller
{
    /**
     * Sinkronisasi awal data pelanggan dari tabel orders ke tabel customers.
     */
    protected function ensureCustomersSynced(): void
    {
        if (! Schema::hasTable('customers') || ! Schema::hasTable('orders')) {
            return;
        }

        try {
            $alreadyBackfilled = Setting::getValue('customers_backfilled_v1', '0') === '1';

            $orderStats = Order::query()
                ->select([
                    'customer_phone',
                    DB::raw('MAX(customer_name) as customer_name'),
                    DB::raw('MAX(service_area) as service_area'),
                    DB::raw('MAX(address) as address'),
                    DB::raw('COUNT(*) as total_orders'),
                    DB::raw("SUM(CASE WHEN status != 'dibatalkan' THEN total ELSE 0 END) as total_spent"),
                ])
                ->groupBy('customer_phone')
                ->get();

            foreach ($orderStats as $stat) {
                if (empty($stat->customer_phone)) {
                    continue;
                }

                $existing = Customer::where('phone', $stat->customer_phone)->first();
                if ($existing) {
                    $existing->update([
                        'total_orders' => (int) $stat->total_orders,
                        'total_spent' => (int) $stat->total_spent,
                    ]);
                } elseif (! $alreadyBackfilled) {
                    Customer::create([
                        'name' => $stat->customer_name ?: 'Pelanggan',
                        'phone' => $stat->customer_phone,
                        'service_area' => $stat->service_area,
                        'address' => $stat->address,
                        'total_orders' => (int) $stat->total_orders,
                        'total_spent' => (int) $stat->total_spent,
                    ]);
                }
            }

            if (! $alreadyBackfilled) {
                Setting::setValue('customers_backfilled_v1', '1', 'system');
            }
        } catch (\Throwable) {
        }
    }

    /**
     * Bagian 7: Manajemen Pelanggan, Segmen Loyalitas & Smart Reorder Follow-up
     */
    public function index(Request $request)
    {
        $this->ensureCustomersSynced();

        $search = trim((string) $request->query('q', ''));
        $segment = (string) $request->query('segment', 'all');
        $reminderFilter = (string) $request->query('reminder_status', 'all');
        $sort = (string) $request->query('sort', 'most_orders');

        $allCustomers = Customer::with([
            'orders' => function ($q) {
                $q->where('status', '!=', 'dibatalkan')->latest('created_at');
            },
            'ordersById' => function ($q) {
                $q->where('status', '!=', 'dibatalkan')->latest('created_at');
            },
        ])->get();

        $stats = [
            'total_piutang' => 0,
            'total' => $allCustomers->count(),
            'berutang' => 0,
            'loyal' => 0,
            'aktif' => 0,
            'follow_up' => 0,
            'needs_reminder' => 0,
            'overdue' => 0,
            'reminded_today' => 0,
            'safe' => 0,
        ];

        $unpaidByCustomerId = [];
        $filterIds = [];
        foreach ($allCustomers as $c) {
            $pred = $c->getReorderPrediction();
            $seg = $c->segmentClassification($pred);

            $custOrders = $c->orders->merge($c->ordersById)->unique('id');
            $unpaid = (int) $custOrders->sum(function (Order $o): int {
                $isUnpaid = in_array($o->payment_status, ['belum_dibayar', 'sebagian'], true)
                    || ($o->payment_method === 'piutang' && $o->payment_status !== 'lunas');

                return $isUnpaid ? max(0, (int) $o->total - (int) ($o->paid_amount ?? 0)) : 0;
            });

            $unpaidByCustomerId[$c->id] = $unpaid;
            $stats['total_piutang'] += $unpaid;
            if ($unpaid > 0) {
                $stats['berutang']++;
            }

            if (isset($stats[$seg['key']])) {
                $stats[$seg['key']]++;
            }

            if ($pred['is_reminded_today']) {
                $stats['reminded_today']++;
            }

            if ($pred['is_overdue']) {
                $stats['overdue']++;
            } elseif ($pred['is_urgent']) {
                $stats['needs_reminder']++;
            } elseif ($pred['has_data']) {
                $stats['safe']++;
            }

            $match = true;
            if ($segment === 'berutang') {
                $match = $unpaid > 0;
            } elseif (in_array($segment, ['loyal', 'aktif', 'follow_up'], true)) {
                $match = $seg['key'] === $segment;
            } elseif ($reminderFilter !== 'all') {
                $match = match ($reminderFilter) {
                    'hari_ini' => $pred['is_urgent'] && ! $pred['is_overdue'],
                    'terlambat' => $pred['is_overdue'],
                    'aman' => $pred['status'] === 'safe' || $pred['status'] === 'soon',
                    'sudah_diingatkan' => $pred['is_reminded_today'],
                    default => true,
                };
            }

            if ($match) {
                $filterIds[] = $c->id;
            }
        }

        $unpaidSubquery = Order::selectRaw('COALESCE(SUM(CASE WHEN payment_status IN ("belum_dibayar", "sebagian") OR (payment_method = "piutang" AND payment_status != "lunas") THEN (total - COALESCE(paid_amount, 0)) ELSE 0 END), 0)')
            ->where('orders.status', '!=', 'dibatalkan')
            ->where(function ($q) {
                $q->whereColumn('orders.customer_id', 'customers.id')
                    ->orWhereColumn('orders.customer_phone', 'customers.phone');
            });

        $baseQuery = Customer::query()
            ->select('customers.*')
            ->selectSub(
                Order::selectRaw('MAX(created_at)')
                    ->where('orders.status', '!=', 'dibatalkan')
                    ->where(function ($q) {
                        $q->whereColumn('orders.customer_id', 'customers.id')
                            ->orWhereColumn('orders.customer_phone', 'customers.phone');
                    }),
                'last_order_at'
            )
            ->selectSub($unpaidSubquery, 'total_unpaid_debt');

        if (in_array($segment, ['berutang', 'loyal', 'aktif', 'follow_up'], true) || $reminderFilter !== 'all') {
            $baseQuery->whereIn('customers.id', $filterIds);
        }

        if ($search !== '') {
            $normalized = Order::normalizePhone($search);
            $digitsOnly = preg_replace('/\D+/', '', $search) ?? '';
            $baseQuery->where(function ($q) use ($search, $normalized, $digitsOnly) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
                if (Schema::hasColumn('customers', 'customer_code')) {
                    $q->orWhere('customer_code', 'like', "%{$search}%");
                }
                if ($normalized !== '') {
                    $q->orWhere('phone', 'like', "%{$normalized}%");
                }
                if ($digitsOnly !== '' && strlen($digitsOnly) >= 4) {
                    $q->orWhere('phone', 'like', "%{$digitsOnly}%");
                }
            });
        }

        if ($request->filled('service_area')) {
            $baseQuery->where('service_area', (string) $request->query('service_area'));
        }

        match ($sort) {
            'most_debt' => $baseQuery->orderByDesc('total_unpaid_debt')->orderByDesc('last_order_at')->orderByDesc('id'),
            'latest_order' => $baseQuery->orderByDesc('last_order_at')->orderByDesc('id'),
            'name_asc' => $baseQuery->orderBy('name')->orderByDesc('id'),
            'top_spent' => $baseQuery->orderByDesc('total_spent')->orderByDesc('total_orders')->orderByDesc('id'),
            default => $baseQuery->orderByDesc('total_orders')->orderByDesc('last_order_at')->orderByDesc('id'),
        };

        $perPageRaw = (string) $request->query('per_page', '20');
        $perPage = match ($perPageRaw) {
            '15', '20', '50', '100', '250' => (int) $perPageRaw,
            'all' => max(1, (clone $baseQuery)->count()),
            default => 20,
        };

        $customers = $baseQuery
            ->with([
                'orders' => function ($q) {
                    $q->where('status', '!=', 'dibatalkan')->latest('created_at');
                },
                'ordersById' => function ($q) {
                    $q->where('status', '!=', 'dibatalkan')->latest('created_at');
                },
            ])
            ->paginate($perPage)
            ->withQueryString();

        $historyData = $this->loadCustomerHistoryData($request, $unpaidByCustomerId);

        return view('admin.customers.index', array_merge([
            'customers' => $customers,
            'serviceAreas' => Order::serviceAreas(),
            'stats' => $stats,
            'segment' => $segment,
            'reminderFilter' => $reminderFilter,
            'sort' => $sort,
            'unpaidByCustomerId' => $unpaidByCustomerId,
        ], $historyData));
    }

    /**
     * Muat data panel riwayat pesanan pelanggan ketika parameter history_customer dipilih.
     *
     * @param  array<int, int>  $unpaidByCustomerId
     * @return array<string, mixed>
     */
    protected function loadCustomerHistoryData(Request $request, array $unpaidByCustomerId): array
    {
        $historyId = (int) $request->query('history_customer', 0);
        if ($historyId <= 0) {
            return [
                'historyCustomer' => null,
                'historyOrders' => collect(),
                'historyStats' => [],
                'historyPeriod' => 'bulan_ini',
                'historyFrom' => now()->startOfMonth()->toDateString(),
                'historyTo' => now()->toDateString(),
            ];
        }

        $historyCustomer = Customer::find($historyId);
        if (! $historyCustomer) {
            return [
                'historyCustomer' => null,
                'historyOrders' => collect(),
                'historyStats' => [],
                'historyPeriod' => 'bulan_ini',
                'historyFrom' => now()->startOfMonth()->toDateString(),
                'historyTo' => now()->toDateString(),
            ];
        }

        $shortMonths = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        $period = (string) $request->query('history_period', 'bulan_ini');
        if (! in_array($period, ['bulan_ini', 'bulan_lalu', 'semua', 'custom'], true)) {
            $period = 'bulan_ini';
        }

        $start = null;
        $end = null;
        $historyFrom = (string) $request->query('history_from', now()->startOfMonth()->toDateString());
        $historyTo = (string) $request->query('history_to', now()->toDateString());

        if ($period === 'bulan_ini') {
            $start = now()->startOfMonth();
            $end = now()->endOfDay();
            $historyFrom = $start->toDateString();
            $historyTo = $end->toDateString();
        } elseif ($period === 'bulan_lalu') {
            $start = now()->subMonthNoOverflow()->startOfMonth();
            $end = now()->subMonthNoOverflow()->endOfMonth();
            $historyFrom = $start->toDateString();
            $historyTo = $end->toDateString();
        } elseif ($period === 'custom') {
            try {
                $start = Carbon::parse($historyFrom)->startOfDay();
            } catch (\Throwable) {
                $start = now()->startOfMonth();
                $historyFrom = $start->toDateString();
            }
            try {
                $end = Carbon::parse($historyTo)->endOfDay();
            } catch (\Throwable) {
                $end = now()->endOfDay();
                $historyTo = $end->toDateString();
            }
        }

        $ordersQuery = Order::query()
            ->where('status', '!=', 'dibatalkan')
            ->where(function ($q) use ($historyCustomer): void {
                $q->where('customer_id', $historyCustomer->id)
                    ->orWhere(function ($q2) use ($historyCustomer): void {
                        $q2->whereNull('customer_id')
                            ->where('customer_phone', $historyCustomer->phone);
                    });
            });

        if ($start && $end) {
            $ordersQuery->whereBetween('created_at', [$start, $end]);
            $startLabel = $start->day.' '.($shortMonths[$start->month] ?? $start->format('M')).' '.$start->year;
            $endLabel = $end->day.' '.($shortMonths[$end->month] ?? $end->format('M')).' '.$end->year;
            $rangeLabel = "Pesan dari {$startLabel} sampai {$endLabel}.";
        } else {
            $rangeLabel = 'Menampilkan seluruh riwayat pesanan pelanggan.';
        }

        $historyOrders = $ordersQuery->latest('created_at')->latest('id')->get();

        return [
            'historyCustomer' => $historyCustomer,
            'historyOrders' => $historyOrders,
            'historyPeriod' => $period,
            'historyFrom' => $historyFrom,
            'historyTo' => $historyTo,
            'historyStats' => [
                'total_gallons' => (int) $historyOrders->sum('quantity'),
                'order_count' => $historyOrders->count(),
                'total_spent' => (int) $historyOrders->sum('total'),
                'unpaid_amount' => (int) ($unpaidByCustomerId[$historyCustomer->id] ?? 0),
                'range_label' => $rangeLabel,
            ],
        ];
    }

    /**
     * Menandai bahwa pelanggan telah dikirimi pengingat WhatsApp reorder hari ini.
     */
    public function markReminded(Request $request, Customer $customer)
    {
        $customer->update([
            'last_reminded_at' => now(),
            'remind_count' => ($customer->remind_count ?? 0) + 1,
        ]);

        ActivityLog::record(
            'pelanggan',
            'Pengingat Galon Terkirim',
            "Menandai pengingat isi ulang galon telah dikirim ke {$customer->name} ({$customer->phone})"
        );

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'last_reminded_at' => $customer->last_reminded_at->format('d/m/Y H:i'),
                'message' => "Pengingat untuk {$customer->name} berhasil ditandai.",
            ]);
        }

        return back()->with('success', "Pengingat isi ulang galon untuk {$customer->name} berhasil ditandai.");
    }

    /**
     * Endpoint pemeriksaan pelanggan dobel (Aturan Bisnis No. 7).
     * Mengecek apakah nomor HP (minimal 9 digit) atau nama sudah terdaftar di sistem.
     */
    public function checkDuplicate(Request $request): JsonResponse
    {
        $rawPhone = trim((string) $request->query('phone', ''));
        $rawName = trim((string) $request->query('name', ''));
        $excludeId = (int) $request->query('exclude_id', 0);

        $matchedCustomer = null;
        $matchedBy = null;

        // 1. Cek berdasarkan nomor HP jika minimal 9 digit angka
        $digits = preg_replace('/\D/', '', $rawPhone);
        if (strlen($digits) >= 9) {
            $normalizedPhone = Order::normalizePhone($digits);
            $query = Customer::query();
            if ($excludeId > 0) {
                $query->where('id', '!=', $excludeId);
            }

            $matchedCustomer = $query->where(function ($q) use ($normalizedPhone, $digits): void {
                $q->where('phone', $normalizedPhone)
                    ->orWhere('phone', $digits)
                    ->orWhere('phone', 'like', "%{$digits}");
            })->first();

            if ($matchedCustomer) {
                $matchedBy = 'phone';
            }
        }

        // 2. Cek berdasarkan Nama (exact case-insensitive match) jika belum cocok via nomor HP
        if (! $matchedCustomer && strlen($rawName) >= 3) {
            $query = Customer::query();
            if ($excludeId > 0) {
                $query->where('id', '!=', $excludeId);
            }

            $matchedCustomer = $query->where(function ($q) use ($rawName): void {
                $q->whereRaw('LOWER(TRIM(name)) = ?', [strtolower($rawName)]);
            })->first();

            if ($matchedCustomer) {
                $matchedBy = 'name';
            }
        }

        if (! $matchedCustomer) {
            return response()->json([
                'exists' => false,
            ]);
        }

        $code = $matchedCustomer->customer_code ?: ('CU-'.str_pad((string) (10065 + $matchedCustomer->id), 5, '0', STR_PAD_LEFT));
        $phoneDisplay = $matchedCustomer->hasRealPhone() ? $matchedCustomer->phone : '-';

        return response()->json([
            'exists' => true,
            'matched_by' => $matchedBy,
            'message' => "Sudah ada {$matchedCustomer->name}".($phoneDisplay !== '-' ? " ({$phoneDisplay})" : '').'. Pakai pelanggan ini?',
            'customer' => [
                'id' => $matchedCustomer->id,
                'customer_code' => $code,
                'name' => $matchedCustomer->name,
                'phone' => $phoneDisplay,
                'service_area' => $matchedCustomer->service_area ?? '',
                'address' => $matchedCustomer->address ?? '',
                'gender' => $matchedCustomer->gender ?? '',
                'special_notes' => $matchedCustomer->special_notes ?? '',
                'total_orders' => (int) ($matchedCustomer->total_orders ?? 0),
            ],
        ]);
    }

    public function store(Request $request)
    {
        if (Auth::user() && method_exists(Auth::user(), 'canManageCustomers') && ! Auth::user()->canManageCustomers()) {
            return back()->with('error', 'Akses ditolak: Anda tidak memiliki izin untuk menambah, mengubah, atau menghapus data pelanggan.');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:25'],
            'gender' => ['nullable', 'in:laki_laki,perempuan'],
            'service_area' => ['nullable', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:1000'],
            'special_notes' => ['nullable', 'string', 'max:500'],
            'force_new' => ['nullable', 'boolean'],
        ]);

        $normalizedPhone = Order::normalizePhone($data['phone']);
        $forceNew = $request->boolean('force_new');

        if ($forceNew) {
            $customer = Customer::create([
                'name' => $data['name'],
                'phone' => $normalizedPhone,
                'gender' => $data['gender'] ?? null,
                'service_area' => ! empty($data['service_area']) ? $data['service_area'] : null,
                'address' => ! empty($data['address']) ? $data['address'] : null,
                'special_notes' => ! empty($data['special_notes']) ? $data['special_notes'] : null,
            ]);
        } else {
            $customer = Customer::updateOrCreate(
                ['phone' => $normalizedPhone],
                [
                    'name' => $data['name'],
                    'gender' => $data['gender'] ?? null,
                    'service_area' => ! empty($data['service_area']) ? $data['service_area'] : null,
                    'address' => ! empty($data['address']) ? $data['address'] : null,
                    'special_notes' => ! empty($data['special_notes']) ? $data['special_notes'] : null,
                ]
            );
        }

        ActivityLog::record(
            'pelanggan',
            'Tambah Pelanggan',
            "Menambahkan data pelanggan {$customer->name} ({$customer->phone})"
        );

        return back()->with('success', "Data pelanggan {$customer->name} berhasil ditambahkan.");
    }

    public function update(Request $request, Customer $customer)
    {
        if (Auth::user() && method_exists(Auth::user(), 'canManageCustomers') && ! Auth::user()->canManageCustomers()) {
            return back()->with('error', 'Akses ditolak: Anda tidak memiliki izin untuk menambah, mengubah, atau menghapus data pelanggan.');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:25'],
            'gender' => ['nullable', 'in:laki_laki,perempuan'],
            'service_area' => ['nullable', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:1000'],
            'special_notes' => ['nullable', 'string', 'max:500'],
            'is_blocked' => ['nullable', 'boolean'],
        ]);

        $oldPhone = $customer->phone;
        $rawPhoneInput = trim((string) ($data['phone'] ?? ''));
        if ($rawPhoneInput === '' || str_starts_with($rawPhoneInput, 'WALKIN-') || $rawPhoneInput === '-') {
            $normalizedPhone = str_starts_with((string) $oldPhone, 'WALKIN-')
                ? $oldPhone
                : Customer::makePlaceholderPhone($customer->customer_code);
        } else {
            $normalizedPhone = Order::normalizePhone($rawPhoneInput);
        }

        $customer->update([
            'name' => $data['name'],
            'phone' => $normalizedPhone,
            'gender' => array_key_exists('gender', $data) ? ($data['gender'] ?: null) : $customer->gender,
            'service_area' => $data['service_area'] ?: null,
            'address' => $data['address'] ?: $customer->address,
            'special_notes' => $data['special_notes'] ?? $customer->special_notes,
            'is_blocked' => $request->has('is_blocked') ? $request->boolean('is_blocked') : $customer->is_blocked,
        ]);

        // Sinkronkan juga ke pesanan yang terhubung ke pelanggan ini
        try {
            $orderUpdate = ['customer_name' => $data['name']];
            if (Customer::isRealPhone($normalizedPhone)) {
                $orderUpdate['customer_phone'] = $normalizedPhone;
            }
            if (! empty($data['service_area'])) {
                $orderUpdate['service_area'] = $data['service_area'];
            }
            if (Schema::hasColumn('orders', 'customer_id')) {
                Order::where('customer_id', $customer->id)->update($orderUpdate);
            }
            if (Customer::isRealPhone($oldPhone)) {
                Order::where('customer_phone', $oldPhone)->update($orderUpdate);
            }
        } catch (\Throwable) {
        }

        ActivityLog::record(
            'pelanggan',
            'Ubah Pelanggan',
            "Memperbarui data pelanggan {$customer->name} ({$customer->phone})"
        );

        return back()->with('success', "Data pelanggan {$customer->name} berhasil diperbarui.");
    }

    public function destroy(Customer $customer)
    {
        if (Auth::user() && method_exists(Auth::user(), 'canManageCustomers') && ! Auth::user()->canManageCustomers()) {
            return back()->with('error', 'Akses ditolak: Anda tidak memiliki izin untuk menambah, mengubah, atau menghapus data pelanggan.');
        }

        $name = $customer->name;
        $phone = $customer->phone;

        $customer->delete();

        ActivityLog::record(
            'pelanggan',
            'Hapus Pelanggan',
            "Menghapus data pelanggan {$name} ({$phone})"
        );

        return back()->with('success', "Data pelanggan {$name} berhasil dihapus.");
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $this->ensureCustomersSynced();

        $search = trim((string) $request->query('q', ''));
        $query = Customer::query()
            ->select('customers.*')
            ->selectSub(
                Order::selectRaw('MAX(created_at)')
                    ->whereColumn('orders.customer_phone', 'customers.phone'),
                'last_order_at'
            );

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('service_area', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%");
                if (Schema::hasColumn('customers', 'customer_code')) {
                    $q->orWhere('customer_code', 'like', "%{$search}%");
                }
            });
        }

        $rows = $query->orderByDesc('updated_at')->get();

        if (strtolower((string) $request->query('format', 'csv')) === 'xlsx') {
            return ToyaExcelReportBuilder::downloadCustomersWorkbook($rows);
        }

        $filename = 'pelanggan-toya-'.now()->format('Ymd-His').'.csv';

        ActivityLog::record('pelanggan', 'Ekspor Data Pelanggan CSV', 'Mengunduh data pelanggan.');

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'Kode Pelanggan',
                'Nama Pelanggan',
                'Nomor WhatsApp',
                'Desa / Kecamatan',
                'Alamat Lengkap',
                'Total Jumlah Pesanan',
                'Total Nilai Transaksi (Rp)',
                'Tanggal Pesanan Terakhir',
            ]);

            foreach ($rows as $r) {
                fputcsv($out, [
                    $r->customer_code ?: '-',
                    $r->name,
                    $r->phone,
                    $r->service_area ?: 'Ambil Sendiri di Depot',
                    $r->address ?: '-',
                    $r->total_orders,
                    $r->total_spent,
                    $r->last_order_at ?: '-',
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
