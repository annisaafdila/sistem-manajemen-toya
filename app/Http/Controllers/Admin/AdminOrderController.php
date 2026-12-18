<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Courier;
use App\Models\Customer;
use App\Models\DailyCashClosure;
use App\Models\GallonLoan;
use App\Models\InventoryItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Setting;
use App\Models\StockLog;
use App\Support\ChartFormatter;
use App\Support\ToyaExcelReportBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminOrderController extends Controller
{
    public function index(Request $request)
    {
        $query = Order::with(['customer', 'items']);

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $numericSearch = preg_replace('/[^0-9]/', '', $search);
            $query->where(function ($q) use ($search, $numericSearch) {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhere('invoice_number', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_phone', 'like', "%{$search}%")
                    ->orWhere('product_type', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%")
                    ->orWhere('courier_name', 'like', "%{$search}%")
                    ->orWhereHas('items', function ($iq) use ($search) {
                        $iq->where('product_code', 'like', "%{$search}%")
                            ->orWhere('product_name', 'like', "%{$search}%");
                    });

                if ($numericSearch !== '' && is_numeric($numericSearch)) {
                    $val = (int) $numericSearch;
                    $q->orWhere('total', $val)
                        ->orWhere('unit_price', $val)
                        ->orWhereHas('items', function ($iq) use ($val) {
                            $iq->where('unit_price', $val)
                                ->orWhere('subtotal', $val);
                        });
                }

                if (Schema::hasColumn('customers', 'customer_code')) {
                    $q->orWhereHas('customer', function ($cq) use ($search) {
                        $cq->where('customer_code', 'like', "%{$search}%");
                    });
                }
            });
        }

        $priceFilter = $request->query('price');
        if ($priceFilter !== null && $priceFilter !== '') {
            $priceInt = (int) preg_replace('/[^0-9]/', '', (string) $priceFilter);
            if ($priceInt > 0) {
                $query->where(function ($q) use ($priceInt) {
                    $q->where('unit_price', $priceInt)
                        ->orWhere('total', $priceInt)
                        ->orWhereHas('items', function ($iq) use ($priceInt) {
                            $iq->where('unit_price', $priceInt);
                        });
                });
            }
        }

        if ($request->filled('status')) {
            $statusParam = (string) $request->query('status');
            if ($statusParam === 'baru') {
                $query->where('status', 'dikonfirmasi');
            } elseif ($statusParam === 'belum_lunas') {
                $query->where('payment_status', '!=', 'lunas')
                    ->whereNotIn('status', ['menunggu_konfirmasi', 'dibatalkan'])
                    ->where('total', '>', 0);
            } elseif ($statusParam === 'free') {
                $query->whereNotIn('status', ['menunggu_konfirmasi', 'dibatalkan'])
                    ->where(function ($q): void {
                        $q->where('total', 0)
                            ->orWhere('unit_price', 0)
                            ->orWhere('product_type', 'free')
                            ->orWhere('payment_method', 'free')
                            ->orWhere('payment_method', 'gratis')
                            ->orWhere('notes', 'like', '%free%')
                            ->orWhere('notes', 'like', '%gratis%')
                            ->orWhereHas('items', function ($iq): void {
                                $iq->where('product_code', 'like', '%free%')
                                    ->orWhere('product_name', 'like', '%free%')
                                    ->orWhere('unit_price', 0)
                                    ->orWhere('subtotal', 0);
                            });
                    });
            } else {
                $query->where('status', $statusParam);
            }
        } else {
            $query->whereNotIn('status', ['menunggu_konfirmasi', 'dibatalkan']);
        }

        if ($request->filled('payment_status')) {
            $payStatusParam = (string) $request->query('payment_status');
            if ($payStatusParam === 'belum_lunas') {
                $query->where('payment_status', '!=', 'lunas');
            } else {
                $query->where('payment_status', $payStatusParam);
            }
        }

        if ($request->filled('payment_method')) {
            $query->where('payment_method', (string) $request->query('payment_method'));
        }

        if ($request->filled('delivery_method')) {
            $query->where('delivery_method', (string) $request->query('delivery_method'));
        }

        if ($request->filled('order_source') && Schema::hasColumn('orders', 'order_source')) {
            $src = (string) $request->query('order_source');
            if ($src === 'website') {
                $query->where(function ($q) {
                    $q->where('order_source', 'website')
                        ->orWhere(function ($q2) {
                            $q2->whereNull('order_source')->where('is_manual', false);
                        });
                });
            } else {
                $query->where('order_source', $src);
            }
        }

        if ($request->filled('service_area')) {
            $query->where('service_area', (string) $request->query('service_area'));
        }

        $dateFrom = $request->filled('date_from') ? (string) $request->query('date_from') : null;
        $dateTo = $request->filled('date_to') ? (string) $request->query('date_to') : null;
        if ($dateFrom) {
            try {
                $dateFrom = Carbon::parse($dateFrom)->toDateString();
            } catch (\Throwable) {
                $dateFrom = null;
            }
        }
        if ($dateTo) {
            try {
                $dateTo = Carbon::parse($dateTo)->toDateString();
            } catch (\Throwable) {
                $dateTo = null;
            }
        }
        if ($dateFrom && $dateTo && $dateFrom > $dateTo) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }

        $hasCustomDateRange = ($dateFrom !== null || $dateTo !== null);

        if ($dateFrom !== null) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }

        if ($dateTo !== null) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        $currentYear = (int) now()->year;
        $rawYear = (int) $request->query('year', $request->query('tahun', 0));
        $selectedYear = ($rawYear >= 2020 && $rawYear <= $currentYear + 2) ? $rawYear : null;

        $rawMonth = (int) $request->query('month', $request->query('bulan', 0));
        $selectedMonth = ($rawMonth >= 1 && $rawMonth <= 12) ? $rawMonth : null;

        if ($selectedYear !== null && ! $hasCustomDateRange) {
            $query->whereYear('created_at', $selectedYear);
        }

        if ($selectedMonth !== null && ! $hasCustomDateRange) {
            $query->whereMonth('created_at', $selectedMonth);
        }

        $summaryBaseQuery = clone $query;
        $summaryTotalOrders = (clone $summaryBaseQuery)->count();
        $summaryTotalGallons = (int) (clone $summaryBaseQuery)->sum('quantity');
        $summaryTotalAmount = (int) (clone $summaryBaseQuery)->sum('total');

        $summaryCustomerRows = (clone $summaryBaseQuery)
            ->select(['customer_id', 'customer_name', 'customer_phone'])
            ->get();
        $uniqueCustomerKeys = [];
        foreach ($summaryCustomerRows as $rowCust) {
            if (! empty($rowCust->customer_id)) {
                $uniqueCustomerKeys['id:'.$rowCust->customer_id] = true;
            } else {
                $normPhone = Order::normalizePhone((string) $rowCust->customer_phone);
                $hasRealPhone = $normPhone !== '' && $normPhone !== '6280000000000';
                $key = $hasRealPhone
                    ? 'p:'.$normPhone
                    : 'n:'.strtolower(trim((string) $rowCust->customer_name));
                if ($key !== 'n:') {
                    $uniqueCustomerKeys[$key] = true;
                }
            }
        }

        $monthNamesMap = ChartFormatter::monthNames();
        if ($hasCustomDateRange) {
            $fromLbl = $dateFrom ? Carbon::parse($dateFrom)->translatedFormat('d M Y') : '...';
            $toLbl = $dateTo ? Carbon::parse($dateTo)->translatedFormat('d M Y') : '...';
            $summaryPeriodLabel = $fromLbl.' – '.$toLbl;
        } elseif ($selectedMonth !== null && $selectedYear !== null) {
            $summaryPeriodLabel = ($monthNamesMap[$selectedMonth] ?? 'Bulan '.$selectedMonth).' '.$selectedYear;
        } elseif ($selectedMonth !== null) {
            $summaryPeriodLabel = 'Bulan '.($monthNamesMap[$selectedMonth] ?? $selectedMonth);
        } elseif ($selectedYear !== null) {
            $summaryPeriodLabel = 'Tahun '.$selectedYear;
        } else {
            $summaryPeriodLabel = 'Semua periode';
        }

        $summaryReceivableRows = (clone $summaryBaseQuery)
            ->where('status', '!=', 'dibatalkan')
            ->where('payment_status', '!=', 'lunas')
            ->where('total', '>', 0)
            ->select(['total', 'paid_amount'])
            ->get();
        $summaryReceivableAmount = 0;
        $summaryReceivableCount = 0;
        foreach ($summaryReceivableRows as $rRec) {
            $rem = max(0, (int) $rRec->total - (int) ($rRec->paid_amount ?? 0));
            if ($rem > 0) {
                $summaryReceivableAmount += $rem;
                $summaryReceivableCount++;
            }
        }

        $orderSummary = [
            'total_orders' => $summaryTotalOrders,
            'unique_customers' => count($uniqueCustomerKeys),
            'total_gallons' => $summaryTotalGallons,
            'total_amount' => $summaryTotalAmount,
            'total_receivable' => $summaryReceivableAmount,
            'receivable_count' => $summaryReceivableCount,
            'period_label' => $summaryPeriodLabel,
        ];

        $perPageRaw = (string) $request->query('per_page', '20');
        $perPage = match ($perPageRaw) {
            '15', '20', '50', '100', '250' => (int) $perPageRaw,
            'all' => max(1, $summaryTotalOrders),
            default => 20,
        };

        $orders = $query->latest('created_at')->latest('id')->paginate($perPage)->withQueryString();

        $periodCountQuery = Order::query()
            ->when($dateFrom !== null, fn ($q) => $q->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo !== null, fn ($q) => $q->whereDate('created_at', '<=', $dateTo))
            ->when($selectedYear !== null && ! $hasCustomDateRange, fn ($q) => $q->whereYear('created_at', $selectedYear))
            ->when($selectedMonth !== null && ! $hasCustomDateRange, fn ($q) => $q->whereMonth('created_at', $selectedMonth));

        $waitingCount = (clone $periodCountQuery)->where('status', 'menunggu_konfirmasi')->count();
        $confirmedCount = (clone $periodCountQuery)->where('status', 'dikonfirmasi')->count();
        $approvedPeriodQuery = (clone $periodCountQuery)->whereNotIn('status', ['menunggu_konfirmasi', 'dibatalkan']);

        $statusCounts = [
            'all' => (clone $approvedPeriodQuery)->count(),
            'baru' => $confirmedCount,
            'menunggu_konfirmasi' => $waitingCount,
            'dikonfirmasi' => $confirmedCount,
            'diproses' => (clone $periodCountQuery)->where('status', 'diproses')->count(),
            'dikirim' => (clone $periodCountQuery)->where('status', 'dikirim')->count(),
            'selesai' => (clone $periodCountQuery)->where('status', 'selesai')->count(),
            'dibatalkan' => (clone $periodCountQuery)->where('status', 'dibatalkan')->count(),
            'belum_lunas' => (clone $approvedPeriodQuery)->where('payment_status', '!=', 'lunas')->where('total', '>', 0)->count(),
            'free' => (clone $approvedPeriodQuery)->where(function ($q): void {
                $q->where('total', 0)
                    ->orWhere('unit_price', 0)
                    ->orWhere('product_type', 'free')
                    ->orWhere('payment_method', 'free')
                    ->orWhere('payment_method', 'gratis')
                    ->orWhere('notes', 'like', '%free%')
                    ->orWhere('notes', 'like', '%gratis%')
                    ->orWhereHas('items', function ($iq): void {
                        $iq->where('product_code', 'like', '%free%')
                            ->orWhere('product_name', 'like', '%free%')
                            ->orWhere('unit_price', 0)
                            ->orWhere('subtotal', 0);
                    });
            })->count(),
        ];

        $overdueThreshold = now()->subDays(30);
        $overdueReceivableCount = Order::query()
            ->where('payment_status', '!=', 'lunas')
            ->whereNotIn('status', ['menunggu_konfirmasi', 'dibatalkan'])
            ->where(function ($q) use ($overdueThreshold) {
                $q->where(function ($q2) use ($overdueThreshold) {
                    $q2->whereNotNull('invoice_date')
                        ->whereDate('invoice_date', '<=', $overdueThreshold);
                })->orWhere(function ($q2) use ($overdueThreshold) {
                    $q2->whereNull('invoice_date')
                        ->whereDate('created_at', '<=', $overdueThreshold);
                });
            })
            ->count();

        $inventoryItems = $this->loadInventoryItems();
        $pricePresets = $inventoryItems
            ->filter(fn ($item): bool => Str::startsWith((string) $item->code, 'TY-1'))
            ->pluck('selling_price')
            ->map(fn ($price): int => (int) $price)
            ->unique()
            ->sort()
            ->values()
            ->all();

        if (empty($pricePresets)) {
            $pricePresets = [5000, 6000, 7000, 8000, 10000];
        }

        $isAdmin = Auth::user() && method_exists(Auth::user(), 'isAdmin') && Auth::user()->isAdmin();
        $incomingOrders = $isAdmin
            ? Order::with(['customer', 'items'])
                ->where('status', 'menunggu_konfirmasi')
                ->latest('created_at')
                ->get()
            : collect();

        return view('admin.orders.index', [
            'orders' => $orders,
            'orderSummary' => $orderSummary,
            'incomingOrders' => $incomingOrders,
            'statusCounts' => $statusCounts,
            'serviceAreas' => Order::serviceAreas(),
            'selectedMonth' => $selectedMonth,
            'selectedYear' => $selectedYear,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'hasCustomDateRange' => $hasCustomDateRange,
            'overdueReceivableCount' => $overdueReceivableCount,
            'monthOptions' => ChartFormatter::monthNames(),
            'availableYears' => ChartFormatter::availableYears((int) ($selectedYear ?? $currentYear)),
            'quickCustomers' => $this->buildQuickCustomers(),
            'nextCustomerCode' => Schema::hasTable('customers') ? Customer::generateCustomerCode() : 'CU-10066',
            'inventoryItems' => $inventoryItems,
            'pricePresets' => $pricePresets,
            'courierOptions' => $this->buildCourierOptions(),
        ]);
    }

    /**
     * Daftar pelanggan ringkas untuk panel Pesanan Baru (urut order terbaru + sisa piutang).
     *
     * @return array<int, array{id: int, customer_code: string, gender: string, gender_label: string, name: string, phone: string, display_phone: string, service_area: string, address: string, last_order_label: string, unpaid_amount: int}>
     */
    protected function buildQuickCustomers(): array
    {
        if (! Schema::hasTable('customers')) {
            return [];
        }

        $customers = Customer::query()
            ->select('customers.*')
            ->selectSub(
                Order::query()
                    ->selectRaw('MAX(created_at)')
                    ->where('orders.status', '!=', 'dibatalkan')
                    ->where(function ($q): void {
                        $q->whereColumn('orders.customer_id', 'customers.id')
                            ->orWhere(function ($q2): void {
                                $q2->whereNull('orders.customer_id')
                                    ->whereColumn('orders.customer_phone', 'customers.phone');
                            });
                    }),
                'last_order_at'
            )
            ->selectSub(
                Order::query()
                    ->selectRaw("COALESCE(SUM(CASE WHEN orders.status != 'dibatalkan' AND (orders.payment_status IN ('belum_dibayar', 'sebagian') OR (orders.payment_method = 'piutang' AND orders.payment_status != 'lunas')) THEN (orders.total - COALESCE(orders.paid_amount, 0)) ELSE 0 END), 0)")
                    ->where(function ($q): void {
                        $q->whereColumn('orders.customer_id', 'customers.id')
                            ->orWhere(function ($q2): void {
                                $q2->whereNull('orders.customer_id')
                                    ->whereColumn('orders.customer_phone', 'customers.phone');
                            });
                    }),
                'unpaid_amount'
            )
            ->orderByDesc('last_order_at')
            ->orderByDesc('customers.id')
            ->get();

        return $customers->map(function (Customer $cust): array {
            $lastDt = $cust->last_order_at ? Carbon::parse($cust->last_order_at) : null;

            return [
                'id' => (int) $cust->id,
                'customer_code' => (string) ($cust->customer_code ?: 'CU-'.str_pad((string) (10065 + (int) $cust->id), 5, '0', STR_PAD_LEFT)),
                'gender' => (string) ($cust->gender ?? ''),
                'gender_label' => (string) ($cust->genderLabel() ?? ''),
                'name' => (string) $cust->name,
                'phone' => (string) $cust->phone,
                'display_phone' => $cust->displayPhone(),
                'service_area' => (string) ($cust->service_area ?? ''),
                'address' => (string) ($cust->address ?? ''),
                'last_order_label' => $lastDt ? 'terakhir order '.mb_strtolower($cust->lastOrderRelativeLabel($lastDt)) : 'belum pernah order',
                'unpaid_amount' => max(0, (int) ($cust->unpaid_amount ?? 0)),
            ];
        })->values()->all();
    }

    /**
     * Daftar opsi pengantar yang tampil di tombol pilihan cepat.
     * Terintegrasi dinamis dengan master data Pengantar aktif.
     *
     * @return array<int, string>
     */
    protected function buildCourierOptions(): array
    {
        if (Schema::hasTable('couriers')) {
            $activeCouriers = Courier::query()
                ->where('is_active', true)
                ->orderBy('id')
                ->pluck('name')
                ->map(fn ($name): string => trim((string) $name))
                ->filter()
                ->values()
                ->all();

            if (! empty($activeCouriers)) {
                return $activeCouriers;
            }
        }

        return [];
    }

    public function createManual()
    {
        if (Auth::user() && method_exists(Auth::user(), 'canCreateOrder') && ! Auth::user()->canCreateOrder()) {
            return redirect()->route('admin.orders.index')->with('error', 'Akses ditolak: Akun Anda tidak memiliki izin untuk menambah pesanan.');
        }

        return view('admin.orders.create', [
            'serviceAreas' => Order::serviceAreas(),
            'priceIsiUlang' => Order::currentPriceIsiUlang(),
            'priceGalonBaru' => Order::currentPriceGalonBaru(),
            'freeShippingMinQty' => Order::freeShippingMinQty(),
            'inventoryItems' => $this->loadInventoryItems(),
            'courierOptions' => $this->buildCourierOptions(),
        ]);
    }

    public function storeManual(Request $request)
    {
        if (Auth::user() && method_exists(Auth::user(), 'canCreateOrder') && ! Auth::user()->canCreateOrder()) {
            return back()->with('error', 'Akses ditolak: Akun Anda tidak memiliki izin untuk menambah pesanan.');
        }

        if ($request->boolean('is_quick_order')) {
            return $this->storeQuickOrder($request);
        }

        $phoneInput = trim((string) $request->input('customer_phone', ''));
        if ($phoneInput === '' && $request->input('order_source') === 'langsung') {
            $rawPhone = $this->generateWalkinPhoneKey();
        } else {
            $rawPhone = Order::normalizePhone($phoneInput);
        }

        $request->merge([
            'customer_phone' => $rawPhone,
            'qty_isi_ulang' => (int) $request->input('qty_isi_ulang', 0),
            'qty_galon_baru' => (int) $request->input('qty_galon_baru', 0),
        ]);

        $isDiantar = $request->input('delivery_method') === 'diantar';

        $data = $request->validate([
            'order_source' => ['nullable', Rule::in(['whatsapp', 'langsung', 'website'])],
            'customer_code' => ['nullable', 'string', 'max:20'],
            'customer_gender' => ['nullable', Rule::in(['laki_laki', 'perempuan'])],
            'customer_name' => ['required', 'string', 'max:100'],
            'customer_phone' => ['required', 'string', 'min:10', 'max:25'],
            'item_isi_ulang_code' => ['nullable', 'string', 'max:20'],
            'item_galon_baru_code' => ['nullable', 'string', 'max:20'],
            'qty_isi_ulang' => ['required', 'integer', 'min:0', 'max:1000'],
            'qty_galon_baru' => ['required', 'integer', 'min:0', 'max:1000'],
            'unit_price' => ['nullable', 'integer', 'min:0', 'max:500000'],
            'delivery_method' => ['required', Rule::in(['diantar', 'ambil_sendiri'])],
            'service_area' => [$isDiantar ? 'required' : 'nullable', 'string', 'max:150'],
            'address' => [$isDiantar ? 'required' : 'nullable', 'string', 'max:1000'],
            'landmark' => ['nullable', 'string', 'max:255'],
            'maps_link' => ['nullable', 'string', 'max:500'],
            'delivery_date' => ['nullable', 'date'],
            'courier_name' => ['nullable', 'string', 'max:100'],
            'payment_method' => ['required', Rule::in(['cod', 'tunai', 'transfer', 'qris', 'piutang'])],
            'payment_status' => ['required', Rule::in(['belum_dibayar', 'sebagian', 'lunas', 'dibatalkan'])],
            'paid_amount' => ['nullable', 'integer', 'min:0'],
            'status' => ['required', Rule::in(array_keys(Order::STATUSES))],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if (! $isDiantar && $data['status'] === 'dikirim') {
            return back()->withInput()->with('error', 'Pesanan Ambil Sendiri tidak menggunakan status Dalam Pengiriman.');
        }

        $qtyIsiUlang = (int) $data['qty_isi_ulang'];
        $qtyGalonBaru = (int) $data['qty_galon_baru'];
        $totalQty = $qtyIsiUlang + $qtyGalonBaru;

        if ($totalQty < 1) {
            return back()->withInput()->withErrors(['qty_isi_ulang' => 'Minimal pesanan adalah 1 galon.']);
        }

        $selectedIsiUlangItem = ! empty($data['item_isi_ulang_code'])
            ? $this->resolveInventoryItem((string) $data['item_isi_ulang_code'])
            : $this->resolveInventoryItem(null, Order::currentPriceIsiUlang(), 'isi_ulang');
        $selectedGalonBaruItem = ! empty($data['item_galon_baru_code'])
            ? $this->resolveInventoryItem((string) $data['item_galon_baru_code'])
            : $this->resolveInventoryItem(null, Order::currentPriceGalonBaru(), 'galon_baru');

        $priceIsiUlang = (! empty($data['item_isi_ulang_code']) && $selectedIsiUlangItem)
            ? (int) $selectedIsiUlangItem->selling_price
            : Order::currentPriceIsiUlang();
        $priceGalonBaru = (! empty($data['item_galon_baru_code']) && $selectedGalonBaruItem)
            ? (int) $selectedGalonBaruItem->selling_price
            : Order::currentPriceGalonBaru();
        $subtotalIsiUlang = $qtyIsiUlang * $priceIsiUlang;
        $subtotalGalonBaru = $qtyGalonBaru * $priceGalonBaru;
        $subtotal = $subtotalIsiUlang + $subtotalGalonBaru;
        $shippingCost = Order::calculateShippingCost($data['delivery_method'], $totalQty, $data['service_area'] ?? null);
        $total = $subtotal + $shippingCost;

        if ($qtyIsiUlang > 0 && $qtyGalonBaru > 0) {
            $productType = 'campuran';
            $unitPrice = (int) round($subtotal / $totalQty);
        } elseif ($qtyGalonBaru > 0) {
            $productType = 'galon_baru';
            $unitPrice = $priceGalonBaru;
        } else {
            $productType = 'isi_ulang';
            $unitPrice = $priceIsiUlang;
        }

        $finalPaymentMethod = $data['payment_method'];
        $finalPaymentStatus = $data['payment_status'];
        $finalPaidAmount = (int) ($data['paid_amount'] ?? 0);

        if ($finalPaymentMethod === 'piutang' && $finalPaymentStatus === 'lunas') {
            $finalPaymentStatus = 'belum_dibayar';
            $finalPaidAmount = 0;
        }

        return $this->persistManualOrder([
            'customer_code' => trim((string) ($data['customer_code'] ?? '')),
            'customer_gender' => $data['customer_gender'] ?? null,
            'customer_name' => $data['customer_name'],
            'customer_phone' => $data['customer_phone'],
            'service_area' => $isDiantar ? ($data['service_area'] ?? null) : null,
            'address' => $isDiantar ? ($data['address'] ?? 'Diantar ke alamat pelanggan') : 'Ambil sendiri di depot',
            'landmark' => $isDiantar ? ($data['landmark'] ?? null) : null,
            'maps_link' => $isDiantar ? ($data['maps_link'] ?? null) : null,
            'notes' => $data['notes'] ?? null,
            'product_type' => $productType,
            'qty_isi_ulang' => $qtyIsiUlang,
            'qty_galon_baru' => $qtyGalonBaru,
            'quantity' => $totalQty,
            'unit_price' => $unitPrice,
            'price_isi_ulang' => $priceIsiUlang,
            'subtotal_isi_ulang' => $subtotalIsiUlang,
            'item_isi_ulang_code' => (string) ($selectedIsiUlangItem?->code ?? 'isi_ulang'),
            'item_isi_ulang_name' => (string) ($selectedIsiUlangItem?->name ?? 'Isi Ulang Air Galon'),
            'price_galon_baru' => $priceGalonBaru,
            'subtotal_galon_baru' => $subtotalGalonBaru,
            'item_galon_baru_code' => (string) ($selectedGalonBaruItem?->code ?? 'galon_baru'),
            'item_galon_baru_name' => (string) ($selectedGalonBaruItem?->name ?? 'Beli Kemasan Galon'),
            'shipping_cost' => $shippingCost,
            'total' => $total,
            'delivery_method' => $data['delivery_method'],
            'delivery_date' => $data['delivery_date'] ?? now()->toDateString(),
            'courier_name' => $data['courier_name'] ?? null,
            'payment_method' => $finalPaymentMethod,
            'payment_status' => $finalPaymentStatus,
            'paid_amount' => $finalPaidAmount,
            'status' => $data['status'],
            'order_source' => $data['order_source'] ?? ($isDiantar ? 'whatsapp' : 'langsung'),
            'order_timestamp' => null,
            'selected_customer' => null,
            'redirect_to_index' => false,
        ]);
    }

    /**
     * Menyimpan pesanan cepat dari panel Pesanan Baru pada halaman Pesanan.
     */
    protected function storeQuickOrder(Request $request)
    {
        $customerMode = $request->input('customer_mode', 'existing') === 'new' ? 'new' : 'existing';
        $isDiantar = $request->input('delivery_method', 'diantar') === 'diantar';

        if ($request->filled('customer_code')) {
            $request->merge([
                'customer_code' => Str::upper(trim((string) $request->input('customer_code'))),
            ]);
        }

        $customerCodeRules = ['nullable', 'string', 'max:20'];
        if ($customerMode === 'new' && Schema::hasColumn('customers', 'customer_code')) {
            $customerCodeRules[] = Rule::unique('customers', 'customer_code');
        }

        $data = $request->validate([
            'customer_mode' => ['required', Rule::in(['existing', 'new'])],
            'selected_customer_id' => [$customerMode === 'existing' ? 'required' : 'nullable', 'integer', 'exists:customers,id'],
            'customer_code' => $customerCodeRules,
            'customer_gender' => ['nullable', Rule::in(['laki_laki', 'perempuan'])],
            'customer_name' => [$customerMode === 'new' ? 'required' : 'nullable', 'string', 'max:100'],
            'customer_phone' => ['nullable', 'string', 'max:25'],
            'order_date' => ['nullable', 'date'],
            'order_status' => ['nullable', Rule::in(['selesai', 'proses', 'dikonfirmasi', 'auto'])],
            'direct_completed' => ['nullable', 'boolean'],
            'inventory_item_code' => ['nullable', 'string', 'max:20'],
            'is_free' => ['nullable', 'boolean'],
            'qty_galon' => ['required', 'integer', 'min:1', 'max:1000'],
            'unit_price' => ['required', 'integer', 'min:0', 'max:1000000'],
            'delivery_method' => ['required', Rule::in(['diantar', 'ambil_sendiri'])],
            'service_area' => ['nullable', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:1000'],
            'courier_name' => ['nullable', 'string', 'max:100'],
            'payment_method' => ['required', Rule::in(['tunai', 'transfer', 'qris', 'piutang', 'cod'])],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'selected_customer_id.required' => 'Pilih pelanggan lama terlebih dahulu atau pindah ke tab Pelanggan baru.',
            'customer_name.required' => 'Nama pelanggan baru wajib diisi.',
            'customer_code.unique' => 'ID pelanggan tersebut sudah digunakan pelanggan lain.',
            'unit_price.required' => 'Silakan pilih produk atau harga per galon terlebih dahulu.',
        ]);

        $selectedCustomer = null;
        if ($customerMode === 'existing') {
            $selectedCustomer = Customer::findOrFail((int) $data['selected_customer_id']);
            $customerName = $selectedCustomer->name;
            $customerPhone = $selectedCustomer->phone;
        } else {
            $customerName = trim((string) $data['customer_name']);
            $phoneInput = trim((string) ($data['customer_phone'] ?? ''));
            $customerPhone = $phoneInput !== '' ? Order::normalizePhone($phoneInput) : $this->generateWalkinPhoneKey();
        }

        $courierRaw = trim((string) ($data['courier_name'] ?? ''));
        $courierName = ($courierRaw === '' || $courierRaw === 'Belum ditentukan') ? null : $courierRaw;

        $serviceArea = $isDiantar
            ? (trim((string) ($data['service_area'] ?? '')) ?: ($selectedCustomer?->service_area ?: null))
            : null;
        $address = $isDiantar
            ? (trim((string) ($data['address'] ?? '')) ?: ($selectedCustomer?->address ?: 'Diantar ke alamat pelanggan'))
            : 'Ambil sendiri di depot';

        $qtyGalon = (int) $data['qty_galon'];
        $isFree = $request->boolean('is_free') || (int) $data['unit_price'] === 0;
        $unitPrice = $isFree ? 0 : (int) $data['unit_price'];
        $matchedItem = $isFree
            ? null
            : $this->resolveInventoryItem(
                ! empty($data['inventory_item_code']) ? (string) $data['inventory_item_code'] : null,
                $unitPrice
            );
        if (! $isFree && ! empty($data['inventory_item_code']) && $matchedItem) {
            $unitPrice = (int) $matchedItem->selling_price;
        }
        $isGalonPackage = ! $isFree && ($matchedItem ? Str::startsWith((string) $matchedItem->code, 'TY-2') : ($unitPrice >= 35000));
        $subtotal = $qtyGalon * $unitPrice;

        $isStaffUser = Auth::user() && method_exists(Auth::user(), 'isStaff') && Auth::user()->isStaff();

        $orderStatusInput = (string) ($data['order_status'] ?? '');
        $isDirectCompleted = ! $isStaffUser && (
            $orderStatusInput === 'selesai' ||
            $request->boolean('direct_completed') ||
            (! $isDiantar && $orderStatusInput !== 'proses')
        );

        $paymentMethod = (string) $data['payment_method'];
        if ($isFree && $paymentMethod === 'piutang') {
            $paymentMethod = 'tunai';
        }
        $paymentStatus = ($isFree || $paymentMethod !== 'piutang') ? 'lunas' : 'belum_dibayar';
        if ($isStaffUser) {
            $status = 'menunggu_konfirmasi';
        } elseif ($isDirectCompleted) {
            $status = 'selesai';
        } else {
            $status = $isDiantar ? ($courierName !== null ? 'diproses' : 'dikonfirmasi') : 'selesai';
        }
        $orderSource = $isStaffUser ? 'staff' : ($isDiantar ? 'whatsapp' : 'langsung');
        if ($isStaffUser && empty($courierName)) {
            $courierName = Auth::user()->name;
        }

        $orderTimestamp = ! empty($data['order_date'])
            ? Carbon::parse((string) $data['order_date'])->setTime(now()->hour, now()->minute, now()->second)
            : now();

        return $this->persistManualOrder([
            'customer_code' => trim((string) ($data['customer_code'] ?? '')),
            'customer_gender' => $data['customer_gender'] ?? null,
            'customer_name' => $customerName,
            'customer_phone' => $customerPhone,
            'service_area' => $serviceArea,
            'address' => $address,
            'landmark' => $isDiantar ? ($selectedCustomer?->landmark ?? null) : null,
            'maps_link' => $isDiantar ? ($selectedCustomer?->maps_link ?? null) : null,
            'notes' => $data['notes'] ?? null,
            'product_type' => $isGalonPackage ? 'galon_baru' : 'isi_ulang',
            'qty_isi_ulang' => $isGalonPackage ? 0 : $qtyGalon,
            'qty_galon_baru' => $isGalonPackage ? $qtyGalon : 0,
            'quantity' => $qtyGalon,
            'unit_price' => $unitPrice,
            'price_isi_ulang' => $isGalonPackage ? 0 : $unitPrice,
            'subtotal_isi_ulang' => $isGalonPackage ? 0 : $subtotal,
            'item_isi_ulang_code' => $isGalonPackage ? 'isi_ulang' : (string) ($matchedItem?->code ?? 'isi_ulang'),
            'item_isi_ulang_name' => $isGalonPackage ? 'Isi Ulang Air Galon' : (string) ($matchedItem?->name ?? 'Isi Ulang Air Galon'),
            'price_galon_baru' => $isGalonPackage ? $unitPrice : 0,
            'subtotal_galon_baru' => $isGalonPackage ? $subtotal : 0,
            'item_galon_baru_code' => $isGalonPackage ? (string) ($matchedItem?->code ?? 'galon_baru') : 'galon_baru',
            'item_galon_baru_name' => $isGalonPackage ? (string) ($matchedItem?->name ?? 'Beli Kemasan Galon') : 'Beli Kemasan Galon',
            'shipping_cost' => 0,
            'total' => $subtotal,
            'delivery_method' => $data['delivery_method'],
            'delivery_date' => $orderTimestamp->toDateString(),
            'courier_name' => $courierName,
            'payment_method' => $paymentMethod,
            'payment_status' => $paymentStatus,
            'paid_amount' => $paymentStatus === 'lunas' ? $subtotal : 0,
            'status' => $status,
            'force_completed' => $isDirectCompleted,
            'order_source' => $orderSource,
            'order_timestamp' => $orderTimestamp,
            'selected_customer' => $selectedCustomer,
            'redirect_to_index' => true,
        ]);
    }

    protected function generateWalkinPhoneKey(): string
    {
        return 'WALKIN-'.now()->format('ymdHis').'-'.Str::upper(Str::random(4));
    }

    /**
     * Memuat daftar barang beserta harga dan kode produk resmi.
     *
     * @return Collection<int, object>
     */
    protected function loadInventoryItems()
    {
        if (Schema::hasTable('inventory_items')) {
            $items = InventoryItem::query()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();
            if ($items->isNotEmpty()) {
                return $items;
            }
        }

        return collect(InventoryItem::defaultItems())->map(fn (array $row): object => (object) $row);
    }

    /**
     * Mencocokkan barang dari kode (TY-101..TY-203) atau harga satuan dan jenis produk.
     */
    protected function resolveInventoryItem(?string $code, ?int $unitPrice = null, ?string $productCategory = null): ?object
    {
        $items = $this->loadInventoryItems();

        if ($code !== null && trim($code) !== '') {
            $normalizedCode = Str::upper(trim($code));
            $matched = $items->first(fn ($item): bool => Str::upper((string) $item->code) === $normalizedCode);
            if ($matched) {
                return $matched;
            }
        }

        if ($unitPrice !== null && $unitPrice > 0) {
            $candidates = $items->filter(fn ($item): bool => (int) $item->selling_price === $unitPrice);
            if ($productCategory === 'isi_ulang') {
                $candidates = $candidates->filter(fn ($item): bool => Str::startsWith((string) $item->code, 'TY-1'));
            } elseif ($productCategory === 'galon_baru') {
                $candidates = $candidates->filter(fn ($item): bool => Str::startsWith((string) $item->code, 'TY-2'));
            }
            if ($candidates->isNotEmpty()) {
                return $candidates->first();
            }
        }

        return null;
    }

    /**
     * Menyimpan record Customer (termasuk nomor ID pelanggan unik), Order, OrderItem, stok, dan nota.
     *
     * @param  array<string, mixed>  $payload
     */
    protected function persistManualOrder(array $payload)
    {
        $isDiantar = $payload['delivery_method'] === 'diantar';
        $total = (int) $payload['total'];
        $paymentStatus = (string) $payload['payment_status'];
        $orderTimestamp = $payload['order_timestamp'] instanceof Carbon ? $payload['order_timestamp'] : null;

        /** @var Customer|null $customer */
        $customer = $payload['selected_customer'] ?? null;
        if (Schema::hasTable('customers')) {
            if (! $customer) {
                $customer = Customer::firstOrNew(['phone' => (string) $payload['customer_phone']]);
                if (! empty($payload['customer_name'])) {
                    $customer->name = (string) $payload['customer_name'];
                }
            }
            if (! empty($payload['customer_code']) && empty($customer->customer_code) && Schema::hasColumn('customers', 'customer_code')) {
                $candidateCode = Str::upper(trim((string) $payload['customer_code']));
                if (! Customer::where('customer_code', $candidateCode)->exists()) {
                    $customer->customer_code = $candidateCode;
                }
            }
            if (! empty($payload['customer_gender']) && Schema::hasColumn('customers', 'gender')) {
                $customer->gender = (string) $payload['customer_gender'];
            }
            if ($isDiantar && ! empty($payload['service_area'])) {
                $customer->service_area = (string) $payload['service_area'];
            }
            if ($isDiantar && ! empty($payload['address']) && $payload['address'] !== 'Diantar ke alamat pelanggan') {
                $customer->address = (string) $payload['address'];
            }
            if ($isDiantar && ! empty($payload['landmark'])) {
                $customer->landmark = (string) $payload['landmark'];
            }
            if ($isDiantar && ! empty($payload['maps_link'])) {
                $customer->maps_link = (string) $payload['maps_link'];
            }
            $customer->total_orders = (int) $customer->total_orders + 1;
            $customer->total_spent = (int) $customer->total_spent + $total;
            $customer->save();
        }

        $orderNumber = 'TY-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
        $adminName = Auth::user()?->name ?? 'Admin';
        $isStaff = Auth::user() && method_exists(Auth::user(), 'isStaff') && Auth::user()->isStaff();
        $targetStatus = ($isStaff && ! ($payload['force_completed'] ?? false)) ? 'menunggu_konfirmasi' : $payload['status'];
        $orderSource = $isStaff ? 'staff' : (string) $payload['order_source'];
        $courierName = $payload['courier_name'] ?? null;
        if ($isStaff && empty($courierName)) {
            $courierName = Auth::user()->name;
        }

        $createAttrs = [
            'order_number' => $orderNumber,
            'customer_id' => $customer?->id,
            'customer_name' => $payload['customer_name'],
            'customer_phone' => $payload['customer_phone'],
            'service_area' => $payload['service_area'],
            'address' => $payload['address'],
            'landmark' => $payload['landmark'],
            'maps_link' => $payload['maps_link'],
            'notes' => $payload['notes'],
            'product_type' => $payload['product_type'],
            'qty_isi_ulang' => $payload['qty_isi_ulang'],
            'qty_galon_baru' => $payload['qty_galon_baru'],
            'quantity' => $payload['quantity'],
            'unit_price' => $payload['unit_price'],
            'shipping_cost' => $payload['shipping_cost'],
            'total' => $total,
            'delivery_method' => $payload['delivery_method'],
            'delivery_date' => $payload['delivery_date'],
            'payment_method' => $payload['payment_method'],
            'status' => $targetStatus,
            'payment_status' => $paymentStatus,
        ];

        $paidAmount = match ($paymentStatus) {
            'lunas' => $total,
            'sebagian' => min($total, max(0, (int) $payload['paid_amount'])),
            default => 0,
        };

        if (Schema::hasColumn('orders', 'courier_name')) {
            $createAttrs['courier_name'] = $courierName;
        }
        if (Schema::hasColumn('orders', 'is_manual')) {
            $createAttrs['is_manual'] = $orderSource !== 'website';
        }
        if (Schema::hasColumn('orders', 'order_source')) {
            $createAttrs['order_source'] = $orderSource;
        }
        if (Schema::hasColumn('orders', 'paid_amount')) {
            $createAttrs['paid_amount'] = $paidAmount;
        }
        if (Schema::hasColumn('orders', 'paid_at') && $paymentStatus === 'lunas') {
            $createAttrs['paid_at'] = $orderTimestamp ?? now();
        }

        $nowTime = $orderTimestamp ?? now();
        if ($payload['status'] === 'diproses') {
            $createAttrs['processed_at'] = $nowTime;
        } elseif ($payload['status'] === 'dikirim') {
            $createAttrs['processed_at'] = $nowTime;
            $createAttrs['shipped_at'] = $nowTime;
        } elseif ($payload['status'] === 'selesai') {
            $createAttrs['processed_at'] = $nowTime;
            $createAttrs['shipped_at'] = $nowTime;
            $createAttrs['completed_at'] = $nowTime;
            if (Schema::hasColumn('orders', 'delivered_at')) {
                $createAttrs['delivered_at'] = $nowTime;
            }
        }

        try {
            $existingCols = Schema::getColumnListing('orders');
            if (! empty($existingCols)) {
                $createAttrs = array_intersect_key($createAttrs, array_flip($existingCols));
            }
        } catch (\Throwable) {
        }

        $order = Order::create($createAttrs);

        if ($orderTimestamp !== null) {
            $order->created_at = $orderTimestamp;
            $order->updated_at = $orderTimestamp;
            $order->save();
        }

        $qtyIsiUlang = (int) $payload['qty_isi_ulang'];
        $qtyGalonBaru = (int) $payload['qty_galon_baru'];

        try {
            if (Schema::hasTable('order_items')) {
                if ($qtyIsiUlang > 0) {
                    OrderItem::create([
                        'order_id' => $order->id,
                        'product_code' => (string) ($payload['item_isi_ulang_code'] ?? 'isi_ulang'),
                        'product_name' => (string) ($payload['item_isi_ulang_name'] ?? 'Isi Ulang Air Galon'),
                        'quantity' => $qtyIsiUlang,
                        'unit_price' => (int) $payload['price_isi_ulang'],
                        'subtotal' => (int) $payload['subtotal_isi_ulang'],
                    ]);
                }
                if ($qtyGalonBaru > 0) {
                    OrderItem::create([
                        'order_id' => $order->id,
                        'product_code' => (string) ($payload['item_galon_baru_code'] ?? 'galon_baru'),
                        'product_name' => (string) ($payload['item_galon_baru_name'] ?? 'Beli Kemasan Galon'),
                        'quantity' => $qtyGalonBaru,
                        'unit_price' => (int) $payload['price_galon_baru'],
                        'subtotal' => (int) $payload['subtotal_galon_baru'],
                    ]);
                }
            }

            if (Schema::hasTable('order_status_histories')) {
                OrderStatusHistory::create([
                    'order_id' => $order->id,
                    'status' => $order->status,
                    'note' => 'Pesanan ('.$order->orderSourceLabel().') diinput oleh '.$adminName,
                    'changed_by' => $adminName,
                ]);
            }

            if ($qtyGalonBaru > 0 && Schema::hasTable('gallon_loans')) {
                GallonLoan::create([
                    'order_id' => $order->id,
                    'customer_name' => $order->customer_name,
                    'customer_phone' => $order->customer_phone,
                    'quantity_loaned' => $qtyGalonBaru,
                    'quantity_returned' => 0,
                    'loan_date' => $order->delivery_date ?? now()->toDateString(),
                    'status' => 'dipinjam',
                    'notes' => 'Input manual pesanan '.$order->order_number.' ('.$order->orderSourceLabel().')',
                ]);
            }

            if ($order->status === 'selesai') {
                $this->applyStockTransition('menunggu_konfirmasi', 'selesai', $order);
            }

            if ($order->status === 'selesai' || $order->payment_status === 'lunas') {
                $order->generateInvoiceNumber($adminName);
            }
        } catch (\Throwable) {
        }

        $customerCodeLabel = $customer?->customer_code ? " (ID Pelanggan: {$customer->customer_code})" : '';

        ActivityLog::record(
            'pesanan',
            'Input Pesanan ('.$order->orderSourceLabel().')',
            "Menginput pesanan {$order->order_number} [{$order->orderSourceLabel()}] a.n. {$order->customer_name}{$customerCodeLabel} ({$order->quantity} galon - Rp ".number_format($order->total, 0, ',', '.').')',
            $order->order_number
        );

        $successMsg = $isStaff && ! ($payload['force_completed'] ?? false)
            ? "Pesanan {$order->order_number} berhasil dicatat dan sedang menunggu ACC dari Admin."
            : ($order->status === 'selesai'
                ? "Pesanan {$order->order_number} untuk {$order->customer_name}{$customerCodeLabel} berhasil dicatat dengan status Langsung Selesai."
                : (! empty($payload['redirect_to_index'])
                    ? "Pesanan {$order->order_number} untuk {$order->customer_name}{$customerCodeLabel} berhasil disimpan dan masuk antrean pengantaran."
                    : "Pesanan manual {$order->order_number}{$customerCodeLabel} berhasil disimpan."));

        if (! empty($payload['redirect_to_index'])) {
            return redirect()->route('admin.orders.index')
                ->with('success', $successMsg);
        }

        return redirect()->route('admin.orders.show', $order)
            ->with('success', $successMsg);
    }

    public function show(Order $order)
    {
        $histories = collect();
        try {
            if (Schema::hasTable('order_status_histories')) {
                $histories = $order->statusHistories()->get();
            }
        } catch (\Throwable) {
        }

        // Ambil harga historis per item dari order_items bila tersedia, agar perubahan harga produk baru tidak mengubah tampilan harga pesanan lama
        $priceIsiUlang = $order->historicalPriceIsiUlang();
        $priceGalonBaru = $order->historicalPriceGalonBaru();

        try {
            if (Schema::hasTable('order_items')) {
                $items = $order->items()->get();
                $itemIsi = $items->firstWhere('product_code', 'isi_ulang');
                $itemBaru = $items->firstWhere('product_code', 'galon_baru');
                if ($itemIsi) {
                    $priceIsiUlang = (int) $itemIsi->unit_price;
                }
                if ($itemBaru) {
                    $priceGalonBaru = (int) $itemBaru->unit_price;
                }
            }
        } catch (\Throwable) {
        }

        return view('admin.orders.show', [
            'order' => $order,
            'histories' => $histories,
            'serviceAreas' => Order::serviceAreas(),
            'priceIsiUlang' => $priceIsiUlang,
            'priceGalonBaru' => $priceGalonBaru,
            'courierOptions' => $this->buildCourierOptions(),
        ]);
    }

    /**
     * Ubah status pesanan dengan validasi transisi yang ketat.
     */
    public function quickStatus(Request $request, Order $order)
    {
        if (Auth::user() && method_exists(Auth::user(), 'canEditOrder') && ! Auth::user()->canEditOrder()) {
            return back()->with('error', 'Akses ditolak: Staf Pengantar tidak memiliki izin untuk mengubah status pesanan.');
        }

        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Order::STATUSES))],
            'cancel_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $oldStatus = $order->status;
        $newStatus = $data['status'];

        if ($oldStatus === $newStatus) {
            return back()->with('success', 'Status pesanan sudah berada pada posisi '.$order->statusLabel().'.');
        }

        // 1. Tolak jika pesanan sudah Selesai atau Dibatalkan
        if (in_array($oldStatus, ['selesai', 'dibatalkan'], true)) {
            return back()->with('error', "Perubahan ditolak: Pesanan dengan status [{$order->statusLabel()}] sudah bersifat final dan tidak dapat diubah kembali.");
        }

        // 2. Tolak status Dalam Pengiriman untuk pesanan Ambil Sendiri
        if ($order->delivery_method === 'ambil_sendiri' && $newStatus === 'dikirim') {
            return back()->with('error', 'Perubahan ditolak: Pesanan dengan metode Ambil Sendiri tidak menggunakan status Dalam Pengiriman kurir.');
        }

        // 3. Validasi alur transisi status
        if (! $order->canTransitionTo($newStatus)) {
            return back()->with('error', "Perubahan status dari [{$order->statusLabel()}] ke [".(Order::STATUSES[$newStatus] ?? $newStatus).'] tidak diizinkan.');
        }

        $updateData = ['status' => $newStatus];
        if ($newStatus === 'dibatalkan' && Schema::hasColumn('orders', 'cancel_reason')) {
            $updateData['cancel_reason'] = $data['cancel_reason'] ?: 'Dibatalkan oleh Admin';
        }
        if ($newStatus === 'diproses' && Schema::hasColumn('orders', 'processed_at')) {
            $updateData['processed_at'] = now();
        } elseif ($newStatus === 'dikirim' && Schema::hasColumn('orders', 'shipped_at')) {
            $updateData['shipped_at'] = now();
            if (! $order->processed_at && Schema::hasColumn('orders', 'processed_at')) {
                $updateData['processed_at'] = now();
            }
        } elseif ($newStatus === 'selesai' && Schema::hasColumn('orders', 'completed_at')) {
            $updateData['completed_at'] = now();
            if (! $order->processed_at && Schema::hasColumn('orders', 'processed_at')) {
                $updateData['processed_at'] = now();
            }
            if ($order->delivery_method === 'diantar' && ! $order->shipped_at && Schema::hasColumn('orders', 'shipped_at')) {
                $updateData['shipped_at'] = now();
            }
        }

        $order->update($updateData);

        $adminName = Auth::user()?->name ?? 'Admin';

        // Jika pesanan selesai, terbitkan nomor nota otomatis sesuai spesifikasi Bagian 6
        if ($newStatus === 'selesai') {
            $order->generateInvoiceNumber($adminName);
        }

        $this->applyStockTransition($oldStatus, $newStatus, $order);
        try {
            if (Schema::hasTable('order_status_histories')) {
                OrderStatusHistory::create([
                    'order_id' => $order->id,
                    'status' => $newStatus,
                    'note' => $newStatus === 'dibatalkan'
                        ? ('Dibatalkan: '.($data['cancel_reason'] ?: 'Dibatalkan oleh Admin'))
                        : ('Status diubah dari '.(Order::STATUSES[$oldStatus] ?? $oldStatus).' menjadi '.$order->statusLabel()),
                    'changed_by' => $adminName,
                ]);
            }
        } catch (\Throwable) {
        }

        ActivityLog::record(
            'pesanan',
            'Ubah Status Pesanan',
            "Status pesanan {$order->order_number} diubah dari [{$oldStatus}] menjadi [{$newStatus}]",
            $order->order_number
        );

        return back()->with('success', "Status pesanan {$order->order_number} berhasil diperbarui menjadi: ".$order->statusLabel().'.');
    }

    /**
     * Setujui (ACC) pesanan baru yang masuk dari website, WA, atau ditambahkan staf.
     */
    public function acceptIncomingOrder(Request $request, Order $order)
    {
        if (Auth::user() && method_exists(Auth::user(), 'canEditOrder') && ! Auth::user()->canEditOrder()) {
            return back()->with('error', 'Akses ditolak: Anda tidak memiliki izin untuk memproses pesanan masuk.');
        }

        if ($order->status !== 'menunggu_konfirmasi') {
            return back()->with('info', "Pesanan {$order->order_number} sudah diproses sebelumnya.");
        }

        $adminName = Auth::user()?->name ?? 'Admin';
        $newStatus = 'diproses';
        $courierRaw = trim((string) $request->input('courier_name', ''));
        $assignedCourier = ($order->delivery_method === 'diantar' && $courierRaw !== '' && $courierRaw !== 'Belum ditentukan')
            ? $courierRaw
            : ($order->courier_name && $order->courier_name !== 'Belum ditentukan' ? $order->courier_name : null);

        $updateData = [
            'status' => $newStatus,
            'processed_at' => now(),
        ];
        if ($assignedCourier !== null && Schema::hasColumn('orders', 'courier_name')) {
            $updateData['courier_name'] = $assignedCourier;
        }

        $order->update($updateData);

        $this->applyStockTransition('menunggu_konfirmasi', $newStatus, $order);
        $this->ensureCustomerAndLoanOnApproval($order);
        $this->recalculateCustomerOrderTotals($order);

        $courierSuffix = $assignedCourier ? " (Pengantar: {$assignedCourier})" : '';

        try {
            if (Schema::hasTable('order_status_histories')) {
                OrderStatusHistory::create([
                    'order_id' => $order->id,
                    'status' => $newStatus,
                    'note' => 'Pesanan diterima & disetujui (ACC) oleh '.$adminName.$courierSuffix,
                    'changed_by' => $adminName,
                ]);
            }
        } catch (\Throwable) {
        }

        ActivityLog::record(
            'pesanan',
            'ACC Pesanan',
            "Pesanan {$order->order_number} a.n. {$order->customer_name} diterima & disetujui (ACC) oleh {$adminName}{$courierSuffix}",
            $order->order_number
        );

        return back()->with('success', "Pesanan {$order->order_number} a.n. {$order->customer_name} berhasil diterima & disetujui (ACC){$courierSuffix}!");
    }

    /**
     * Tolak pesanan baru yang masuk.
     */
    public function rejectIncomingOrder(Request $request, Order $order)
    {
        if (Auth::user() && method_exists(Auth::user(), 'canEditOrder') && ! Auth::user()->canEditOrder()) {
            return back()->with('error', 'Akses ditolak: Anda tidak memiliki izin untuk menolak pesanan masuk.');
        }

        $reason = trim((string) $request->input('cancel_reason', 'Ditolak oleh Admin / Kuota Penuh'));
        $adminName = Auth::user()?->name ?? 'Admin';

        $order->update([
            'status' => 'dibatalkan',
            'cancel_reason' => $reason,
        ]);

        if (Schema::hasTable('gallon_loans')) {
            GallonLoan::where('order_id', $order->id)->delete();
        }

        $this->recalculateCustomerOrderTotals($order);

        try {
            if (Schema::hasTable('order_status_histories')) {
                OrderStatusHistory::create([
                    'order_id' => $order->id,
                    'status' => 'dibatalkan',
                    'note' => 'Pesanan ditolak oleh '.$adminName.': '.$reason,
                    'changed_by' => $adminName,
                ]);
            }
        } catch (\Throwable) {
        }

        ActivityLog::record(
            'pesanan',
            'Tolak Pesanan',
            "Pesanan {$order->order_number} a.n. {$order->customer_name} ditolak oleh {$adminName} (Alasan: {$reason})",
            $order->order_number
        );

        return back()->with('success', "Pesanan {$order->order_number} a.n. {$order->customer_name} telah ditolak.");
    }

    /**
     * Pastikan data pelanggan & pinjaman galon baru dibuat/ditautkan setelah pesanan masuk resmi diterima (ACC) Admin.
     */
    protected function ensureCustomerAndLoanOnApproval(Order $order): void
    {
        $customer = null;
        if (Schema::hasTable('customers')) {
            if (! empty($order->customer_id)) {
                $customer = Customer::find($order->customer_id);
            }

            if (! $customer && ! empty($order->customer_phone)) {
                $customer = Customer::firstOrNew(['phone' => $order->customer_phone]);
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
                $customer->save();

                if (Schema::hasColumn('orders', 'customer_id')) {
                    $order->update(['customer_id' => $customer->id]);
                }
            }
        }

        if ($order->qty_galon_baru > 0 && Schema::hasTable('gallon_loans')) {
            $alreadyExists = GallonLoan::where('order_id', $order->id)->exists();
            if (! $alreadyExists) {
                GallonLoan::create([
                    'customer_id' => $customer?->id ?? $order->customer_id,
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
        }
    }

    /**
     * Hitung ulang total pesanan & total belanja pelanggan hanya dari pesanan yang sudah diterima (bukan menunggu ACC / dibatalkan).
     */
    protected function recalculateCustomerOrderTotals(Order $order): void
    {
        if (! Schema::hasTable('customers') || empty($order->customer_id)) {
            return;
        }

        $customer = Customer::find($order->customer_id);
        if (! $customer) {
            return;
        }

        $stats = Order::query()
            ->where('customer_id', $customer->id)
            ->whereNotIn('status', ['menunggu_konfirmasi', 'dibatalkan'])
            ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(total), 0) as spent')
            ->first();

        $customer->update([
            'total_orders' => (int) ($stats->cnt ?? 0),
            'total_spent' => (int) ($stats->spent ?? 0),
        ]);
    }

    public function bulkAction(Request $request)
    {
        if ($request->input('bulk_action') === 'clear_cancelled') {
            return $this->clearCancelled($request);
        }

        if (Auth::user() && method_exists(Auth::user(), 'canEditOrder') && ! Auth::user()->canEditOrder()) {
            return back()->with('error', 'Akses ditolak: Anda tidak memiliki izin untuk mengubah data pesanan secara massal.');
        }

        $data = $request->validate([
            'order_ids' => ['required', 'array', 'min:1'],
            'order_ids.*' => ['integer'],
            'bulk_action' => ['required', 'string'],
        ], [
            'order_ids.required' => 'Pilih minimal satu pesanan terlebih dahulu.',
        ]);

        $orders = Order::whereIn('id', $data['order_ids'])->get();
        $action = $data['bulk_action'];
        $adminName = Auth::user()?->name ?? 'Admin';
        $count = 0;

        foreach ($orders as $order) {
            if ($action === 'mark_paid') {
                $upd = ['payment_status' => 'lunas'];
                if (Schema::hasColumn('orders', 'paid_at')) {
                    $upd['paid_at'] = now();
                }
                $order->update($upd);
                $order->generateInvoiceNumber($adminName);
                $count++;
            } elseif (array_key_exists($action, Order::STATUSES) && $order->canTransitionTo($action)) {
                $oldStatus = $order->status;
                $updData = ['status' => $action];
                if ($action === 'diproses' && Schema::hasColumn('orders', 'processed_at')) {
                    $updData['processed_at'] = now();
                } elseif ($action === 'dikirim' && Schema::hasColumn('orders', 'shipped_at')) {
                    $updData['shipped_at'] = now();
                    if (! $order->processed_at && Schema::hasColumn('orders', 'processed_at')) {
                        $updData['processed_at'] = now();
                    }
                } elseif ($action === 'selesai' && Schema::hasColumn('orders', 'completed_at')) {
                    $updData['completed_at'] = now();
                    if (! $order->processed_at && Schema::hasColumn('orders', 'processed_at')) {
                        $updData['processed_at'] = now();
                    }
                    if ($order->delivery_method === 'diantar' && ! $order->shipped_at && Schema::hasColumn('orders', 'shipped_at')) {
                        $updData['shipped_at'] = now();
                    }
                }
                $order->update($updData);
                if ($action === 'selesai') {
                    $order->generateInvoiceNumber($adminName);
                }
                $this->applyStockTransition($oldStatus, $action, $order);

                try {
                    if (Schema::hasTable('order_status_histories')) {
                        OrderStatusHistory::create([
                            'order_id' => $order->id,
                            'status' => $action,
                            'note' => 'Diubah secara massal oleh '.$adminName,
                            'changed_by' => $adminName,
                        ]);
                    }
                } catch (\Throwable) {
                }
                $count++;
            }
        }

        ActivityLog::record('pesanan', 'Ubah Massal Pesanan', "Memperbarui {$count} pesanan dengan aksi: {$action}");

        return back()->with('success', "{$count} pesanan yang memenuhi syarat berhasil diperbarui.");
    }

    public function updatePayment(Request $request, Order $order)
    {
        if (Auth::user() && method_exists(Auth::user(), 'canEditOrder') && ! Auth::user()->canEditOrder()) {
            return back()->with('error', 'Akses ditolak: Staf Pengantar tidak memiliki izin untuk mengubah pembayaran pesanan.');
        }

        $data = $request->validate([
            'payment_status' => ['required', Rule::in(['belum_dibayar', 'sebagian', 'lunas', 'dibatalkan'])],
            'payment_method' => ['required', Rule::in(['cod', 'tunai', 'transfer', 'qris', 'piutang'])],
            'paid_amount' => ['nullable', 'integer', 'min:0'],
            'payment_notes' => ['nullable', 'string', 'max:255'],
        ]);

        $paidAmount = match ($data['payment_status']) {
            'lunas' => (int) $order->total,
            'sebagian' => min((int) $order->total, max(0, (int) ($data['paid_amount'] ?? $order->paid_amount ?? 0))),
            default => 0,
        };

        $upd = [
            'payment_status' => $data['payment_status'],
            'payment_method' => $data['payment_method'],
        ];

        if (Schema::hasColumn('orders', 'paid_amount')) {
            $upd['paid_amount'] = $paidAmount;
        }
        if (Schema::hasColumn('orders', 'paid_at')) {
            $upd['paid_at'] = $data['payment_status'] === 'lunas' ? ($order->paid_at ?? now()) : null;
        }
        if (Schema::hasColumn('orders', 'payment_notes')) {
            $upd['payment_notes'] = $data['payment_notes'] ?? null;
        }

        $autoConfirmed = false;
        if ($data['payment_status'] === 'lunas' && $order->status === 'menunggu_konfirmasi') {
            $upd['status'] = 'dikonfirmasi';
            if (Schema::hasColumn('orders', 'confirmed_at')) {
                $upd['confirmed_at'] = now();
            }
            $autoConfirmed = true;
        }

        $order->update($upd);

        $adminName = Auth::user()?->name ?? 'Admin';

        // Jika status pembayaran lunas, otomatis terbitkan nomor nota jika belum ada
        if ($data['payment_status'] === 'lunas') {
            $order->generateInvoiceNumber($adminName);
        }

        try {
            if (Schema::hasTable('order_status_histories')) {
                $historyNote = "Pembayaran diperbarui menjadi {$order->paymentStatusLabel()} ({$order->paymentMethodLabel()})".($data['payment_status'] === 'sebagian' ? ' — Dibayar Rp '.number_format($paidAmount, 0, ',', '.') : '');
                if ($autoConfirmed) {
                    $historyNote .= ' — Pesanan otomatis dikonfirmasi setelah pembayaran lunas.';
                }

                OrderStatusHistory::create([
                    'order_id' => $order->id,
                    'status' => $order->status,
                    'note' => $historyNote,
                    'changed_by' => $adminName,
                ]);
            }
        } catch (\Throwable) {
        }

        ActivityLog::record(
            'pesanan',
            'Konfirmasi Pembayaran',
            "Status pembayaran {$order->order_number} diubah menjadi {$order->paymentStatusLabel()} ({$order->paymentMethodLabel()})",
            $order->order_number
        );

        return back()->with('success', "Status pembayaran pesanan {$order->order_number} berhasil disimpan.");
    }

    public function update(Request $request, Order $order)
    {
        if (Auth::user() && method_exists(Auth::user(), 'canEditOrder') && ! Auth::user()->canEditOrder()) {
            return back()->with('error', 'Akses ditolak: Staf Pengantar tidak memiliki izin untuk mengubah rincian pesanan.');
        }

        if (DailyCashClosure::isDateClosedAndLocked($order->created_at) && ! (auth()->user()?->isAdmin())) {
            return back()->with('error', 'Kas harian untuk tanggal '.$order->created_at->format('d/m/Y').' telah ditutup dan dikunci. Perubahan data transaksi hanya dapat dilakukan oleh Admin.');
        }

        if ($request->filled('customer_code')) {
            $request->merge([
                'customer_code' => Str::upper(trim((string) $request->input('customer_code'))),
            ]);
        }

        $codeUniqueRule = Schema::hasColumn('customers', 'customer_code')
            ? Rule::unique('customers', 'customer_code')->ignore($order->customer_id)
            : 'nullable';

        $data = $request->validate([
            'order_source' => ['nullable', Rule::in(['website', 'whatsapp', 'langsung'])],
            'customer_code' => ['nullable', 'string', 'max:20', $codeUniqueRule],
            'customer_gender' => ['nullable', Rule::in(['laki_laki', 'perempuan'])],
            'customer_name' => ['required', 'string', 'max:100'],
            'customer_phone' => ['required', 'string', 'max:25'],
            'qty_isi_ulang' => ['required', 'integer', 'min:0', 'max:1000'],
            'qty_galon_baru' => ['required', 'integer', 'min:0', 'max:1000'],
            'unit_price' => ['nullable', 'integer', 'min:0', 'max:500000'],
            'shipping_cost' => ['nullable', 'integer', 'min:0', 'max:500000'],
            'delivery_method' => ['required', Rule::in(['diantar', 'ambil_sendiri'])],
            'service_area' => ['nullable', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:1000'],
            'landmark' => ['nullable', 'string', 'max:255'],
            'maps_link' => ['nullable', 'string', 'max:500'],
            'delivery_date' => ['nullable', 'date'],
            'courier_name' => ['nullable', 'string', 'max:100'],
            'payment_method' => ['nullable', Rule::in(['cod', 'tunai', 'transfer', 'qris', 'piutang'])],
            'payment_status' => ['nullable', Rule::in(['belum_dibayar', 'sebagian', 'lunas', 'dibatalkan'])],
            'paid_amount' => ['nullable', 'integer', 'min:0'],
            'status' => ['nullable', Rule::in(array_keys(Order::STATUSES))],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $oldQty = (int) $order->quantity;
        $oldTotal = (int) $order->total;
        $oldStatus = $order->status;

        $qtyIsiUlang = (int) $data['qty_isi_ulang'];
        $qtyGalonBaru = (int) $data['qty_galon_baru'];
        $totalQty = $qtyIsiUlang + $qtyGalonBaru;

        if ($totalQty < 1) {
            return back()->withErrors(['qty_isi_ulang' => 'Total galon minimal 1.']);
        }

        $priceIsi = (isset($data['unit_price']) && $data['unit_price'] !== null && $data['unit_price'] > 0)
            ? (int) $data['unit_price']
            : $order->historicalPriceIsiUlang();
        $priceBaru = $order->historicalPriceGalonBaru();
        $subtotal = ($qtyIsiUlang * $priceIsi) + ($qtyGalonBaru * $priceBaru);

        if ($data['delivery_method'] === 'diantar') {
            $shipping = isset($data['shipping_cost']) && $data['shipping_cost'] !== null
                ? (int) $data['shipping_cost']
                : Order::calculateShippingCost('diantar', $totalQty, $data['service_area'] ?? $order->service_area);
        } else {
            $shipping = 0;
        }

        $total = $subtotal + $shipping;

        if ($qtyIsiUlang > 0 && $qtyGalonBaru > 0) {
            $productType = 'campuran';
            $unitPrice = (int) round($subtotal / $totalQty);
        } elseif ($qtyGalonBaru > 0) {
            $productType = 'galon_baru';
            $unitPrice = $priceBaru;
        } else {
            $productType = 'isi_ulang';
            $unitPrice = $priceIsi;
        }

        $upd = [
            'customer_name' => $data['customer_name'],
            'customer_phone' => Order::normalizePhone($data['customer_phone']),
            'qty_isi_ulang' => $qtyIsiUlang,
            'qty_galon_baru' => $qtyGalonBaru,
            'quantity' => $totalQty,
            'product_type' => $productType,
            'unit_price' => $unitPrice,
            'shipping_cost' => $shipping,
            'total' => $total,
            'delivery_method' => $data['delivery_method'],
            'service_area' => $data['delivery_method'] === 'diantar' ? ($data['service_area'] ?? $order->service_area) : null,
            'address' => $data['delivery_method'] === 'diantar' ? (($data['address'] ?? $order->address) ?: '-') : 'Ambil sendiri di depot',
            'delivery_date' => $data['delivery_date'] ?? $order->delivery_date,
            'notes' => $data['notes'] ?? $order->notes,
        ];

        if (Schema::hasColumn('orders', 'landmark')) {
            $upd['landmark'] = $data['landmark'] ?? $order->landmark;
        }
        if (Schema::hasColumn('orders', 'maps_link')) {
            $upd['maps_link'] = $data['maps_link'] ?? $order->maps_link;
        }

        if (! empty($data['order_source']) && Schema::hasColumn('orders', 'order_source')) {
            $upd['order_source'] = $data['order_source'];
            if (Schema::hasColumn('orders', 'is_manual')) {
                $upd['is_manual'] = $data['order_source'] !== 'website';
            }
        }
        if (! empty($data['payment_method'])) {
            $upd['payment_method'] = $data['payment_method'];
        }
        if (! empty($data['payment_status'])) {
            $effectivePayStatus = $data['payment_status'];
            if (($data['payment_method'] ?? $order->payment_method) === 'piutang' && $order->payment_method !== 'piutang' && $effectivePayStatus === 'lunas') {
                $effectivePayStatus = 'belum_dibayar';
            }
            $upd['payment_status'] = $effectivePayStatus;
            if (Schema::hasColumn('orders', 'paid_amount')) {
                $upd['paid_amount'] = match ($effectivePayStatus) {
                    'lunas' => $total,
                    'sebagian' => min($total, max(0, (int) ($data['paid_amount'] ?? $order->paid_amount ?? 0))),
                    default => 0,
                };
            }
            if (Schema::hasColumn('orders', 'paid_at')) {
                $upd['paid_at'] = $effectivePayStatus === 'lunas' ? ($order->paid_at ?? now()) : null;
            }
        }
        if (! empty($data['status'])) {
            $upd['status'] = $data['status'];
            if ($data['status'] === 'diproses' && ! $order->processed_at && Schema::hasColumn('orders', 'processed_at')) {
                $upd['processed_at'] = now();
            } elseif ($data['status'] === 'dikirim' && ! $order->shipped_at && Schema::hasColumn('orders', 'shipped_at')) {
                $upd['shipped_at'] = now();
                if (! $order->processed_at && Schema::hasColumn('orders', 'processed_at')) {
                    $upd['processed_at'] = now();
                }
            } elseif ($data['status'] === 'selesai' && ! $order->completed_at && Schema::hasColumn('orders', 'completed_at')) {
                $upd['completed_at'] = now();
                if (! $order->processed_at && Schema::hasColumn('orders', 'processed_at')) {
                    $upd['processed_at'] = now();
                }
                if ($order->delivery_method === 'diantar' && ! $order->shipped_at && Schema::hasColumn('orders', 'shipped_at')) {
                    $upd['shipped_at'] = now();
                }
            }
        }

        if (Schema::hasColumn('orders', 'courier_name') && array_key_exists('courier_name', $data)) {
            $rawCourier = trim((string) ($data['courier_name'] ?? ''));
            $upd['courier_name'] = ($rawCourier === '' || $rawCourier === 'Belum ditentukan') ? null : $rawCourier;
        }

        try {
            $existingCols = Schema::getColumnListing('orders');
            if (! empty($existingCols)) {
                $upd = array_intersect_key($upd, array_flip($existingCols));
            }
        } catch (\Throwable) {
        }

        $order->update($upd);

        if (Schema::hasTable('customers')) {
            $customer = $order->customer ?: Customer::firstOrNew(['phone' => $order->customer_phone]);
            if (! empty($data['customer_name'])) {
                $customer->name = trim((string) $data['customer_name']);
            }
            if (! empty($data['customer_code']) && Schema::hasColumn('customers', 'customer_code')) {
                $customer->customer_code = $data['customer_code'];
            }
            if (array_key_exists('customer_gender', $data) && Schema::hasColumn('customers', 'gender')) {
                $customer->gender = $data['customer_gender'] ?: null;
            }
            $customer->save();

            if (! $order->customer_id && Schema::hasColumn('orders', 'customer_id')) {
                $order->update(['customer_id' => $customer->id]);
            }
        }

        if (! empty($data['status']) && $oldStatus !== $data['status']) {
            $this->applyStockTransition($oldStatus, $data['status'], $order);
        }

        $adminName = Auth::user()?->name ?? 'Admin';
        try {
            if (Schema::hasTable('order_status_histories') && ($oldQty !== $totalQty || $oldTotal !== $total)) {
                OrderStatusHistory::create([
                    'order_id' => $order->id,
                    'status' => $order->status,
                    'note' => "Pembaruan pesanan oleh {$adminName}: {$oldQty} galon (Rp ".number_format($oldTotal, 0, ',', '.').") -> {$totalQty} galon (Rp ".number_format($total, 0, ',', '.').')',
                    'changed_by' => $adminName,
                ]);
            }
        } catch (\Throwable) {
        }

        ActivityLog::record(
            'pesanan',
            'Edit Data Pesanan',
            "Mengubah rincian pesanan {$order->order_number} dari {$oldQty} galon (Rp ".number_format($oldTotal, 0, ',', '.').") menjadi {$totalQty} galon (Rp ".number_format($total, 0, ',', '.').')',
            $order->order_number
        );

        return back()->with('success', "Data pesanan {$order->order_number} berhasil diperbarui.");
    }

    public function destroy(Request $request, Order $order)
    {
        if (Auth::user() && method_exists(Auth::user(), 'canDeleteOrder') && ! Auth::user()->canDeleteOrder()) {
            return back()->with('error', 'Akses ditolak: Hanya Admin/Owner yang memiliki izin untuk menghapus pesanan.');
        }

        if (DailyCashClosure::isDateClosedAndLocked($order->created_at) && ! (auth()->user()?->isAdmin())) {
            return back()->with('error', 'Kas harian untuk tanggal '.$order->created_at->format('d/m/Y').' telah ditutup dan dikunci. Perubahan data transaksi hanya dapat dilakukan oleh Admin.');
        }

        $orderNumber = $order->order_number;
        $customerName = $order->customer_name;

        $this->deleteOrderCascade($order);

        ActivityLog::record(
            'pesanan',
            'Hapus Pesanan',
            "Menghapus pesanan {$orderNumber} a.n. {$customerName}",
            $orderNumber
        );

        if ($request->boolean('redirect_to_index')) {
            return redirect()->route('admin.orders.index')
                ->with('success', "Pesanan {$orderNumber} berhasil dihapus.");
        }

        return back()->with('success', "Pesanan {$orderNumber} berhasil dihapus.");
    }

    /**
     * Menghapus permanen seluruh pesanan berstatus dibatalkan (reset tab Dibatalkan).
     */
    public function clearCancelled(Request $request)
    {
        if (Auth::user() && method_exists(Auth::user(), 'canDeleteOrder') && ! Auth::user()->canDeleteOrder()) {
            return back()->with('error', 'Akses ditolak: Hanya Admin/Owner yang memiliki izin untuk menghapus pesanan.');
        }

        $cancelledOrders = Order::where('status', 'dibatalkan')->get();
        if ($cancelledOrders->isEmpty()) {
            return redirect()->route('admin.orders.index', ['status' => 'dibatalkan'])
                ->with('info', 'Tidak ada pesanan dibatalkan yang perlu dihapus.');
        }

        $deletedCount = 0;
        foreach ($cancelledOrders as $order) {
            $this->deleteOrderCascade($order);
            $deletedCount++;
        }

        ActivityLog::record(
            'pesanan',
            'Reset Pesanan Dibatalkan',
            "Menghapus permanen {$deletedCount} pesanan berstatus dibatalkan"
        );

        return redirect()->route('admin.orders.index', ['status' => 'dibatalkan'])
            ->with('success', "{$deletedCount} pesanan dibatalkan berhasil dihapus permanen.");
    }

    /**
     * Menghapus pesanan beserta data relasi turunannya (item, riwayat, pinjaman galon).
     */
    protected function deleteOrderCascade(Order $order): void
    {
        try {
            if (Schema::hasTable('order_items')) {
                OrderItem::where('order_id', $order->id)->delete();
            }
            if (Schema::hasTable('order_status_histories')) {
                OrderStatusHistory::where('order_id', $order->id)->delete();
            }
            if (Schema::hasTable('gallon_loans')) {
                GallonLoan::where('order_id', $order->id)->delete();
            }
        } catch (\Throwable) {
        }

        $order->delete();
    }

    public function toggleFlag(Request $request, Order $order)
    {
        if (Auth::user() && method_exists(Auth::user(), 'canEditOrder') && ! Auth::user()->canEditOrder()) {
            return back()->with('error', 'Akses ditolak: Staf Pengantar tidak memiliki izin untuk menandai pesanan.');
        }

        if (! Schema::hasColumn('orders', 'is_flagged')) {
            return back();
        }

        $newFlag = ! $order->is_flagged;
        $note = $request->input('flag_note', 'Perlu verifikasi area / nomor WA');

        $order->update([
            'is_flagged' => $newFlag,
            'flag_note' => $newFlag ? $note : null,
        ]);

        return back()->with('success', $newFlag ? 'Pesanan ditandai untuk perhatian khusus.' : 'Tanda peringatan pada pesanan dihapus.');
    }

    public function printInvoice(Request $request, Order $order)
    {
        $petugas = Auth::user()?->name ?? 'Admin Operasional';
        $order->ensureInvoiceNumber($petugas);

        $format = (string) $request->query('format', 'thermal58'); // default thermal58 atau a5

        return view('admin.orders.print-invoice', [
            'order' => $order,
            'settings' => Setting::getAllMerged(),
            'format' => $format,
            'petugas' => $order->operatorName(),
            'whatsappUrl' => $order->whatsappNotaUrl($petugas),
            'notaMessage' => $order->whatsappNotaMessage($petugas),
        ]);
    }

    public function sendNotaWhatsapp(Order $order)
    {
        $petugas = Auth::user()?->name ?? 'Admin Operasional';
        $url = $order->whatsappNotaUrl($petugas);

        ActivityLog::record(
            'pesanan',
            'Kirim Nota WhatsApp',
            "Nota penjualan {$order->invoice_number} dikirim via WhatsApp ke {$order->customer_name} ({$order->customer_phone})",
            $order->order_number
        );

        return redirect()->away($url);
    }

    public function printManifest(Request $request)
    {
        $date = (string) $request->query('date', now()->toDateString());
        $courier = trim((string) $request->query('courier', ''));

        $query = Order::where('delivery_method', 'diantar')
            ->where(function ($q) use ($date) {
                $q->whereDate('delivery_date', $date)
                    ->orWhere(function ($q2) use ($date) {
                        $q2->whereNull('delivery_date')->whereDate('created_at', $date);
                    });
            })
            ->where('status', '!=', 'dibatalkan');

        if ($courier !== '' && Schema::hasColumn('orders', 'courier_name')) {
            $query->where('courier_name', 'like', "%{$courier}%");
        }

        $orders = $query->orderBy('service_area')->orderBy('id')->get();

        return view('admin.orders.print-manifest', [
            'orders' => $orders,
            'date' => $date,
            'courier' => $courier,
            'settings' => Setting::getAllMerged(),
        ]);
    }

    protected function applyStockTransition(string $oldStatus, string $newStatus, Order $order): void
    {
        try {
            $currentWater = (int) Setting::getValue('stock_water_ready', 120);
            $adminName = Auth::user()?->name ?? 'Sistem';

            if ($oldStatus !== 'selesai' && $newStatus === 'selesai') {
                $newBalance = max(0, $currentWater - (int) $order->quantity);
                Setting::setValue('stock_water_ready', $newBalance, 'stock');

                if (Schema::hasTable('stock_logs')) {
                    $stockLog = StockLog::create([
                        'stock_type' => 'air_siap_jual',
                        'movement_type' => 'keluar',
                        'quantity' => -(int) $order->quantity,
                        'balance_after' => $newBalance,
                        'order_id' => $order->id,
                        'description' => "Otomatis keluar dari pesanan selesai {$order->order_number} ({$order->customer_name})",
                        'created_by' => $adminName,
                    ]);

                    if ($order->created_at && ! $order->created_at->isToday()) {
                        $stockLog->created_at = $order->created_at;
                        $stockLog->updated_at = $order->created_at;
                        $stockLog->save();
                    }
                }
            }
        } catch (\Throwable) {
        }
    }

    /**
     * Ekspor data pesanan ke berkas Excel / CSV
     */
    public function exportExcel(Request $request): StreamedResponse
    {
        $status = (string) $request->query('status', '');
        $dateFrom = (string) $request->query('date_from', '');
        $dateTo = (string) $request->query('date_to', '');
        $search = trim((string) $request->query('q', ''));
        $payment = (string) $request->query('payment', $request->query('payment_method', ''));
        $format = strtolower((string) $request->query('format', 'csv'));

        if ($format === 'xlsx') {
            return ToyaExcelReportBuilder::downloadTransactionWorkbook('sales', $dateFrom ?: 'all', $dateTo ?: 'all');
        }

        $query = Order::query()->with(['customer']);

        if ($status !== '' && $status !== 'all') {
            if ($status === 'free') {
                $query->where(function ($q): void {
                    $q->where('total', 0)
                        ->orWhere('unit_price', 0)
                        ->orWhere('product_type', 'free')
                        ->orWhere('payment_method', 'free')
                        ->orWhere('payment_method', 'gratis')
                        ->orWhere('notes', 'like', '%free%')
                        ->orWhere('notes', 'like', '%gratis%')
                        ->orWhereHas('items', function ($iq): void {
                            $iq->where('product_code', 'like', '%free%')
                                ->orWhere('product_name', 'like', '%free%')
                                ->orWhere('unit_price', 0)
                                ->orWhere('subtotal', 0);
                        });
                });
            } else {
                $query->where('status', $status);
            }
        }
        if ($payment !== '' && $payment !== 'all') {
            $query->where('payment_method', $payment);
        }
        if ($dateFrom !== '' && $dateFrom !== 'all') {
            $query->whereDate('created_at', '>=', $dateFrom);
        }
        if ($dateTo !== '' && $dateTo !== 'all') {
            $query->whereDate('created_at', '<=', $dateTo);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_phone', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%")
                    ->orWhere('service_area', 'like', "%{$search}%");
                if (Schema::hasColumn('customers', 'customer_code')) {
                    $q->orWhereHas('customer', function ($cq) use ($search): void {
                        $cq->where('customer_code', 'like', "%{$search}%");
                    });
                }
            });
        }

        $orders = $query->latest('id')->get();
        ActivityLog::record('pesanan', 'Ekspor Data Pesanan Excel', "Mengunduh {$orders->count()} data pesanan.");
        $filename = 'pesanan-toya-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($orders) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'No. Nota / Pesanan',
                'Tanggal & Waktu',
                'Nama Pelanggan',
                'Nomor WhatsApp',
                'Alamat Pengantaran',
                'Metode Pengantaran',
                'Nama Kurir',
                'Jumlah Galon (Qty)',
                'Rincian Pesanan',
                'Total Tagihan (Rp)',
                'Metode Pembayaran',
                'Status Pembayaran',
                'Status Pesanan',
                'Catatan',
            ]);

            foreach ($orders as $ord) {
                fputcsv($out, [
                    $ord->order_number,
                    $ord->created_at ? $ord->created_at->format('Y-m-d H:i:s') : '-',
                    $ord->customer_name ?: ($ord->customer?->name ?: 'Pelanggan'),
                    $ord->customer_phone,
                    $ord->address ?: ($ord->service_area ?: '-'),
                    $ord->delivery_method === 'diantar' ? 'Diantar ke Alamat' : 'Ambil di Depot',
                    $ord->courier_name ?: '-',
                    $ord->quantity,
                    $ord->productSummary(),
                    $ord->total,
                    strtoupper((string) $ord->payment_method),
                    $ord->payment_status === 'lunas' ? 'LUNAS' : 'BELUM LUNAS',
                    strtoupper((string) $ord->status),
                    $ord->notes ?: '-',
                ]);
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
