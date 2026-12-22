<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Courier;
use App\Models\CourierPayroll;
use App\Models\Expense;
use App\Models\GallonLoan;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Setting;
use App\Models\StaffAttendance;
use App\Models\StockLog;
use App\Models\User;
use App\Support\AdminBootstrap;
use App\Support\ChartFormatter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class AdminCourierController extends Controller
{
    /**
     * Halaman manajemen Staff / Pengantar, pembagian tugas antar, dan rekap pengiriman.
     */
    public function index(Request $request): View|RedirectResponse
    {
        if (Auth::user() && method_exists(Auth::user(), 'isStaff') && Auth::user()->isStaff()) {
            return redirect()->route('admin.couriers.mobile');
        }

        AdminBootstrap::ensureCatalogAndSettings();

        $activeTab = in_array((string) $request->query('tab', 'tim'), ['tim', 'tugas', 'upah', 'rekap'], true)
            ? (string) $request->query('tab', 'tim')
            : 'tim';

        $search = trim((string) $request->query('q', ''));
        $statusFilter = (string) $request->query('status', '');
        $roleFilter = (string) $request->query('role', '');
        $queueFilter = (string) $request->query('queue', 'all');
        $courierFilter = trim((string) $request->query('courier', ''));

        $now = now();
        $todayStr = $now->toDateString();
        $oneWeekAgo = $now->copy()->subDays(6)->startOfDay();

        $hasExplicitPeriod = $request->has('month') || $request->has('year');
        $selectedMonth = (int) $request->query('month', $now->month);
        if ($selectedMonth < 0 || $selectedMonth > 12) {
            $selectedMonth = (int) $now->month;
        }
        $selectedYear = (int) $request->query('year', $now->year);
        if ($selectedYear < 2020 || $selectedYear > $now->year + 2) {
            $selectedYear = (int) $now->year;
        }

        $dateRange = $this->normalizeDateRangeFilter(
            $request->query('date_from'),
            $request->query('date_to')
        );
        $hasCustomDateRange = $dateRange['active'];
        $dateFrom = $dateRange['date_from'];
        $dateTo = $dateRange['date_to'];
        $dateFromCarbon = $dateRange['start'];
        $dateToCarbon = $dateRange['end'];

        // Jika belum ada filter bulan/tanggal eksplisit dan bulan berjalan masih 0 antaran,
        // arahkan otomatis ke bulan terbaru yang memiliki data pengantaran agar langsung tampil.
        if (! $hasExplicitPeriod && ! $hasCustomDateRange) {
            $currentMonthHasDeliveries = Order::query()
                ->where('delivery_method', 'diantar')
                ->where('status', '!=', 'dibatalkan')
                ->whereYear('created_at', $selectedYear)
                ->whereMonth('created_at', $selectedMonth)
                ->exists();

            if (! $currentMonthHasDeliveries) {
                $latestDeliveryDate = Order::query()
                    ->where('delivery_method', 'diantar')
                    ->where('status', '!=', 'dibatalkan')
                    ->max('created_at');

                if ($latestDeliveryDate) {
                    $latestCarbon = Carbon::parse($latestDeliveryDate);
                    $selectedYear = (int) $latestCarbon->year;
                    $selectedMonth = (int) $latestCarbon->month;
                }
            }
        } elseif ($hasCustomDateRange && ! $hasExplicitPeriod && $dateFromCarbon) {
            $selectedYear = (int) $dateFromCarbon->year;
            $selectedMonth = (int) $dateFromCarbon->month;
        }

        $calendarMonth = $selectedMonth > 0 ? $selectedMonth : (int) $now->month;
        $weekDateRanges = $this->buildCalendarWeeksForMonth($selectedYear, $calendarMonth);
        $maxWeeksInMonth = count($weekDateRanges);

        $selectedWeek = ($selectedMonth === 0 || $hasCustomDateRange) ? 0 : (int) $request->query('week', 0);
        if ($selectedWeek < 0 || $selectedWeek > $maxWeeksInMonth) {
            $selectedWeek = 0;
        }

        $resolveWeekBucket = fn (Carbon $date): int => $this->resolveCalendarWeekBucket($date, $weekDateRanges);

        $couriersQuery = Courier::query();
        if ($search !== '') {
            $couriersQuery->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('assigned_area', 'like', "%{$search}%")
                    ->orWhere('vehicle_info', 'like', "%{$search}%");
            });
        }
        if ($statusFilter === 'aktif') {
            $couriersQuery->where('is_active', true);
        } elseif ($statusFilter === 'nonaktif') {
            $couriersQuery->where('is_active', false);
        }
        if ($roleFilter !== '') {
            $couriersQuery->where('role_title', $roleFilter);
        }

        $couriers = $couriersQuery->orderByDesc('is_active')->orderBy('name')->get();
        $allCouriers = Courier::query()->orderByDesc('is_active')->orderBy('name')->get();
        $activeCourierOptions = $allCouriers->where('is_active', true)->pluck('name')->values()->all();

        $activeStatuses = ['dikonfirmasi', 'diproses', 'dikirim'];
        $hasCourierCol = Schema::hasColumn('orders', 'courier_name');

        // KPI ringkas
        $activeStaffCount = $allCouriers->where('is_active', true)->count();
        $totalStaffCount = $allCouriers->count();

        $baseActiveDeliveryQuery = Order::query()
            ->where('delivery_method', 'diantar')
            ->whereIn('status', $activeStatuses);

        $unassignedDeliveriesCount = $hasCourierCol
            ? (clone $baseActiveDeliveryQuery)->where(function ($q): void {
                $q->whereNull('courier_name')
                    ->orWhere('courier_name', '')
                    ->orWhere('courier_name', 'Belum ditentukan');
            })->count()
            : 0;

        $inProgressDeliveriesCount = $hasCourierCol
            ? (clone $baseActiveDeliveryQuery)
                ->whereNotNull('courier_name')
                ->where('courier_name', '!=', '')
                ->where('courier_name', '!=', 'Belum ditentukan')
                ->count()
            : (clone $baseActiveDeliveryQuery)->count();

        $soleActiveCourierName = count($activeCourierOptions) === 1 ? (string) $activeCourierOptions[0] : null;

        $monthDeliveredQuery = Order::query()
            ->where('delivery_method', 'diantar')
            ->where('status', '!=', 'dibatalkan');
        if ($hasCustomDateRange) {
            if ($dateFromCarbon) {
                $monthDeliveredQuery->where('created_at', '>=', $dateFromCarbon);
            }
            if ($dateToCarbon) {
                $monthDeliveredQuery->where('created_at', '<=', $dateToCarbon);
            }
        } else {
            $monthDeliveredQuery->whereYear('created_at', $selectedYear);
            if ($selectedMonth > 0) {
                $monthDeliveredQuery->whereMonth('created_at', $selectedMonth);
            }
            if ($selectedWeek > 0 && $selectedMonth > 0) {
                $monthDeliveredQuery
                    ->whereDay('created_at', '>=', $weekDateRanges[$selectedWeek]['start'])
                    ->whereDay('created_at', '<=', $weekDateRanges[$selectedWeek]['end']);
            }
        }
        $monthDeliveredGallons = (int) $monthDeliveredQuery->sum('quantity');

        $weekDeliveredGallons = 0;
        $weekKpiSubtitle = '7 hari terakhir';
        if ($hasCustomDateRange) {
            $weekDeliveredGallons = $monthDeliveredGallons;
            $weekKpiSubtitle = $dateRange['label'];
        } elseif ($selectedWeek > 0 && $selectedMonth > 0) {
            $range = $weekDateRanges[$selectedWeek];
            $weekDeliveredGallons = (int) Order::query()
                ->where('delivery_method', 'diantar')
                ->where('status', '!=', 'dibatalkan')
                ->whereYear('created_at', $selectedYear)
                ->whereMonth('created_at', $selectedMonth)
                ->whereDay('created_at', '>=', $range['start'])
                ->whereDay('created_at', '<=', $range['end'])
                ->sum('quantity');
            $weekKpiSubtitle = $range['label'].' '.(ChartFormatter::monthNames()[$selectedMonth] ?? '');
        } else {
            $targetWeekMonth = $selectedMonth;
            if ($targetWeekMonth === 0) {
                $latestInYear = Order::query()
                    ->where('delivery_method', 'diantar')
                    ->where('status', '!=', 'dibatalkan')
                    ->whereYear('created_at', $selectedYear)
                    ->max('created_at');
                $targetWeekMonth = $latestInYear ? (int) Carbon::parse($latestInYear)->month : 0;
            }

            if ($targetWeekMonth > 0) {
                $targetWeekRanges = $targetWeekMonth === $calendarMonth
                    ? $weekDateRanges
                    : $this->buildCalendarWeeksForMonth($selectedYear, $targetWeekMonth);

                if ($selectedYear === (int) $now->year && $targetWeekMonth === (int) $now->month) {
                    $curWeek = $this->resolveCalendarWeekBucket($now, $targetWeekRanges);
                    $curRange = $targetWeekRanges[$curWeek];
                    $curSum = (int) Order::query()
                        ->where('delivery_method', 'diantar')
                        ->where('status', '!=', 'dibatalkan')
                        ->whereYear('created_at', $selectedYear)
                        ->whereMonth('created_at', $targetWeekMonth)
                        ->whereDay('created_at', '>=', $curRange['start'])
                        ->whereDay('created_at', '<=', $curRange['end'])
                        ->sum('quantity');
                    if ($curSum > 0) {
                        $weekDeliveredGallons = $curSum;
                        $weekKpiSubtitle = $curRange['label'].' '.(ChartFormatter::monthNames()[$targetWeekMonth] ?? '');
                    }
                }

                if ($weekDeliveredGallons === 0) {
                    // Tampilkan minggu terakhir pada bulan terpilih yang memiliki pengantaran
                    for ($w = count($targetWeekRanges); $w >= 1; $w--) {
                        $wSum = (int) Order::query()
                            ->where('delivery_method', 'diantar')
                            ->where('status', '!=', 'dibatalkan')
                            ->whereYear('created_at', $selectedYear)
                            ->whereMonth('created_at', $targetWeekMonth)
                            ->whereDay('created_at', '>=', $targetWeekRanges[$w]['start'])
                            ->whereDay('created_at', '<=', $targetWeekRanges[$w]['end'])
                            ->sum('quantity');
                        if ($wSum > 0) {
                            $weekDeliveredGallons = $wSum;
                            $weekKpiSubtitle = $targetWeekRanges[$w]['label'].' '.(ChartFormatter::monthNames()[$targetWeekMonth] ?? '');
                            break;
                        }
                    }
                }
            }
        }

        $overallWeeklyBreakdown = [];
        foreach ($weekDateRanges as $wNum => $wInfo) {
            $overallWeeklyBreakdown[$wNum] = ['gallons' => 0, 'orders' => 0];
        }

        // Statistik per staff/pengantar
        $courierStatsMap = [];
        if ($hasCourierCol) {
            $deliveryOrdersAll = Order::query()
                ->select(['id', 'customer_id', 'customer_phone', 'courier_name', 'status', 'quantity', 'total', 'payment_method', 'payment_status', 'delivery_date', 'created_at'])
                ->where('delivery_method', 'diantar')
                ->where('status', '!=', 'dibatalkan')
                ->get();

            $wageRate = (int) Setting::getValue('courier_wage_per_gallon', 1000);
            $dailyAllowanceRate = (int) Setting::getValue('courier_daily_allowance', 10000);
            $newCustomerFeeRate = (int) Setting::getValue('courier_new_customer_fee', 2000);

            $resolveCourierName = static function (?string $rawName) use ($soleActiveCourierName): string {
                $clean = trim((string) $rawName);
                if ($clean === '' || $clean === 'Belum ditentukan') {
                    return $soleActiveCourierName ?? '';
                }

                return $clean;
            };

            // Peta tanggal order pertama setiap pelanggan (untuk menghitung Fee Pelanggan Baru per kurir)
            $firstOrderByCustomer = [];
            foreach ($deliveryOrdersAll->sortBy('created_at') as $ordFirst) {
                $resolvedName = $resolveCourierName($ordFirst->courier_name);
                if ($resolvedName === '') {
                    continue;
                }
                $custKey = ! empty($ordFirst->customer_id)
                    ? 'id:'.$ordFirst->customer_id
                    : 'p:'.Order::normalizePhone((string) $ordFirst->customer_phone);
                if ($custKey === 'p:') {
                    $custKey = 'ord:'.$ordFirst->id;
                }
                if (! isset($firstOrderByCustomer[$custKey])) {
                    $firstOrderByCustomer[$custKey] = [
                        'order_id' => $ordFirst->id,
                        'courier_key' => mb_strtolower($resolvedName),
                        'created_at' => $ordFirst->created_at ? Carbon::parse($ordFirst->created_at) : null,
                    ];
                }
            }

            $monthWorkDaysMap = [];
            $periodWorkDaysMap = [];
            $monthNewCustMap = [];
            $periodNewCustMap = [];

            foreach ($firstOrderByCustomer as $fInfo) {
                $cAt = $fInfo['created_at'];
                if (! $cAt) {
                    continue;
                }
                if ($hasCustomDateRange) {
                    if ((! $dateFromCarbon || $cAt->gte($dateFromCarbon)) && (! $dateToCarbon || $cAt->lte($dateToCarbon))) {
                        $ck = $fInfo['courier_key'];
                        $monthNewCustMap[$ck] = ($monthNewCustMap[$ck] ?? 0) + 1;
                        $periodNewCustMap[$ck] = ($periodNewCustMap[$ck] ?? 0) + 1;
                    }
                } elseif ($cAt->year === $selectedYear && ($selectedMonth === 0 || $cAt->month === $selectedMonth)) {
                    $ck = $fInfo['courier_key'];
                    $monthNewCustMap[$ck] = ($monthNewCustMap[$ck] ?? 0) + 1;
                    if ($selectedWeek === 0 || $resolveWeekBucket($cAt) === $selectedWeek) {
                        $periodNewCustMap[$ck] = ($periodNewCustMap[$ck] ?? 0) + 1;
                    }
                }
            }

            $emptyWeeklyTemplate = [];
            foreach ($weekDateRanges as $wNum => $wInfo) {
                $emptyWeeklyTemplate[$wNum] = ['gallons' => 0, 'orders' => 0];
            }

            foreach ($deliveryOrdersAll as $ord) {
                $resolvedName = $resolveCourierName($ord->courier_name);
                if ($resolvedName === '') {
                    continue;
                }
                $key = mb_strtolower($resolvedName);
                if (! isset($courierStatsMap[$key])) {
                    $courierStatsMap[$key] = [
                        'active_orders' => 0,
                        'in_progress_orders' => 0,
                        'completed_orders' => 0,
                        'completed_gallons' => 0,
                        'week_gallons' => 0,
                        'month_gallons' => 0,
                        'month_orders' => 0,
                        'period_gallons' => 0,
                        'period_orders' => 0,
                        'month_working_days' => 0,
                        'month_new_customers' => 0,
                        'month_gallon_wage' => 0,
                        'month_daily_wage' => 0,
                        'month_new_customer_fee' => 0,
                        'month_wage' => 0,
                        'period_working_days' => 0,
                        'period_new_customers' => 0,
                        'period_gallon_wage' => 0,
                        'period_daily_wage' => 0,
                        'period_new_customer_fee' => 0,
                        'period_wage' => 0,
                        'weekly_breakdown' => $emptyWeeklyTemplate,
                        'today_gallons' => 0,
                        'today_orders' => 0,
                        'today_cod_amount' => 0,
                    ];
                }

                if (in_array($ord->status, $activeStatuses, true)) {
                    $courierStatsMap[$key]['active_orders']++;
                    if ($ord->status === 'dikirim') {
                        $courierStatsMap[$key]['in_progress_orders']++;
                    }
                } elseif ($ord->status === 'selesai') {
                    $courierStatsMap[$key]['completed_orders']++;
                    $courierStatsMap[$key]['completed_gallons'] += (int) $ord->quantity;

                    $ordCreated = $ord->created_at ? Carbon::parse($ord->created_at) : null;
                    if ($ordCreated && $ordCreated->gte($oneWeekAgo)) {
                        $courierStatsMap[$key]['week_gallons'] += (int) $ord->quantity;
                    }
                    if ($hasCustomDateRange) {
                        if ($ordCreated && (! $dateFromCarbon || $ordCreated->gte($dateFromCarbon)) && (! $dateToCarbon || $ordCreated->lte($dateToCarbon))) {
                            $qty = (int) $ord->quantity;
                            $courierStatsMap[$key]['month_gallons'] += $qty;
                            $courierStatsMap[$key]['month_orders']++;
                            $courierStatsMap[$key]['period_gallons'] += $qty;
                            $courierStatsMap[$key]['period_orders']++;
                            $monthWorkDaysMap[$key][$ordCreated->toDateString()] = true;
                            $periodWorkDaysMap[$key][$ordCreated->toDateString()] = true;
                        }
                    } elseif ($ordCreated && $ordCreated->year === $selectedYear && ($selectedMonth === 0 || $ordCreated->month === $selectedMonth)) {
                        $wBucket = $resolveWeekBucket($ordCreated);
                        $qty = (int) $ord->quantity;
                        $courierStatsMap[$key]['month_gallons'] += $qty;
                        $courierStatsMap[$key]['month_orders']++;
                        if (isset($courierStatsMap[$key]['weekly_breakdown'][$wBucket])) {
                            $courierStatsMap[$key]['weekly_breakdown'][$wBucket]['gallons'] += $qty;
                            $courierStatsMap[$key]['weekly_breakdown'][$wBucket]['orders']++;
                        }
                        if ($selectedMonth > 0 && isset($overallWeeklyBreakdown[$wBucket])) {
                            $overallWeeklyBreakdown[$wBucket]['gallons'] += $qty;
                            $overallWeeklyBreakdown[$wBucket]['orders']++;
                        }
                        $monthWorkDaysMap[$key][$ordCreated->toDateString()] = true;

                        if ($selectedWeek === 0 || $wBucket === $selectedWeek) {
                            $courierStatsMap[$key]['period_gallons'] += $qty;
                            $courierStatsMap[$key]['period_orders']++;
                            $periodWorkDaysMap[$key][$ordCreated->toDateString()] = true;
                        }
                    }

                    $ordDateStr = $ord->delivery_date
                        ? Carbon::parse($ord->delivery_date)->toDateString()
                        : ($ord->created_at ? $ord->created_at->toDateString() : '');

                    if ($ordDateStr === $todayStr) {
                        $courierStatsMap[$key]['today_gallons'] += (int) $ord->quantity;
                        $courierStatsMap[$key]['today_orders']++;
                    }
                }

                $ordDateStr = $ord->delivery_date
                    ? Carbon::parse($ord->delivery_date)->toDateString()
                    : ($ord->created_at ? $ord->created_at->toDateString() : '');

                if ($ordDateStr === $todayStr) {
                    if (in_array($ord->payment_method, ['cod', 'tunai'], true)) {
                        $courierStatsMap[$key]['today_cod_amount'] += (int) $ord->total;
                    }
                }
            }

            // Gabungkan hari hadir dari presensi staff jika ada
            if (Schema::hasTable('staff_attendances') && Schema::hasColumn('staff_attendances', 'date')) {
                $attQuery = StaffAttendance::query()
                    ->whereIn('status', ['hadir', 'terlambat']);
                if ($hasCustomDateRange) {
                    if ($dateFromCarbon) {
                        $attQuery->whereDate('date', '>=', $dateFromCarbon->toDateString());
                    }
                    if ($dateToCarbon) {
                        $attQuery->whereDate('date', '<=', $dateToCarbon->toDateString());
                    }
                } else {
                    $attQuery->whereYear('date', $selectedYear);
                    if ($selectedMonth > 0) {
                        $attQuery->whereMonth('date', $selectedMonth);
                    }
                }
                $attRows = $attQuery->get();
                foreach ($attRows as $att) {
                    $attKey = mb_strtolower(trim((string) $att->staff_name));
                    if ($attKey !== '' && $att->date) {
                        $attDate = Carbon::parse($att->date);
                        $dStr = $attDate->toDateString();
                        $monthWorkDaysMap[$attKey][$dStr] = true;
                        if ($hasCustomDateRange || $selectedWeek === 0 || $resolveWeekBucket($attDate) === $selectedWeek) {
                            $periodWorkDaysMap[$attKey][$dStr] = true;
                        }
                    }
                }
            }

            foreach ($courierStatsMap as $k => $vals) {
                $workDays = isset($monthWorkDaysMap[$k]) ? count($monthWorkDaysMap[$k]) : 0;
                $newCusts = (int) ($monthNewCustMap[$k] ?? 0);
                $gallonWage = $vals['month_gallons'] * $wageRate;
                $dailyWage = $workDays * $dailyAllowanceRate;
                $newCustFee = $newCusts * $newCustomerFeeRate;

                $courierStatsMap[$k]['month_working_days'] = $workDays;
                $courierStatsMap[$k]['month_new_customers'] = $newCusts;
                $courierStatsMap[$k]['month_gallon_wage'] = $gallonWage;
                $courierStatsMap[$k]['month_daily_wage'] = $dailyWage;
                $courierStatsMap[$k]['month_new_customer_fee'] = $newCustFee;
                $courierStatsMap[$k]['month_wage'] = $gallonWage + $dailyWage + $newCustFee;

                $pWorkDays = isset($periodWorkDaysMap[$k]) ? count($periodWorkDaysMap[$k]) : 0;
                $pNewCusts = (int) ($periodNewCustMap[$k] ?? 0);
                $pGallonWage = $vals['period_gallons'] * $wageRate;
                $pDailyWage = $pWorkDays * $dailyAllowanceRate;
                $pNewCustFee = $pNewCusts * $newCustomerFeeRate;

                $courierStatsMap[$k]['period_working_days'] = $pWorkDays;
                $courierStatsMap[$k]['period_new_customers'] = $pNewCusts;
                $courierStatsMap[$k]['period_gallon_wage'] = $pGallonWage;
                $courierStatsMap[$k]['period_daily_wage'] = $pDailyWage;
                $courierStatsMap[$k]['period_new_customer_fee'] = $pNewCustFee;
                $courierStatsMap[$k]['period_wage'] = $pGallonWage + $pDailyWage + $pNewCustFee;

                if ($hasCustomDateRange) {
                    $courierStatsMap[$k]['week_gallons'] = $vals['month_gallons'];
                } elseif ($selectedWeek > 0 && isset($vals['weekly_breakdown'][$selectedWeek])) {
                    $courierStatsMap[$k]['week_gallons'] = $vals['weekly_breakdown'][$selectedWeek]['gallons'];
                } elseif ($vals['week_gallons'] === 0 && $vals['month_gallons'] > 0) {
                    for ($w = $maxWeeksInMonth; $w >= 1; $w--) {
                        if (($vals['weekly_breakdown'][$w]['gallons'] ?? 0) > 0) {
                            $courierStatsMap[$k]['week_gallons'] = $vals['weekly_breakdown'][$w]['gallons'];
                            break;
                        }
                    }
                }
            }
        }

        // Daftar antrean tugas pengantaran aktif
        $tasksQuery = Order::with('customer')
            ->where('delivery_method', 'diantar')
            ->whereIn('status', $activeStatuses);

        if ($hasCourierCol) {
            if ($queueFilter === 'unassigned') {
                $tasksQuery->where(function ($q): void {
                    $q->whereNull('courier_name')
                        ->orWhere('courier_name', '')
                        ->orWhere('courier_name', 'Belum ditentukan');
                });
            } elseif ($queueFilter === 'assigned') {
                $tasksQuery->whereNotNull('courier_name')
                    ->where('courier_name', '!=', '')
                    ->where('courier_name', '!=', 'Belum ditentukan');
            }

            if ($courierFilter !== '') {
                $tasksQuery->where('courier_name', $courierFilter);
            }
        }

        $activeDeliveryOrders = $tasksQuery
            ->orderByRaw("CASE WHEN status = 'dikirim' THEN 1 WHEN status = 'diproses' THEN 2 ELSE 3 END")
            ->latest('created_at')
            ->limit(100)
            ->get();

        // Rekap pengantaran & COD per kurir pada bulan/tahun/minggu atau rentang tanggal terpilih
        $periodOrdersQuery = Order::with('customer')
            ->where('delivery_method', 'diantar')
            ->where('status', '!=', 'dibatalkan');

        if ($hasCustomDateRange) {
            if ($dateFromCarbon) {
                $periodOrdersQuery->where('created_at', '>=', $dateFromCarbon);
            }
            if ($dateToCarbon) {
                $periodOrdersQuery->where('created_at', '<=', $dateToCarbon);
            }
        } else {
            $periodOrdersQuery->whereYear('created_at', $selectedYear);

            if ($selectedMonth > 0) {
                $periodOrdersQuery->whereMonth('created_at', $selectedMonth);
            }

            if ($selectedWeek > 0 && $selectedMonth > 0) {
                $periodOrdersQuery
                    ->whereDay('created_at', '>=', $weekDateRanges[$selectedWeek]['start'])
                    ->whereDay('created_at', '<=', $weekDateRanges[$selectedWeek]['end']);
            }
        }

        $periodOrders = $periodOrdersQuery
            ->latest('created_at')
            ->get();

        $recapByCourier = $periodOrders
            ->groupBy(function (Order $ord) use ($soleActiveCourierName): string {
                $c = trim((string) $ord->courier_name);

                return ($c === '' || $c === 'Belum ditentukan')
                    ? ($soleActiveCourierName ?? 'Belum ditentukan')
                    : $c;
            })
            ->map(function ($ordersGroup, string $courierLabel): array {
                $codTunaiAmount = $ordersGroup
                    ->filter(fn (Order $o): bool => in_array($o->payment_method, ['cod', 'tunai'], true))
                    ->sum('total');

                return [
                    'courier_name' => $courierLabel,
                    'total_orders' => $ordersGroup->count(),
                    'completed_orders' => $ordersGroup->where('status', 'selesai')->count(),
                    'active_orders' => $ordersGroup->whereIn('status', ['menunggu_konfirmasi', 'dikonfirmasi', 'diproses', 'dikirim'])->count(),
                    'total_gallons' => (int) $ordersGroup->sum('quantity'),
                    'total_amount' => (int) $ordersGroup->sum('total'),
                    'cod_tunai_amount' => (int) $codTunaiAmount,
                ];
            });

        // Pastikan staf/pengantar aktif tetap tertera di tabel rekap meskipun 0 pesanan di bulan ini
        foreach ($activeCourierOptions as $activeName) {
            if (! $recapByCourier->has($activeName)) {
                $recapByCourier->put($activeName, [
                    'courier_name' => $activeName,
                    'total_orders' => 0,
                    'completed_orders' => 0,
                    'active_orders' => 0,
                    'total_gallons' => 0,
                    'total_amount' => 0,
                    'cod_tunai_amount' => 0,
                ]);
            }
        }

        $recapByCourier = $recapByCourier->sortByDesc('total_orders')->values();

        $wageRate = (int) Setting::getValue('courier_wage_per_gallon', 1000);
        $dailyAllowanceRate = (int) Setting::getValue('courier_daily_allowance', 10000);
        $newCustomerFeeRate = (int) Setting::getValue('courier_new_customer_fee', 2000);
        $savedPayrolls = ($selectedMonth > 0 && Schema::hasTable('courier_payrolls'))
            ? CourierPayroll::where('month', $selectedMonth)->where('year', $selectedYear)->get()->keyBy(fn (CourierPayroll $p): string => mb_strtolower(trim((string) $p->courier_name)))
            : collect();

        $courierAccountsMap = Schema::hasTable('users')
            ? User::query()
                ->whereIn('role', ['staff', 'kasir'])
                ->get(['id', 'name', 'email', 'role', 'is_active'])
                ->keyBy(fn (User $u): string => mb_strtolower(trim((string) $u->name)))
            : collect();

        return view('admin.couriers.index', [
            'activeTab' => $activeTab,
            'couriers' => $couriers,
            'allCouriers' => $allCouriers,
            'activeCourierOptions' => $activeCourierOptions,
            'courierStatsMap' => $courierStatsMap,
            'courierAccountsMap' => $courierAccountsMap,
            'wageRate' => $wageRate,
            'dailyAllowanceRate' => $dailyAllowanceRate,
            'newCustomerFeeRate' => $newCustomerFeeRate,
            'savedPayrolls' => $savedPayrolls,
            'activeStaffCount' => $activeStaffCount,
            'totalStaffCount' => $totalStaffCount,
            'unassignedDeliveriesCount' => $unassignedDeliveriesCount,
            'inProgressDeliveriesCount' => $inProgressDeliveriesCount,
            'weekDeliveredGallons' => $weekDeliveredGallons,
            'weekKpiSubtitle' => $weekKpiSubtitle,
            'monthDeliveredGallons' => $monthDeliveredGallons,
            'activeDeliveryOrders' => $activeDeliveryOrders,
            'recapByCourier' => $recapByCourier,
            'recentDeliveries' => $periodOrders->take(30),
            'serviceAreas' => Order::serviceAreas(),
            'roleOptions' => Courier::ROLES,
            'queueFilter' => $queueFilter,
            'courierFilter' => $courierFilter,
            'selectedMonth' => $selectedMonth,
            'selectedYear' => $selectedYear,
            'selectedWeek' => $selectedWeek,
            'weekDateRanges' => $weekDateRanges,
            'overallWeeklyBreakdown' => $overallWeeklyBreakdown,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'hasCustomDateRange' => $hasCustomDateRange,
            'dateRangeLabel' => $dateRange['label'],
            'monthOptions' => ChartFormatter::monthNames(),
            'availableYears' => ChartFormatter::availableYears($selectedYear),
        ]);
    }

    /**
     * Menambahkan data staff atau pengantar baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('couriers', 'name')],
            'role_title' => ['required', Rule::in(array_keys(Courier::ROLES))],
            'phone' => ['nullable', 'string', 'max:25'],
            'vehicle_info' => ['nullable', 'string', 'max:100'],
            'assigned_area' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')],
            'password' => ['nullable', 'string', 'min:6', 'max:100'],
        ], [
            'name.required' => 'Nama staff / pengantar wajib diisi.',
            'name.unique' => 'Nama staff / pengantar tersebut sudah terdaftar.',
            'email.email' => 'Format email login tidak valid.',
            'email.unique' => 'Email login tersebut sudah digunakan akun lain.',
            'password.min' => 'Password login minimal 6 karakter.',
        ]);

        $phoneInput = trim((string) ($data['phone'] ?? ''));

        $courier = Courier::create([
            'name' => trim((string) $data['name']),
            'role_title' => (string) $data['role_title'],
            'phone' => $phoneInput !== '' ? Order::normalizePhone($phoneInput) : null,
            'vehicle_info' => trim((string) ($data['vehicle_info'] ?? '')) ?: null,
            'assigned_area' => trim((string) ($data['assigned_area'] ?? '')) ?: null,
            'is_active' => true,
            'notes' => trim((string) ($data['notes'] ?? '')) ?: null,
        ]);

        $accountMsg = Courier::syncUserAccount(
            $courier,
            null,
            trim((string) ($data['email'] ?? '')),
            trim((string) ($data['password'] ?? ''))
        );

        ActivityLog::record(
            'pengantar',
            'Tambah Staff / Pengantar',
            "Menambahkan {$courier->role_title} baru: {$courier->name}.{$accountMsg}",
            $courier->name
        );

        return redirect()
            ->route('admin.couriers.index', ['tab' => 'tim'])
            ->with('success', "{$courier->role_title} {$courier->name} berhasil ditambahkan.{$accountMsg}");
    }

    /**
     * Memperbarui profil staff / pengantar dan status aktifnya.
     */
    public function update(Request $request, Courier $courier): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('couriers', 'name')->ignore($courier->id)],
            'role_title' => ['required', Rule::in(array_keys(Courier::ROLES))],
            'phone' => ['nullable', 'string', 'max:25'],
            'vehicle_info' => ['nullable', 'string', 'max:100'],
            'assigned_area' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Nama staff / pengantar wajib diisi.',
            'name.unique' => 'Nama staff / pengantar tersebut sudah digunakan.',
        ]);

        $oldName = (string) $courier->name;
        $newName = trim((string) $data['name']);
        $phoneInput = trim((string) ($data['phone'] ?? ''));

        $courier->update([
            'name' => $newName,
            'role_title' => (string) $data['role_title'],
            'phone' => $phoneInput !== '' ? Order::normalizePhone($phoneInput) : null,
            'vehicle_info' => trim((string) ($data['vehicle_info'] ?? '')) ?: null,
            'assigned_area' => trim((string) ($data['assigned_area'] ?? '')) ?: null,
            'is_active' => $request->boolean('is_active'),
            'notes' => trim((string) ($data['notes'] ?? '')) ?: null,
        ]);

        // Jika nama kurir berubah, perbarui pesanan antar yang masih aktif agar tetap sinkron
        if ($oldName !== $newName && Schema::hasColumn('orders', 'courier_name')) {
            Order::where('courier_name', $oldName)
                ->whereIn('status', ['menunggu_konfirmasi', 'dikonfirmasi', 'diproses', 'dikirim'])
                ->update(['courier_name' => $newName]);
        }

        // Sinkronkan akun login Staff / Kasir yang terkait agar nama & status tetap konsisten (atau buat jika belum ada)
        $accountMsg = Courier::syncUserAccount($courier, $oldName);

        ActivityLog::record(
            'pengantar',
            'Ubah Data Staff / Pengantar',
            "Memperbarui data {$courier->role_title} {$courier->name} (Status: ".($courier->is_active ? 'Aktif' : 'Nonaktif').')',
            $courier->name
        );

        return redirect()
            ->route('admin.couriers.index', ['tab' => 'tim'])
            ->with('success', "Data {$courier->name} berhasil diperbarui.{$accountMsg}");
    }

    /**
     * Menghapus staff / pengantar dari daftar tim.
     */
    public function destroy(Courier $courier): RedirectResponse
    {
        $name = (string) $courier->name;
        $role = (string) $courier->role_title;

        // Kosongkan penugasan pada pesanan yang belum selesai agar masuk kembali ke antrean
        if (Schema::hasColumn('orders', 'courier_name')) {
            Order::where('courier_name', $name)
                ->whereIn('status', ['menunggu_konfirmasi', 'dikonfirmasi', 'diproses', 'dikirim'])
                ->update(['courier_name' => null]);
        }

        if (Schema::hasTable('users')) {
            $linkedUser = Courier::findMatchingUser($name);
            if ($linkedUser) {
                $linkedUser->update(['is_active' => false]);
            }
        }

        $courier->delete();

        ActivityLog::record(
            'pengantar',
            'Hapus Staff / Pengantar',
            "Menghapus {$role} {$name} dari daftar tim",
            $name
        );

        return redirect()
            ->route('admin.couriers.index', ['tab' => 'tim'])
            ->with('success', "{$role} {$name} berhasil dihapus.");
    }

    /**
     * Menugaskan atau memindahkan pesanan antar ke pengantar tertentu.
     */
    public function assignOrder(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'order_id' => ['required', 'integer', 'exists:orders,id'],
            'courier_name' => ['nullable', 'string', 'max:100'],
            'next_status' => ['nullable', Rule::in(['', 'diproses', 'dikirim'])],
        ]);

        $order = Order::findOrFail((int) $data['order_id']);
        $courierRaw = trim((string) ($data['courier_name'] ?? ''));
        $assignedCourier = ($courierRaw === '' || $courierRaw === 'Belum ditentukan') ? null : $courierRaw;
        $oldStatus = (string) $order->status;

        $updatePayload = [
            'courier_name' => $assignedCourier,
        ];

        $nextStatus = trim((string) ($data['next_status'] ?? ''));
        if ($nextStatus !== '' && ! in_array($oldStatus, ['selesai', 'dibatalkan'], true)) {
            $updatePayload['status'] = $nextStatus;
            if ($nextStatus === 'diproses' && Schema::hasColumn('orders', 'processed_at') && ! $order->processed_at) {
                $updatePayload['processed_at'] = now();
            }
            if ($nextStatus === 'dikirim' && Schema::hasColumn('orders', 'shipped_at') && ! $order->shipped_at) {
                $updatePayload['shipped_at'] = now();
            }
        }

        $order->update($updatePayload);

        $adminName = Auth::user()?->name ?? 'Admin';
        try {
            if (Schema::hasTable('order_status_histories')) {
                $note = $assignedCourier
                    ? "Ditugaskan ke pengantar {$assignedCourier}".($nextStatus !== '' ? " (Status: {$order->statusLabel()})" : '')
                    : 'Penugasan pengantar dikosongkan';

                OrderStatusHistory::create([
                    'order_id' => $order->id,
                    'status' => $order->status,
                    'note' => $note,
                    'changed_by' => $adminName,
                ]);
            }
        } catch (\Throwable) {
        }

        ActivityLog::record(
            'pengantar',
            'Tugaskan Pengantar',
            "Pesanan {$order->order_number} ditugaskan ke ".($assignedCourier ?: 'Belum ditentukan'),
            $order->order_number
        );

        if ($request->boolean('from_mobile')) {
            return redirect()
                ->route('admin.couriers.mobile', array_filter(['courier' => $assignedCourier]))
                ->with('success', $assignedCourier
                    ? "Pesanan {$order->order_number} sedang diantar oleh {$assignedCourier}."
                    : "Status pesanan {$order->order_number} diperbarui.");
        }

        return redirect()
            ->route('admin.couriers.index', ['tab' => 'tugas'])
            ->with('success', $assignedCourier
                ? "Pesanan {$order->order_number} berhasil ditugaskan ke {$assignedCourier}."
                : "Penugasan pengantar untuk pesanan {$order->order_number} diperbarui.");
    }

    /**
     * Menyelesaikan tugas pengantaran langsung dari halaman Staff / Pengantar.
     */
    public function completeDelivery(Order $order): RedirectResponse
    {
        $oldStatus = (string) $order->status;
        if ($oldStatus === 'dibatalkan') {
            return redirect()
                ->route('admin.couriers.index', ['tab' => 'tugas'])
                ->with('error', "Pesanan {$order->order_number} sudah dibatalkan.");
        }

        $upd = ['status' => 'selesai'];
        if (Schema::hasColumn('orders', 'delivered_at') && ! $order->delivered_at) {
            $upd['delivered_at'] = now();
        }
        $order->update($upd);

        if ($oldStatus !== 'selesai') {
            $this->deductStockForCompletedOrder($order);
        }

        $adminName = Auth::user()?->name ?? 'Admin';
        try {
            if (Schema::hasTable('order_status_histories')) {
                OrderStatusHistory::create([
                    'order_id' => $order->id,
                    'status' => 'selesai',
                    'note' => 'Pengantaran diselesaikan'.($order->courier_name ? " oleh {$order->courier_name}" : ''),
                    'changed_by' => $adminName,
                ]);
            }
        } catch (\Throwable) {
        }

        ActivityLog::record(
            'pengantar',
            'Selesaikan Pengantaran',
            "Pengantaran {$order->order_number}".($order->courier_name ? " oleh {$order->courier_name}" : '').' ditandai selesai',
            $order->order_number
        );

        return redirect()
            ->route('admin.couriers.index', ['tab' => 'tugas'])
            ->with('success', "Pengantaran pesanan {$order->order_number} ditandai selesai.");
    }

    /**
     * Mengurangi stok air siap jual saat pengantaran ditandai selesai.
     */
    protected function deductStockForCompletedOrder(Order $order): void
    {
        try {
            $currentWater = (int) Setting::getValue('stock_water_ready', 120);
            $newBalance = max(0, $currentWater - (int) $order->quantity);
            Setting::setValue('stock_water_ready', $newBalance, 'stock');

            if (Schema::hasTable('stock_logs')) {
                StockLog::create([
                    'stock_type' => 'air_siap_jual',
                    'movement_type' => 'keluar',
                    'quantity' => -(int) $order->quantity,
                    'balance_after' => $newBalance,
                    'order_id' => $order->id,
                    'description' => "Otomatis keluar dari pengantaran selesai {$order->order_number} ({$order->customer_name})",
                    'created_by' => Auth::user()?->name ?? 'Sistem',
                ]);
            }
        } catch (\Throwable) {
        }
    }

    /**
     * Halaman Khusus Kurir di HP (Mobile Delivery Mode).
     */
    public function mobile(Request $request): View
    {
        AdminBootstrap::ensureCatalogAndSettings();

        $allCouriers = Courier::query()
            ->where('is_active', true)
            ->orderByRaw("CASE WHEN role_title = 'Pengantar' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->get();
        $user = Auth::user();

        $selectedCourier = trim((string) $request->query('courier', ''));
        if ($selectedCourier === '' && $user) {
            $matched = $allCouriers->first(
                fn ($c): bool => ($user->id && (int) ($c->user_id ?? 0) === (int) $user->id)
                    || strcasecmp($c->name, $user->name) === 0
            );
            if ($matched) {
                $selectedCourier = $matched->name;
            }
        } elseif ($selectedCourier !== '' && $selectedCourier !== 'all') {
            $matched = $allCouriers->first(fn ($c): bool => strcasecmp($c->name, $selectedCourier) === 0);
            if ($matched) {
                $selectedCourier = $matched->name;
            }
        }

        $tab = in_array((string) $request->query('tab', 'antrean'), ['antrean', 'selesai', 'semua'], true)
            ? (string) $request->query('tab', 'antrean')
            : 'antrean';

        $search = trim((string) $request->query('q', ''));
        $now = now();
        $todayStr = $now->toDateString();

        $dateRange = $this->normalizeDateRangeFilter(
            $request->query('date_from'),
            $request->query('date_to')
        );
        $hasCustomDateRange = $dateRange['active'];
        $dateFrom = $dateRange['date_from'];
        $dateTo = $dateRange['date_to'];
        $dateFromCarbon = $dateRange['start'];
        $dateToCarbon = $dateRange['end'];

        $hasExplicitPeriod = $request->has('month') || $request->has('year') || $request->has('week') || $hasCustomDateRange;
        $selectedMonth = (int) $request->query('month', $now->month);
        if ($selectedMonth < 0 || $selectedMonth > 12) {
            $selectedMonth = (int) $now->month;
        }
        $selectedYear = (int) $request->query('year', $now->year);
        if ($selectedYear < 2020 || $selectedYear > $now->year + 2) {
            $selectedYear = (int) $now->year;
        }
        if ($hasCustomDateRange && ! $request->has('month') && ! $request->has('year') && $dateFromCarbon) {
            $selectedYear = (int) $dateFromCarbon->year;
            $selectedMonth = (int) $dateFromCarbon->month;
        }

        $weekDateRanges = $selectedMonth > 0 ? $this->buildCalendarWeeksForMonth($selectedYear, $selectedMonth) : [];
        $selectedWeek = ($selectedMonth === 0 || $hasCustomDateRange) ? 0 : (int) $request->query('week', 0);
        if ($selectedWeek < 0 || $selectedWeek > count($weekDateRanges)) {
            $selectedWeek = 0;
        }

        $monthOptions = ChartFormatter::monthNames();
        $availableYears = ChartFormatter::availableYears($selectedYear);
        if ($hasCustomDateRange) {
            $periodLabel = $dateRange['label'];
        } elseif ($selectedMonth === 0) {
            $periodLabel = 'Tahun '.$selectedYear;
        } elseif ($selectedWeek > 0 && isset($weekDateRanges[$selectedWeek])) {
            $periodLabel = $weekDateRanges[$selectedWeek]['short'].' ('.$weekDateRanges[$selectedWeek]['range'].') '.($monthOptions[$selectedMonth] ?? '').' '.$selectedYear;
        } else {
            $periodLabel = ($monthOptions[$selectedMonth] ?? '').' '.$selectedYear;
        }

        $baseQuery = Order::query()
            ->where('delivery_method', 'diantar')
            ->whereNotIn('status', ['dibatalkan', 'menunggu_konfirmasi']);

        if ($search !== '') {
            $baseQuery->where(function ($q) use ($search): void {
                $q->where('customer_name', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%")
                    ->orWhere('service_area', 'like', "%{$search}%")
                    ->orWhere('order_number', 'like', "%{$search}%")
                    ->orWhere('customer_phone', 'like', "%{$search}%");
            });
        }

        $activeStatuses = ['dikonfirmasi', 'diproses', 'dikirim'];

        $pendingQuery = (clone $baseQuery)->whereIn('status', $activeStatuses);
        if ($selectedCourier !== '' && $selectedCourier !== 'all') {
            $pendingQuery->where(function ($q) use ($selectedCourier): void {
                $q->where('courier_name', $selectedCourier)
                    ->orWhereNull('courier_name')
                    ->orWhere('courier_name', '')
                    ->orWhere('courier_name', 'Belum ditentukan');
            });
        }
        $pendingCount = (clone $pendingQuery)->count();
        $pendingGallons = (int) (clone $pendingQuery)->sum('quantity');

        $hasDeliveredAt = Schema::hasColumn('orders', 'delivered_at');
        $completedTodayQuery = (clone $baseQuery)
            ->where('status', 'selesai');
        if ($selectedCourier !== '' && $selectedCourier !== 'all') {
            $completedTodayQuery->where('courier_name', $selectedCourier);
        }
        $completedTodayQuery->where(function ($q) use ($todayStr, $hasDeliveredAt): void {
            $q->whereDate('completed_at', $todayStr);
            if ($hasDeliveredAt) {
                $q->orWhereDate('delivered_at', $todayStr);
            }
            $q->orWhere(function ($q2) use ($todayStr, $hasDeliveredAt): void {
                $q2->whereNull('completed_at');
                if ($hasDeliveredAt) {
                    $q2->whereNull('delivered_at');
                }
                $q2->whereDate('updated_at', $todayStr);
            });
        });

        $completedTodayCount = (clone $completedTodayQuery)->count();

        $codCollectedToday = (int) (clone $completedTodayQuery)
            ->where('payment_method', 'cod')
            ->where('payment_status', 'lunas')
            ->sum('total');

        $codPendingTotal = (int) (clone $pendingQuery)
            ->where('payment_method', 'cod')
            ->where('payment_status', '!=', 'lunas')
            ->sum('total');

        $weeklyBreakdown = [];
        foreach ($weekDateRanges as $wNum => $wInfo) {
            $weeklyBreakdown[$wNum] = ['gallons' => 0, 'orders' => 0];
        }

        if ($selectedMonth > 0 && ! empty($weekDateRanges)) {
            $weeklySourceQuery = (clone $baseQuery)
                ->where('status', 'selesai')
                ->whereYear('created_at', $selectedYear)
                ->whereMonth('created_at', $selectedMonth);
            if ($selectedCourier !== '' && $selectedCourier !== 'all') {
                $weeklySourceQuery->where('courier_name', $selectedCourier);
            }
            $weeklySourceOrders = $weeklySourceQuery->get(['id', 'quantity', 'created_at']);
            foreach ($weeklySourceOrders as $wOrd) {
                if (! $wOrd->created_at) {
                    continue;
                }
                $wBucket = $this->resolveCalendarWeekBucket(Carbon::parse($wOrd->created_at), $weekDateRanges);
                if (isset($weeklyBreakdown[$wBucket])) {
                    $weeklyBreakdown[$wBucket]['gallons'] += (int) $wOrd->quantity;
                    $weeklyBreakdown[$wBucket]['orders']++;
                }
            }
        }

        $monthlyDeliveredQuery = (clone $baseQuery)
            ->where('status', 'selesai');
        if ($selectedCourier !== '' && $selectedCourier !== 'all') {
            $monthlyDeliveredQuery->where('courier_name', $selectedCourier);
        }
        if ($hasCustomDateRange) {
            if ($dateFromCarbon) {
                $monthlyDeliveredQuery->where('created_at', '>=', $dateFromCarbon);
            }
            if ($dateToCarbon) {
                $monthlyDeliveredQuery->where('created_at', '<=', $dateToCarbon);
            }
        } else {
            $monthlyDeliveredQuery->whereYear('created_at', $selectedYear);
            if ($selectedMonth > 0) {
                $monthlyDeliveredQuery->whereMonth('created_at', $selectedMonth);
            }
            if ($selectedWeek > 0 && $selectedMonth > 0 && isset($weekDateRanges[$selectedWeek])) {
                $monthlyDeliveredQuery
                    ->whereDay('created_at', '>=', $weekDateRanges[$selectedWeek]['start'])
                    ->whereDay('created_at', '<=', $weekDateRanges[$selectedWeek]['end']);
            }
        }
        $monthlyDeliveredOrdersCount = (clone $monthlyDeliveredQuery)->count();
        $monthlyDeliveredGallons = (int) (clone $monthlyDeliveredQuery)->sum('quantity');

        if ($tab === 'antrean') {
            $orders = $pendingQuery
                ->orderByRaw("CASE WHEN status = 'dikirim' THEN 1 WHEN status = 'diproses' THEN 2 WHEN status = 'dikonfirmasi' THEN 3 ELSE 4 END")
                ->orderBy('created_at', 'asc')
                ->get();
        } elseif ($tab === 'selesai') {
            $orders = ($hasExplicitPeriod ? (clone $monthlyDeliveredQuery) : $completedTodayQuery)
                ->orderByDesc('updated_at')
                ->limit(100)
                ->get();
        } else {
            $allTabQuery = clone $baseQuery;
            if ($selectedCourier !== '' && $selectedCourier !== 'all') {
                $allTabQuery->where(function ($q) use ($selectedCourier, $activeStatuses): void {
                    $q->where('courier_name', $selectedCourier)
                        ->orWhere(function ($q2) use ($activeStatuses): void {
                            $q2->whereIn('status', $activeStatuses)
                                ->where(function ($q3): void {
                                    $q3->whereNull('courier_name')
                                        ->orWhere('courier_name', '')
                                        ->orWhere('courier_name', 'Belum ditentukan');
                                });
                        });
                });
            }
            if ($hasCustomDateRange) {
                if ($dateFromCarbon) {
                    $allTabQuery->where('created_at', '>=', $dateFromCarbon);
                }
                if ($dateToCarbon) {
                    $allTabQuery->where('created_at', '<=', $dateToCarbon);
                }
            } elseif ($hasExplicitPeriod) {
                $allTabQuery->whereYear('created_at', $selectedYear);
                if ($selectedMonth > 0) {
                    $allTabQuery->whereMonth('created_at', $selectedMonth);
                }
                if ($selectedWeek > 0 && $selectedMonth > 0 && isset($weekDateRanges[$selectedWeek])) {
                    $allTabQuery
                        ->whereDay('created_at', '>=', $weekDateRanges[$selectedWeek]['start'])
                        ->whereDay('created_at', '<=', $weekDateRanges[$selectedWeek]['end']);
                }
            }
            $orders = $allTabQuery
                ->orderByRaw("CASE WHEN status IN ('dikirim', 'diproses', 'dikonfirmasi') THEN 1 ELSE 2 END")
                ->orderByDesc('created_at')
                ->limit(60)
                ->get();
        }

        $activeLoansMap = [];
        if (Schema::hasTable('gallon_loans') && $orders->isNotEmpty()) {
            $customerPhones = $orders->pluck('customer_phone')->filter()->map(fn ($p) => Order::normalizePhone($p))->unique();
            if ($customerPhones->isNotEmpty()) {
                $rawLoans = GallonLoan::whereIn('status', ['dipinjam', 'sebagian_kembali'])->get();
                foreach ($rawLoans as $loan) {
                    $norm = Order::normalizePhone($loan->customer_phone);
                    $rem = $loan->remainingQty();
                    if ($rem > 0) {
                        $activeLoansMap[$norm] = ($activeLoansMap[$norm] ?? 0) + $rem;
                    }
                }
            }
        }

        $activeAllDeliveryOrders = Order::query()
            ->where('delivery_method', 'diantar')
            ->whereIn('status', $activeStatuses)
            ->get(['id', 'courier_name']);

        $allPendingDeliveryCount = $activeAllDeliveryOrders->count();
        $unassignedPendingCount = $activeAllDeliveryOrders->filter(function (Order $order): bool {
            $name = trim((string) ($order->courier_name ?? ''));

            return $name === '' || strcasecmp($name, 'Belum ditentukan') === 0;
        })->count();

        $courierPendingCounts = [];
        foreach ($allCouriers as $courierItem) {
            $assignedCount = $activeAllDeliveryOrders->filter(
                fn (Order $order): bool => strcasecmp(trim((string) ($order->courier_name ?? '')), (string) $courierItem->name) === 0
            )->count();
            $courierPendingCounts[$courierItem->name] = $assignedCount + $unassignedPendingCount;
        }

        return view('admin.couriers.mobile', [
            'couriers' => $allCouriers,
            'selectedCourier' => $selectedCourier,
            'tab' => $tab,
            'search' => $search,
            'orders' => $orders,
            'activeLoansMap' => $activeLoansMap,
            'pendingCount' => $pendingCount,
            'pendingGallons' => $pendingGallons,
            'completedTodayCount' => $completedTodayCount,
            'selesaiTabCount' => $hasExplicitPeriod ? $monthlyDeliveredOrdersCount : $completedTodayCount,
            'codCollectedToday' => $codCollectedToday,
            'codPendingTotal' => $codPendingTotal,
            'allPendingDeliveryCount' => $allPendingDeliveryCount,
            'courierPendingCounts' => $courierPendingCounts,
            'selectedMonth' => $selectedMonth,
            'selectedYear' => $selectedYear,
            'selectedWeek' => $selectedWeek,
            'weekDateRanges' => $weekDateRanges,
            'weeklyBreakdown' => $weeklyBreakdown,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'hasCustomDateRange' => $hasCustomDateRange,
            'monthOptions' => $monthOptions,
            'availableYears' => $availableYears,
            'periodLabel' => $periodLabel,
            'monthlyDeliveredOrdersCount' => $monthlyDeliveredOrdersCount,
            'monthlyDeliveredGallons' => $monthlyDeliveredGallons,
            'hasExplicitPeriod' => $hasExplicitPeriod,
        ]);
    }

    /**
     * Selesaikan pengantaran pesanan langsung dari HP Kurir (1-Klik Selesai & Terima COD).
     */
    public function completeDeliveryMobile(Request $request, Order $order): JsonResponse|RedirectResponse
    {
        $oldStatus = (string) $order->status;
        if ($oldStatus === 'dibatalkan') {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => "Pesanan {$order->order_number} sudah dibatalkan."], 422);
            }

            return back()->with('error', "Pesanan {$order->order_number} sudah dibatalkan.");
        }

        $courierName = trim((string) ($request->input('courier_name') ?: $order->courier_name ?: (Auth::user()?->name ?? 'Kurir')));

        $upd = [
            'status' => 'selesai',
        ];

        if (Schema::hasColumn('orders', 'delivered_at') && ! $order->delivered_at) {
            $upd['delivered_at'] = now();
        }
        if (Schema::hasColumn('orders', 'completed_at') && ! $order->completed_at) {
            $upd['completed_at'] = now();
        }
        if (empty($order->courier_name) && ! empty($courierName) && Schema::hasColumn('orders', 'courier_name')) {
            $upd['courier_name'] = $courierName;
        }

        // Bila metode bayar COD, tandai lunas karena kurir menerima pembayaran tunai saat serah galon
        $isCod = $order->payment_method === 'cod';
        if ($isCod && $order->payment_status !== 'lunas') {
            $upd['payment_status'] = 'lunas';
        }

        $order->update($upd);

        if ($oldStatus !== 'selesai') {
            $this->deductStockForCompletedOrder($order);
        }

        $userName = Auth::user()?->name ?? 'Kurir';
        $logNote = "Pengantaran diselesaikan oleh Kurir {$courierName} via Mode Mobile HP.";
        if ($isCod) {
            $logNote .= ' Uang tunai COD Rp '.number_format($order->total, 0, ',', '.').' telah diterima.';
        }

        // Catat Pinjam Galon Kosong jika pelanggan belum tukar galon saat kurir antar
        if ($request->boolean('loan_gallon') && Schema::hasTable('gallon_loans')) {
            $loanQty = (int) $request->input('loan_quantity', 1);
            if ($loanQty <= 0) {
                $loanQty = ($order->qty_isi_ulang > 0 ? (int) $order->qty_isi_ulang : 1);
            }
            GallonLoan::create([
                'customer_id' => $order->customer_id,
                'order_id' => $order->id,
                'customer_name' => $order->customer_name,
                'customer_phone' => $order->customer_phone,
                'quantity_loaned' => $loanQty,
                'quantity_returned' => 0,
                'loan_date' => now()->toDateString(),
                'status' => 'dipinjam',
                'notes' => "Pinjam {$loanQty} galon kosong saat pengantaran pesanan {$order->order_number} oleh {$courierName}",
            ]);

            try {
                $curEmpty = (int) Setting::getValue('stock_empty_gallons', 85);
                Setting::setValue('stock_empty_gallons', max(0, $curEmpty - $loanQty), 'stock');
            } catch (\Throwable) {
            }

            $logNote .= " (Mencatat pinjaman {$loanQty} galon kosong).";
        }

        try {
            if (Schema::hasTable('order_status_histories')) {
                OrderStatusHistory::create([
                    'order_id' => $order->id,
                    'status' => 'selesai',
                    'note' => $logNote,
                    'changed_by' => $userName,
                ]);
            }
        } catch (\Throwable) {
        }

        ActivityLog::record(
            'pengantar',
            'Selesaikan Pengantaran Mobile',
            "Pengantaran {$order->order_number} oleh {$courierName} ditandai selesai (COD diterima)",
            $order->order_number
        );

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Pesanan {$order->order_number} berhasil diselesaikan & COD diterima!",
                'order_number' => $order->order_number,
                'total' => $order->total,
                'is_cod' => $isCod,
            ]);
        }

        return back()->with('success', "Pesanan {$order->order_number} berhasil diselesaikan & uang COD diterima.");
    }

    /**
     * Kurir mencatat penerimaan pengembalian galon pinjaman dari pelanggan di lapangan.
     */
    public function returnLoanMobile(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'customer_phone' => ['required', 'string'],
            'return_qty' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $rawPhone = trim($data['customer_phone']);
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
            return back()->with('error', 'Tidak ditemukan catatan pinjaman galon aktif untuk nomor ini.');
        }

        $rem = (int) $data['return_qty'];
        $actual = 0;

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
            $actual += $qty;
        }

        try {
            $curEmpty = (int) Setting::getValue('stock_empty_gallons', 85);
            Setting::setValue('stock_empty_gallons', $curEmpty + $actual, 'stock');
        } catch (\Throwable) {
        }

        $courierName = Auth::user()?->name ?? 'Kurir';
        ActivityLog::record(
            'stok',
            'Pengembalian Galon Pinjaman Kurir',
            "Kurir {$courierName} menerima pengembalian {$actual} galon kosong dari pelanggan ({$phone})."
        );

        return back()->with('success', "Berhasil mencatat pengembalian {$actual} galon kosong dari pelanggan.");
    }

    /**
     * Simpan / Perbarui Rincian Slip Upah Pengantar Bulanan (Komisi, Tambahan & Potongan).
     */
    public function savePayroll(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'courier_name' => ['required', 'string', 'max:100'],
            'courier_id' => ['nullable', 'integer'],
            'month' => ['required', 'integer', 'between:1,12'],
            'year' => ['required', 'integer', 'min:2020', 'max:2099'],
            'rate_per_gallon' => ['required', 'integer', 'min:0'],
            'total_orders' => ['required', 'integer', 'min:0'],
            'total_gallons' => ['required', 'integer', 'min:0'],
            'working_days' => ['nullable', 'integer', 'min:0', 'max:31'],
            'daily_rate' => ['nullable', 'integer', 'min:0'],
            'new_customers' => ['nullable', 'integer', 'min:0'],
            'new_customer_rate' => ['nullable', 'integer', 'min:0'],
            'kasbon_deduction' => ['nullable', 'integer', 'min:0'],
            'base_wage' => ['nullable', 'integer', 'min:0'],
            'addition_titles' => ['nullable', 'array'],
            'addition_amounts' => ['nullable', 'array'],
            'deduction_titles' => ['nullable', 'array'],
            'deduction_amounts' => ['nullable', 'array'],
            'notes' => ['nullable', 'string', 'max:500'],
            'record_expense' => ['nullable', 'boolean'],
        ]);

        $totalGallons = (int) $data['total_gallons'];
        $ratePerGallon = (int) $data['rate_per_gallon'];
        $baseWage = $totalGallons * $ratePerGallon;

        $additions = [];
        $totalAdditions = 0;

        // 1. Komponen spesifik: Uang Harian & Fee Pelanggan Baru
        if ($request->has('working_days')) {
            $wDays = max(0, (int) ($data['working_days'] ?? 0));
            $dRate = max(0, (int) ($data['daily_rate'] ?? Setting::getValue('courier_daily_allowance', 10000)));
            $dailyTotal = $wDays * $dRate;
            if ($wDays > 0 || $dailyTotal > 0) {
                $additions[] = [
                    'title' => 'Uang Harian ('.$wDays.' hari x Rp '.number_format($dRate, 0, ',', '.').')',
                    'amount' => $dailyTotal,
                ];
                $totalAdditions += $dailyTotal;
            }
        }

        if ($request->has('new_customers')) {
            $nCust = max(0, (int) ($data['new_customers'] ?? 0));
            $nRate = max(0, (int) ($data['new_customer_rate'] ?? Setting::getValue('courier_new_customer_fee', 2000)));
            $newCustTotal = $nCust * $nRate;
            if ($nCust > 0 || $newCustTotal > 0) {
                $additions[] = [
                    'title' => 'Fee Pelanggan Baru ('.$nCust.' pelanggan x Rp '.number_format($nRate, 0, ',', '.').')',
                    'amount' => $newCustTotal,
                ];
                $totalAdditions += $newCustTotal;
            }
        }

        // 2. Tambahan / Bonus opsional
        if (! empty($data['addition_titles']) && is_array($data['addition_titles'])) {
            foreach ($data['addition_titles'] as $i => $title) {
                $title = trim((string) $title);
                $amt = (int) ($data['addition_amounts'][$i] ?? 0);
                if ($title !== '' || $amt > 0) {
                    $additions[] = [
                        'title' => $title !== '' ? $title : 'Bonus Tambahan',
                        'amount' => max(0, $amt),
                    ];
                    $totalAdditions += max(0, $amt);
                }
            }
        }

        $deductions = [];
        $totalDeductions = 0;

        $kasbonDed = max(0, (int) ($data['kasbon_deduction'] ?? 0));
        if ($kasbonDed > 0) {
            $deductions[] = [
                'title' => 'Potongan Kasbon',
                'amount' => $kasbonDed,
            ];
            $totalDeductions += $kasbonDed;
        }

        if (! empty($data['deduction_titles']) && is_array($data['deduction_titles'])) {
            foreach ($data['deduction_titles'] as $i => $title) {
                $title = trim((string) $title);
                $amt = (int) ($data['deduction_amounts'][$i] ?? 0);
                if ($title !== '' || $amt > 0) {
                    $deductions[] = [
                        'title' => $title !== '' ? $title : 'Potongan Lain',
                        'amount' => max(0, $amt),
                    ];
                    $totalDeductions += max(0, $amt);
                }
            }
        }

        $netWage = max(0, $baseWage + $totalAdditions - $totalDeductions);

        $courierId = ! empty($data['courier_id']) ? (int) $data['courier_id'] : null;
        if (! $courierId) {
            $c = Courier::where('name', $data['courier_name'])->first();
            $courierId = $c?->id;
        }

        CourierPayroll::updateOrCreate(
            [
                'courier_name' => $data['courier_name'],
                'month' => (int) $data['month'],
                'year' => (int) $data['year'],
            ],
            [
                'courier_id' => $courierId,
                'rate_per_gallon' => $ratePerGallon,
                'total_orders' => (int) $data['total_orders'],
                'total_gallons' => $totalGallons,
                'base_wage' => $baseWage,
                'additions' => $additions,
                'deductions' => $deductions,
                'total_additions' => $totalAdditions,
                'total_deductions' => $totalDeductions,
                'net_wage' => $netWage,
                'notes' => $data['notes'] ?? null,
                'created_by' => Auth::user()?->name ?? 'Admin',
            ]
        );

        if ($request->boolean('record_expense') && $netWage > 0 && Schema::hasTable('expenses')) {
            $monthLabel = ChartFormatter::monthNames()[(int) $data['month']] ?? (string) $data['month'];
            Expense::create([
                'category' => 'gaji',
                'amount' => $netWage,
                'expense_date' => now()->toDateString(),
                'description' => "Gaji Pengantar {$data['courier_name']} ({$monthLabel} {$data['year']})",
                'payment_method' => 'tunai',
                'created_by' => Auth::user()?->name ?? 'Admin',
            ]);
        }

        ActivityLog::record(
            'keuangan',
            'Penyusunan Slip Upah Pengantar',
            "Menyimpan slip upah pengantar {$data['courier_name']} periode bulan {$data['month']}/{$data['year']} dengan total bersih Rp ".number_format($netWage, 0, ',', '.').'.'
        );

        if ($request->has('print_redirect')) {
            return redirect()->route('admin.couriers.payroll.slip', [
                'courier' => $data['courier_name'],
                'month' => $data['month'],
                'year' => $data['year'],
            ]);
        }

        return back()->with('success', "Slip upah bulan {$data['month']}/{$data['year']} untuk {$data['courier_name']} berhasil disimpan.");
    }

    /**
     * Tampilan Slip Upah Pengantar Siap Cetak (Print Slip).
     */
    public function printSlip(Request $request): View
    {
        $courierName = trim((string) $request->query('courier', ''));
        $month = (int) $request->query('month', now()->month);
        $year = (int) $request->query('year', now()->year);
        $rate = (int) Setting::getValue('courier_wage_per_gallon', 1000);

        $courier = Courier::where('name', $courierName)->first();

        $payroll = Schema::hasTable('courier_payrolls')
            ? CourierPayroll::where('courier_name', $courierName)
                ->where('month', $month)
                ->where('year', $year)
                ->first()
            : null;

        $orders = Order::query()
            ->where('delivery_method', 'diantar')
            ->where('status', 'selesai')
            ->where('courier_name', $courierName)
            ->whereYear('created_at', $year)
            ->whereMonth('created_at', $month)
            ->get();

        $actualGallons = (int) $orders->sum('quantity');
        $actualOrders = $orders->count();
        $dailyAllowanceRate = (int) Setting::getValue('courier_daily_allowance', 10000);
        $newCustomerFeeRate = (int) Setting::getValue('courier_new_customer_fee', 2000);

        $ratePerGallon = $payroll ? (int) $payroll->rate_per_gallon : $rate;
        $totalGallons = $payroll ? (int) $payroll->total_gallons : $actualGallons;
        $totalOrders = $payroll ? (int) $payroll->total_orders : $actualOrders;
        $baseWage = $payroll ? (int) $payroll->base_wage : ($totalGallons * $ratePerGallon);

        if ($payroll) {
            $additions = (array) ($payroll->additions ?? []);
            $deductions = (array) ($payroll->deductions ?? []);
            $totalAdditions = (int) $payroll->total_additions;
            $totalDeductions = (int) $payroll->total_deductions;
            $netWage = (int) $payroll->net_wage;
        } else {
            $workDays = $orders->map(fn (Order $o): string => $o->created_at ? $o->created_at->toDateString() : '')->filter()->unique()->count();
            $dailyTotal = $workDays * $dailyAllowanceRate;
            $additions = [
                ['title' => "Uang Harian ({$workDays} hari x Rp ".number_format($dailyAllowanceRate, 0, ',', '.').')', 'amount' => $dailyTotal],
                ['title' => 'Fee Pelanggan Baru (0 pelanggan x Rp '.number_format($newCustomerFeeRate, 0, ',', '.').')', 'amount' => 0],
            ];
            $deductions = [];
            $totalAdditions = $dailyTotal;
            $totalDeductions = 0;
            $netWage = $baseWage + $totalAdditions;
        }

        $monthNames = ChartFormatter::monthNames();
        $monthName = $monthNames[$month] ?? "Bulan {$month}";

        return view('admin.couriers.payroll_slip', [
            'courier' => $courier,
            'courierName' => $courierName,
            'month' => $month,
            'year' => $year,
            'monthName' => $monthName,
            'payroll' => $payroll,
            'totalGallons' => $totalGallons,
            'totalOrders' => $totalOrders,
            'ratePerGallon' => $ratePerGallon,
            'baseWage' => $baseWage,
            'additions' => $additions,
            'deductions' => $deductions,
            'totalAdditions' => $totalAdditions,
            'totalDeductions' => $totalDeductions,
            'netWage' => $netWage,
            'depotName' => Setting::getValue('business_name', 'TOYA+ Air Minum'),
            'depotAddress' => Setting::getValue('depot_address', 'Jl. Wayu, Tritih, Cilacap'),
            'depotPhone' => Setting::getValue('admin_wa', '0812-0000-0000'),
            'appLogo' => Setting::getValue('app_logo', 'images/logo-toya-transparan.png'),
        ]);
    }

    /**
     * Membuat daftar antaran (manifest pengantaran) dan membuka pesan WhatsApp langsung ke Pengantar (Kurir).
     */
    public function whatsappManifest(Request $request): RedirectResponse
    {
        $courierName = trim((string) $request->query('courier', ''));
        if ($courierName === '') {
            $courierName = (string) (Courier::where('is_active', true)->orderBy('id')->value('name') ?: 'Eko');
        }

        $courier = Courier::where('name', $courierName)->first();
        $date = (string) $request->query('date', now()->toDateString());
        $scope = (string) $request->query('scope', 'pending');

        $query = Order::query()
            ->where('delivery_method', 'diantar')
            ->where('status', '!=', 'dibatalkan');

        if ($request->filled('date')) {
            $query->whereDate('created_at', $date);
        } else {
            $query->whereDate('created_at', now()->toDateString());
        }

        if ($scope === 'pending') {
            $query->whereIn('status', ['menunggu_konfirmasi', 'dikonfirmasi', 'diproses', 'dikirim']);
        }

        if ($courierName !== 'all') {
            $query->where(function ($q) use ($courierName) {
                $q->where('courier_name', $courierName)
                    ->orWhereNull('courier_name');
            });
        }

        $orders = $query->orderBy('id', 'asc')->get();

        if ($orders->isEmpty()) {
            $orders = Order::query()
                ->where('delivery_method', 'diantar')
                ->where('status', '!=', 'dibatalkan')
                ->whereDate('created_at', $date)
                ->orderBy('id', 'asc')
                ->get();
        }

        $totalOrders = $orders->count();
        $totalGallons = (int) $orders->sum('quantity');
        $dateFormatted = Carbon::parse($date)->format('d/m/Y');

        $msg = "🚚 *DAFTAR ANTARAN TOYA+*\n"
            ."📅 Tanggal: {$dateFormatted}\n"
            ."👤 Pengantar: {$courierName}\n"
            ."📦 Total: {$totalOrders} Pesanan ({$totalGallons} Galon)\n"
            ."----------------------------------------\n\n";

        if ($orders->isEmpty()) {
            $msg .= "Belum ada pesanan antaran yang dijadwalkan untuk hari ini.\n";
        } else {
            foreach ($orders as $i => $ord) {
                $num = $i + 1;
                $custCode = $ord->customer?->customer_code ?: ($ord->customer_code ?: 'CU-'.$ord->customer_id);
                $custName = $ord->customer_name ?: 'Pelanggan';
                $address = $ord->address ?: ($ord->delivery_address ?: ($ord->service_area ?: 'Alamat belum diisi'));
                $qty = (int) $ord->quantity;
                $prod = match ($ord->product_type) {
                    'galon_baru' => "Beli Kemasan × {$qty}",
                    'campuran' => "Campuran × {$qty}",
                    default => "Isi Ulang × {$qty}",
                };

                $unpaid = (int) $ord->remainingReceivable();
                $payInfo = $unpaid > 0
                    ? '⚠️ Tagih COD: Rp '.number_format($unpaid, 0, ',', '.').' (Belum Lunas)'
                    : '✅ Sudah Lunas ('.strtoupper((string) $ord->payment_method).')';

                $custPhone = $ord->customer_phone && ! preg_match('/^WALKIN-/i', $ord->customer_phone)
                    ? " (HP: {$ord->customer_phone})"
                    : '';

                $msg .= "{$num}. *{$custName}* [{$custCode}]{$custPhone}\n"
                    ."   📍 {$address}\n"
                    ."   💧 {$prod}\n"
                    ."   💰 {$payInfo}\n\n";
            }
        }

        $msg .= "----------------------------------------\n"
            ."Semangat bertugas dan berhati-hati di jalan ya Pak {$courierName}! 💦🙏";

        $cleanPhone = null;
        if ($courier && $courier->phone) {
            $digits = preg_replace('/[^0-9]/', '', (string) $courier->phone);
            if (str_starts_with($digits, '0')) {
                $digits = '62'.substr($digits, 1);
            }
            if (strlen($digits) >= 9) {
                $cleanPhone = $digits;
            }
        }

        $waUrl = $cleanPhone
            ? "https://wa.me/{$cleanPhone}?text=".rawurlencode($msg)
            : 'https://wa.me/?text='.rawurlencode($msg);

        return redirect()->away($waUrl);
    }

    /**
     * Membentuk daftar minggu kalender (Minggu–Sabtu) sesuai tanggal nyata di bulan terpilih.
     *
     * @return array<int, array{label: string, short: string, range: string, compact: string, start: int, end: int}>
     */
    private function buildCalendarWeeksForMonth(int $year, int $month): array
    {
        $firstDay = Carbon::create($year, $month, 1)->startOfDay();
        $daysInMonth = (int) $firstDay->daysInMonth;
        $weeks = [];
        $weekNum = 1;
        $startDay = 1;

        while ($startDay <= $daysInMonth) {
            $dayOfWeek = (int) Carbon::create($year, $month, $startDay)->dayOfWeek;
            $endDay = min($daysInMonth, $startDay + (6 - $dayOfWeek));
            $rangeText = $startDay === $endDay ? 'Tgl '.$startDay : 'Tgl '.$startDay.'–'.$endDay;
            $compactText = $startDay === $endDay ? (string) $startDay : $startDay.'–'.$endDay;

            $weeks[$weekNum] = [
                'label' => 'Minggu '.$weekNum.' ('.$rangeText.')',
                'short' => 'M'.$weekNum,
                'range' => $rangeText,
                'compact' => $compactText,
                'start' => $startDay,
                'end' => $endDay,
            ];

            $startDay = $endDay + 1;
            $weekNum++;
        }

        return $weeks;
    }

    /**
     * Menentukan indeks minggu kalender (1..N) untuk sebuah tanggal.
     *
     * @param  array<int, array{start: int, end: int}>  $weekDateRanges
     */
    private function resolveCalendarWeekBucket(Carbon $date, array $weekDateRanges): int
    {
        $day = (int) $date->day;
        foreach ($weekDateRanges as $weekNum => $range) {
            if ($day >= $range['start'] && $day <= $range['end']) {
                return (int) $weekNum;
            }
        }

        return (int) (array_key_last($weekDateRanges) ?? 1);
    }

    /**
     * Menormalisasi input filter rentang tanggal (date_from & date_to).
     *
     * @return array{date_from: string, date_to: string, start: ?Carbon, end: ?Carbon, active: bool, label: string}
     */
    private function normalizeDateRangeFilter(mixed $rawFrom, mixed $rawTo): array
    {
        $parseDate = static function (mixed $val): ?Carbon {
            $str = trim((string) $val);
            if ($str === '' || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $str)) {
                return null;
            }
            try {
                $dt = Carbon::createFromFormat('Y-m-d', $str);

                return $dt ? $dt->startOfDay() : null;
            } catch (\Throwable) {
                return null;
            }
        };

        $fromCarbon = $parseDate($rawFrom);
        $toCarbon = $parseDate($rawTo);

        if ($fromCarbon && $toCarbon && $fromCarbon->gt($toCarbon)) {
            [$fromCarbon, $toCarbon] = [$toCarbon, $fromCarbon];
        }

        $active = $fromCarbon !== null || $toCarbon !== null;
        $start = $fromCarbon ? $fromCarbon->copy()->startOfDay() : null;
        $end = $toCarbon ? $toCarbon->copy()->endOfDay() : null;

        $shortMonths = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];
        $fmtDate = static function (Carbon $c) use ($shortMonths): string {
            $mShort = $shortMonths[(int) $c->month] ?? $c->format('M');

            return $c->day.' '.$mShort.' '.$c->year;
        };

        $label = '';
        if ($fromCarbon && $toCarbon) {
            $label = $fromCarbon->isSameDay($toCarbon)
                ? $fmtDate($fromCarbon)
                : $fmtDate($fromCarbon).' – '.$fmtDate($toCarbon);
        } elseif ($fromCarbon) {
            $label = 'Mulai '.$fmtDate($fromCarbon);
        } elseif ($toCarbon) {
            $label = 'S.d. '.$fmtDate($toCarbon);
        }

        return [
            'date_from' => $fromCarbon ? $fromCarbon->toDateString() : '',
            'date_to' => $toCarbon ? $toCarbon->toDateString() : '',
            'start' => $start,
            'end' => $end,
            'active' => $active,
            'label' => $label,
        ];
    }
}
