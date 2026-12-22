@extends('admin.layout')

@php
    $courierHeaderTitle = ($selectedCourier !== '' && $selectedCourier !== 'all')
        ? $selectedCourier
        : 'Pengantar';
@endphp

@section('title', $courierHeaderTitle.' — MODE KURIR HP')

@section('content')
<style>
    .cm-wrap {
        --cm-blue: #087bd0;
        --cm-blue-dark: #0369a1;
        --cm-blue-light: #e0f2fe;
        --cm-navy: #0f172a;
        --cm-border: #cbd5e1;
        --cm-green: #16a34a;
        --cm-green-dark: #15803d;
        --cm-green-light: #dcfce7;
        --cm-orange: #ea580c;
        --cm-text-dark: #1e293b;
        --cm-text-muted: #64748b;
        max-width: 680px;
        margin: 0 auto;
    }
    .cm-page-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 14px;
    }
    .cm-heading {
        font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
        font-size: 21px;
        font-weight: 700;
        color: var(--cm-navy);
        letter-spacing: -0.35px;
        line-height: 1.25;
        margin: 0;
    }
    .cm-subtitle {
        font-size: 12.5px;
        color: var(--cm-text-muted);
        margin-top: 2px;
    }
    .cm-admin-mode-link {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 12.5px;
        font-weight: 700;
        color: #1d6fe8;
        background: #ffffff;
        border: 1px solid #bfdbfe;
        padding: 8px 14px;
        border-radius: 10px;
        text-decoration: none;
        white-space: nowrap;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        transition: all 0.15s ease;
    }
    .cm-admin-mode-link:hover {
        background: #eff6ff;
        border-color: #93c5fd;
    }

    /* Courier Horizontal Pills */
    .cm-wrap .courier-bar {
        margin-bottom: 14px;
    }
    .cm-wrap .courier-bar-label {
        font-size: 11.5px;
        font-weight: 700;
        color: var(--cm-text-muted);
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 6px;
    }
    .cm-wrap .courier-pills {
        display: flex;
        gap: 8px;
        overflow-x: auto;
        padding-bottom: 4px;
        scrollbar-width: none;
    }
    .cm-wrap .courier-pills::-webkit-scrollbar { display: none; }
    .cm-wrap .pill-item {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 7px 14px;
        border-radius: 24px;
        font-size: 12.5px;
        font-weight: 700;
        text-decoration: none;
        white-space: nowrap;
        background: #ffffff;
        color: var(--cm-text-dark);
        border: 1.5px solid var(--cm-border);
        transition: all 0.15s;
    }
    .cm-wrap .pill-item.active {
        background: var(--cm-blue);
        color: #ffffff;
        border-color: var(--cm-blue-dark);
        box-shadow: 0 2px 8px rgba(8,123,208,0.22);
    }
    .cm-wrap .pill-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 18px;
        height: 18px;
        padding: 0 5px;
        border-radius: 999px;
        font-size: 10.5px;
        font-weight: 800;
        background: #0284c7;
        color: #ffffff;
        line-height: 1;
    }
    .cm-wrap .pill-item.active .pill-badge {
        background: #ffffff;
        color: var(--cm-blue-dark);
    }

    /* Filter Periode Bulanan, Mingguan, Tanggal & Rekap Galon Antar */
    .cm-period-bar {
        display: flex;
        flex-direction: column;
        gap: 10px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 12px;
        margin-bottom: 12px;
    }
    .cm-period-selects {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 6px;
        width: 100%;
    }
    .cm-period-selects.no-week {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .cm-period-select {
        width: 100%;
        min-width: 0;
        height: 36px;
        padding: 0 8px;
        background: #f8fafc;
        border: 1px solid #cbd5e1;
        border-radius: 9px;
        font-family: inherit;
        font-size: 12.5px;
        font-weight: 600;
        color: var(--cm-navy);
        cursor: pointer;
    }
    .cm-period-select:focus,
    .cm-date-input:focus {
        outline: none;
        border-color: var(--cm-blue);
    }
    .cm-date-box {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 6px 8px;
        align-items: end;
        padding-top: 8px;
        border-top: 1px dashed #e2e8f0;
    }
    .cm-date-field {
        display: flex;
        flex-direction: column;
        gap: 3px;
        min-width: 0;
    }
    .cm-date-field label {
        font-size: 10.5px;
        font-weight: 700;
        color: var(--cm-text-muted);
    }
    .cm-date-input {
        width: 100%;
        min-width: 0;
        height: 36px;
        padding: 0 8px;
        background: #f8fafc;
        border: 1px solid #cbd5e1;
        border-radius: 9px;
        font-family: inherit;
        font-size: 12px;
        font-weight: 600;
        color: var(--cm-navy);
    }
    .cm-date-actions {
        grid-column: 1 / -1;
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .cm-date-btn {
        flex: 1;
        height: 36px;
        padding: 0 12px;
        background: var(--cm-blue);
        color: #ffffff;
        border: none;
        border-radius: 9px;
        font-family: inherit;
        font-size: 12.5px;
        font-weight: 700;
        cursor: pointer;
    }
    .cm-date-reset {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        height: 36px;
        padding: 0 12px;
        background: #ffffff;
        color: #475569;
        border: 1px solid #cbd5e1;
        border-radius: 9px;
        font-size: 12px;
        font-weight: 600;
        text-decoration: none;
    }
    .cm-period-stat {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        flex-wrap: wrap;
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        color: #1d4ed8;
        border-radius: 10px;
        padding: 8px 12px;
        font-size: 12.5px;
        font-weight: 600;
    }
    .cm-period-stat strong {
        font-weight: 800;
        color: #1e3a8a;
    }
    .cm-weekly-wrap {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }
    .cm-weekly-title {
        font-size: 11px;
        font-weight: 700;
        color: var(--cm-text-muted);
    }
    .cm-weekly-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(92px, 1fr));
        gap: 6px;
    }
    .cm-week-card {
        display: flex;
        flex-direction: column;
        gap: 1px;
        padding: 7px 9px;
        border-radius: 9px;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        color: #334155;
        text-decoration: none;
    }
    .cm-week-card.active {
        background: #eff6ff;
        border-color: #1d6fe8;
        color: #1d4ed8;
    }
    .cm-week-card-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-size: 10.5px;
        font-weight: 600;
        color: #64748b;
    }
    .cm-week-card.active .cm-week-card-top {
        color: #1d6fe8;
    }
    .cm-week-card-val {
        font-size: 12.5px;
        font-weight: 800;
        color: var(--cm-navy);
    }
    .cm-week-card.active .cm-week-card-val {
        color: #1d4ed8;
    }

    /* Summary Badges (KPI Ringkas) */
    .cm-wrap .summary-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 8px;
        margin-bottom: 14px;
    }
    .cm-wrap .stat-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 10px 8px;
        text-align: center;
    }
    .cm-wrap .stat-val {
        font-size: 17px;
        font-weight: 800;
        line-height: 1.2;
        color: var(--cm-navy);
    }
    .cm-wrap .stat-val.blue { color: var(--cm-blue); }
    .cm-wrap .stat-val.green { color: var(--cm-green); }
    .cm-wrap .stat-val.orange { color: var(--cm-orange); }
    .cm-wrap .stat-lbl {
        font-size: 10px;
        font-weight: 700;
        color: var(--cm-text-muted);
        text-transform: uppercase;
        letter-spacing: 0.4px;
        margin-top: 2px;
    }

    /* Tab Switcher */
    .cm-wrap .tab-bar {
        display: flex;
        background: #e2e8f0;
        padding: 3px;
        border-radius: 10px;
        margin-bottom: 12px;
    }
    .cm-wrap .tab-btn {
        flex: 1;
        text-align: center;
        padding: 8px 6px;
        font-size: 12.5px;
        font-weight: 700;
        border-radius: 8px;
        text-decoration: none;
        color: var(--cm-text-muted);
        transition: all 0.15s;
    }
    .cm-wrap .tab-btn.active {
        background: #ffffff;
        color: var(--cm-blue-dark);
        box-shadow: 0 2px 6px rgba(0,0,0,0.06);
    }

    /* Search input */
    .cm-wrap .search-box {
        margin-bottom: 14px;
    }
    .cm-wrap .search-box input {
        width: 100%;
        height: 40px;
        padding: 8px 14px;
        border-radius: 10px;
        border: 1px solid var(--cm-border);
        background: #ffffff;
        font-family: inherit;
        font-size: 13px;
        outline: none;
    }
    .cm-wrap .search-box input:focus {
        border-color: var(--cm-blue);
    }

    /* Delivery Card */
    .cm-wrap .delivery-card {
        background: #ffffff;
        border-radius: 14px;
        border: 1px solid #e2e8f0;
        margin-bottom: 14px;
        padding: 15px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.03);
        position: relative;
    }
    .cm-wrap .delivery-card.status-active {
        border-left: 5px solid var(--cm-blue);
    }
    .cm-wrap .delivery-card.status-done {
        border-left: 5px solid var(--cm-green);
        background: #fafdfb;
    }
    .cm-wrap .card-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 10px;
        gap: 8px;
    }
    .cm-wrap .card-seq-num {
        font-size: 13px;
        font-weight: 800;
        color: var(--cm-blue-dark);
    }
    .cm-wrap .badge-status {
        font-size: 10.5px;
        font-weight: 700;
        padding: 3px 8px;
        border-radius: 12px;
        text-transform: uppercase;
    }
    .cm-wrap .badge-status.dikirim { background: #dbeafe; color: #1e40af; }
    .cm-wrap .badge-status.diproses { background: #fef3c7; color: #92400e; }
    .cm-wrap .badge-status.dikonfirmasi { background: #e0f2fe; color: #0369a1; }
    .cm-wrap .badge-status.selesai { background: var(--cm-green-light); color: var(--cm-green-dark); }

    .cm-wrap .customer-name {
        font-size: 16.5px;
        font-weight: 800;
        color: var(--cm-navy);
        margin-bottom: 4px;
    }
    .cm-wrap .customer-phone {
        font-size: 12px;
        color: var(--cm-text-muted);
        margin-bottom: 10px;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    /* Alamat Highlight */
    .cm-wrap .address-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 10px 12px;
        margin-bottom: 10px;
    }
    .cm-wrap .address-text {
        font-size: 13.5px;
        font-weight: 600;
        color: #0f172a;
        line-height: 1.45;
        margin-bottom: 4px;
    }
    .cm-wrap .landmark-badge {
        display: inline-block;
        background: #fef08a;
        color: #713f12;
        font-size: 11.5px;
        font-weight: 700;
        padding: 2px 8px;
        border-radius: 6px;
        margin-top: 4px;
    }
    .cm-wrap .order-notes {
        font-size: 12px;
        color: #b45309;
        background: #fef3c7;
        padding: 4px 8px;
        border-radius: 6px;
        margin-top: 6px;
        font-style: italic;
    }

    /* Payload / Galon */
    .cm-wrap .payload-box {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 8px 10px;
        background: #eff6ff;
        border-radius: 8px;
        margin-bottom: 10px;
        font-size: 13px;
    }
    .cm-wrap .payload-qty {
        font-weight: 800;
        color: var(--cm-blue-dark);
    }
    .cm-wrap .payload-tukar {
        font-size: 11px;
        font-weight: 700;
        color: #b91c1c;
        background: #fee2e2;
        padding: 2px 6px;
        border-radius: 4px;
    }

    /* Payment Tag */
    .cm-wrap .payment-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 9px 12px;
        border-radius: 8px;
        margin-bottom: 12px;
        font-size: 13px;
    }
    .cm-wrap .payment-row.is-cod {
        background: #fef2f2;
        border: 1.5px solid #fca5a5;
        color: #991b1b;
    }
    .cm-wrap .payment-row.is-paid {
        background: #f0fdf4;
        border: 1px solid #bbf7d0;
        color: #166534;
    }
    .cm-wrap .payment-amount {
        font-size: 15px;
        font-weight: 800;
    }

    /* Card Action Buttons */
    .cm-wrap .actions-two {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 8px;
        margin-bottom: 8px;
    }
    .cm-wrap .btn-sub-action {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        min-height: 44px;
        padding: 8px 10px;
        border-radius: 10px;
        font-size: 12.5px;
        font-weight: 700;
        text-decoration: none;
        cursor: pointer;
        border: none;
        touch-action: manipulation;
    }
    .cm-wrap .btn-sub-maps {
        background: #0284c7;
        color: #ffffff;
        box-shadow: 0 2px 6px rgba(2,132,199,0.22);
    }
    .cm-wrap .btn-sub-wa {
        background: #16a34a;
        color: #ffffff;
        box-shadow: 0 2px 6px rgba(22,163,74,0.22);
    }

    /* Tombol Mulai Antar (Dikirim) Full Width */
    .cm-wrap .btn-ship-full {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        width: 100%;
        min-height: 46px;
        background: #1d6fe8;
        color: #ffffff;
        border: none;
        border-radius: 12px;
        font-family: inherit;
        font-size: 14px;
        font-weight: 800;
        cursor: pointer;
        box-shadow: 0 3px 10px rgba(29, 111, 232, 0.25);
        touch-action: manipulation;
        margin-bottom: 10px;
    }
    .cm-wrap .btn-ship-full:active {
        transform: scale(0.98);
        background: #1558c0;
    }

    /* Tombol Selesai Diantar Full Width */
    .cm-wrap .btn-complete-full {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        width: 100%;
        min-height: 48px;
        background: #16a34a;
        color: #ffffff;
        border: none;
        border-radius: 12px;
        font-family: inherit;
        font-size: 14px;
        font-weight: 800;
        cursor: pointer;
        box-shadow: 0 4px 12px rgba(22,163,74,0.28);
        touch-action: manipulation;
    }
    .cm-wrap .btn-complete-full:active {
        transform: scale(0.98);
        background: #15803d;
    }
    .cm-wrap .badge-done-banner {
        text-align: center;
        padding: 10px;
        background: #dcfce7;
        color: #166534;
        font-size: 13px;
        font-weight: 700;
        border-radius: 10px;
        border: 1px solid #86efac;
    }

    /* Empty State */
    .cm-wrap .empty-state {
        text-align: center;
        padding: 36px 20px;
        background: #ffffff;
        border: 1px dashed var(--cm-border);
        border-radius: 14px;
        margin-top: 8px;
    }
    .cm-wrap .empty-icon {
        font-size: 36px;
        margin-bottom: 8px;
    }
    .cm-wrap .empty-title {
        font-size: 15px;
        font-weight: 800;
        color: var(--cm-navy);
        margin-bottom: 4px;
    }
    .cm-wrap .empty-text {
        font-size: 13px;
        color: var(--cm-text-muted);
        line-height: 1.5;
    }
</style>

<div class="cm-wrap">
    <div class="cm-page-header">
        <div>
            <h1 class="cm-heading">{{ $courierHeaderTitle }}</h1>
            <div class="cm-subtitle">MODE KURIR HP &middot; Antrean &amp; Pengantaran Galon</div>
        </div>
        @if(auth()->user() && ! (method_exists(auth()->user(), 'isStaff') && auth()->user()->isStaff()))
            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                @if($selectedCourier !== '' && $selectedCourier !== 'all')
                    <a href="{{ route('admin.couriers.mobile', array_merge(request()->query(), ['courier' => 'all'])) }}" class="cm-admin-mode-link">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M19 12H5"></path>
                            <path d="m12 19-7-7 7-7"></path>
                        </svg>
                        <span>Kembali ke Semua Kurir</span>
                    </a>
                @endif
                <a href="{{ route('admin.couriers.index') }}" class="cm-admin-mode-link">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M19 12H5"></path>
                        <path d="m12 19-7-7 7-7"></path>
                    </svg>
                    <span>Kembali ke Tampilan Admin</span>
                </a>
            </div>
        @endif
    </div>

        @if($selectedCourier === '' || $selectedCourier === 'all')
        <!-- Filter Pilih Kurir (Horizontal Pills) -->
        <div class="courier-bar">
            <div class="courier-bar-label">Pilih Pengantar:</div>
            <div class="courier-pills">
                <a href="{{ route('admin.couriers.mobile', array_merge(request()->query(), ['courier' => 'all'])) }}" 
                   class="pill-item {{ ($selectedCourier === '' || $selectedCourier === 'all') ? 'active' : '' }}">
                   <span>Semua Kurir</span>
                   @if(($allPendingDeliveryCount ?? 0) > 0)
                       <span class="pill-badge">{{ $allPendingDeliveryCount }}</span>
                   @endif
                </a>
                @foreach($couriers as $c)
                    @php
                        $cPendingCount = (int) ($courierPendingCounts[$c->name] ?? 0);
                    @endphp
                    <a href="{{ route('admin.couriers.mobile', array_merge(request()->query(), ['courier' => $c->name])) }}" 
                       class="pill-item {{ (strcasecmp($selectedCourier, $c->name) === 0) ? 'active' : '' }}">
                       <span>{{ $c->name }}</span>
                       @if($cPendingCount > 0)
                           <span class="pill-badge">{{ $cPendingCount }}</span>
                       @endif
                    </a>
                @endforeach
            </div>
        </div>
        @endif

        <!-- Filter Periode Bulanan, Mingguan, Tanggal & Rekap Antar Galon -->
        @php
            $cmSelectedWeek = $selectedWeek ?? 0;
            $cmWeekDateRanges = $weekDateRanges ?? [];
            $cmWeeklyBreakdown = $weeklyBreakdown ?? [];
            $cmDateFrom = $dateFrom ?? '';
            $cmDateTo = $dateTo ?? '';
            $cmHasCustomDate = $hasCustomDateRange ?? false;
        @endphp
        <div class="cm-period-bar">
            <form method="GET" action="{{ route('admin.couriers.mobile') }}" style="display:flex;flex-direction:column;gap:8px;margin:0;">
                @if(request('courier')) <input type="hidden" name="courier" value="{{ request('courier') }}"> @endif
                @if(request('tab')) <input type="hidden" name="tab" value="{{ request('tab') }}"> @endif
                @if($search !== '') <input type="hidden" name="q" value="{{ $search }}"> @endif

                <div class="cm-period-selects {{ ($selectedMonth > 0 && ! $cmHasCustomDate && ! empty($cmWeekDateRanges)) ? '' : 'no-week' }}">
                    <select name="month" class="cm-period-select" aria-label="Pilih bulan" onchange="var f=this.form;if(f.date_from)f.date_from.value='';if(f.date_to)f.date_to.value='';f.submit();">
                        <option value="0" {{ $selectedMonth === 0 ? 'selected' : '' }}>Semua Bulan</option>
                        @foreach($monthOptions as $mNum => $mName)
                            <option value="{{ $mNum }}" {{ $selectedMonth === $mNum ? 'selected' : '' }}>{{ $mName }}</option>
                        @endforeach
                    </select>
                    <select name="year" class="cm-period-select" aria-label="Pilih tahun" onchange="var f=this.form;if(f.date_from)f.date_from.value='';if(f.date_to)f.date_to.value='';f.submit();">
                        @foreach($availableYears as $yr)
                            <option value="{{ $yr }}" {{ $selectedYear === $yr ? 'selected' : '' }}>{{ $yr }}</option>
                        @endforeach
                    </select>
                    @if($selectedMonth > 0 && ! $cmHasCustomDate && ! empty($cmWeekDateRanges))
                        <select name="week" class="cm-period-select" aria-label="Pilih minggu" onchange="var f=this.form;if(f.date_from)f.date_from.value='';if(f.date_to)f.date_to.value='';f.submit();">
                            <option value="0" {{ $cmSelectedWeek === 0 ? 'selected' : '' }}>Semua Minggu</option>
                            @foreach($cmWeekDateRanges as $wNum => $wInfo)
                                <option value="{{ $wNum }}" {{ $cmSelectedWeek === (int) $wNum ? 'selected' : '' }}>{{ $wInfo['short'] }} ({{ $wInfo['compact'] ?? $wInfo['range'] }})</option>
                            @endforeach
                        </select>
                    @endif
                </div>

                <div class="cm-date-box">
                    <div class="cm-date-field">
                        <label for="cmDateFrom">Dari Tanggal</label>
                        <input id="cmDateFrom" type="date" name="date_from" value="{{ $cmDateFrom }}" class="cm-date-input">
                    </div>
                    <div class="cm-date-field">
                        <label for="cmDateTo">Sampai Tanggal</label>
                        <input id="cmDateTo" type="date" name="date_to" value="{{ $cmDateTo }}" class="cm-date-input">
                    </div>
                    <div class="cm-date-actions">
                        <button type="submit" class="cm-date-btn">Cari Tanggal</button>
                        @if($cmHasCustomDate)
                            <a href="{{ route('admin.couriers.mobile', array_filter(['courier' => request('courier'), 'tab' => request('tab'), 'q' => $search !== '' ? $search : null, 'month' => $selectedMonth, 'year' => $selectedYear])) }}" class="cm-date-reset">Reset</a>
                        @endif
                    </div>
                </div>
            </form>

            <div class="cm-period-stat">
                <span>Antar {{ $periodLabel }}:</span>
                <span><strong>{{ number_format($monthlyDeliveredGallons, 0, ',', '.') }} galon</strong> ({{ number_format($monthlyDeliveredOrdersCount, 0, ',', '.') }} pesanan)</span>
            </div>

            @if($selectedMonth > 0 && ! $cmHasCustomDate && ! empty($cmWeekDateRanges))
                <div class="cm-weekly-wrap">
                    <div class="cm-weekly-title">Rekap per Minggu (ketuk untuk filter):</div>
                    <div class="cm-weekly-grid">
                        @foreach($cmWeekDateRanges as $wNum => $wInfo)
                            @php
                                $wGal = (int) ($cmWeeklyBreakdown[$wNum]['gallons'] ?? 0);
                                $isActW = $cmSelectedWeek === (int) $wNum;
                                $cmWQuery = array_merge(request()->query(), ['month' => $selectedMonth, 'year' => $selectedYear, 'week' => $isActW ? 0 : $wNum]);
                                unset($cmWQuery['date_from'], $cmWQuery['date_to']);
                            @endphp
                            <a href="{{ route('admin.couriers.mobile', $cmWQuery) }}" class="cm-week-card {{ $isActW ? 'active' : '' }}" title="{{ $wInfo['label'] }}">
                                <div class="cm-week-card-top">
                                    <span>Minggu {{ $wNum }}</span>
                                    <span>{{ $wInfo['compact'] ?? $wInfo['range'] }}</span>
                                </div>
                                <div class="cm-week-card-val">{{ number_format($wGal, 0, ',', '.') }} galon</div>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <!-- Summary KPI Ringkas -->
        <div class="summary-grid">
            <div class="stat-card">
                <div class="stat-val blue">{{ $pendingCount }}</div>
                <div class="stat-lbl">Antrean</div>
            </div>
            <div class="stat-card">
                <div class="stat-val orange">{{ $pendingGallons }}</div>
                <div class="stat-lbl">Galon Antar</div>
            </div>
            <div class="stat-card">
                <div class="stat-val green">Rp {{ number_format($codCollectedToday, 0, ',', '.') }}</div>
                <div class="stat-lbl">COD Masuk</div>
            </div>
        </div>

        <!-- Tab Antrean vs Selesai -->
        <div class="tab-bar">
            <a href="{{ route('admin.couriers.mobile', array_merge(request()->query(), ['tab' => 'antrean'])) }}" 
               class="tab-btn {{ $tab === 'antrean' ? 'active' : '' }}">
               Antrean ({{ $pendingCount }})
            </a>
            <a href="{{ route('admin.couriers.mobile', array_merge(request()->query(), ['tab' => 'selesai'])) }}" 
               class="tab-btn {{ $tab === 'selesai' ? 'active' : '' }}">
               Selesai ({{ $selesaiTabCount ?? $completedTodayCount }})
            </a>
            <a href="{{ route('admin.couriers.mobile', array_merge(request()->query(), ['tab' => 'semua'])) }}" 
               class="tab-btn {{ $tab === 'semua' ? 'active' : '' }}">
               Semua
            </a>
        </div>

        <!-- Search Input -->
        <form method="GET" action="{{ route('admin.couriers.mobile') }}" class="search-box">
            @if(request('courier')) <input type="hidden" name="courier" value="{{ request('courier') }}"> @endif
            @if(request('tab')) <input type="hidden" name="tab" value="{{ request('tab') }}"> @endif
            @if($hasExplicitPeriod)
                <input type="hidden" name="month" value="{{ $selectedMonth }}">
                <input type="hidden" name="year" value="{{ $selectedYear }}">
                @if(($selectedWeek ?? 0) > 0)<input type="hidden" name="week" value="{{ $selectedWeek }}">@endif
                @if(($dateFrom ?? '') !== '')<input type="hidden" name="date_from" value="{{ $dateFrom }}">@endif
                @if(($dateTo ?? '') !== '')<input type="hidden" name="date_to" value="{{ $dateTo }}">@endif
            @endif
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama pelanggan atau alamat..." onchange="this.form.submit()">
        </form>

        <!-- Daftar Kartu Pengantaran -->
        @forelse($orders as $order)
            @php
                $isDone = $order->status === 'selesai';
                $isCod = $order->payment_method === 'cod';
                $courierDisplayName = $selectedCourier ?: ($order->courier_name ?: (Auth::user()?->name ?? 'Kurir'));
                
                // URL Google Maps Cerdas
                $mapsUrl = $order->maps_link ?: ('https://www.google.com/maps/search/?api=1&query=' . urlencode(trim(($order->service_area ? '['.$order->service_area.'] ' : '') . $order->address . ($order->landmark ? ' (dekat '.$order->landmark.')' : '') . ', Cilacap')));
                
                // Pesan WhatsApp Cerdas
                $custPhone = \App\Models\Order::normalizePhone($order->customer_phone);
                $waMsg = "Halo Kak {$order->customer_name}, saya {$courierDisplayName} kurir dari Depot TOYA+. Saya sedang dalam perjalanan mengantarkan pesanan air galon ({$order->quantity} galon) ke alamat: {$order->address}. " . ($order->qty_isi_ulang > 0 ? "Mohon disiapkan {$order->qty_isi_ulang} galon kosong ya Kak. " : "") . ($isCod ? "Total tagihan COD: Rp " . number_format($order->total, 0, ',', '.') . ". " : "Status pesanan sudah Lunas. ") . "Terima kasih!";
                $waChatUrl = "https://wa.me/{$custPhone}?text=" . urlencode($waMsg);
            @endphp

            <div class="delivery-card {{ $isDone ? 'status-done' : 'status-active' }}" id="order-card-{{ $order->id }}">
                <div class="card-top">
                    <span class="card-seq-num">#{{ $loop->iteration }} • {{ $order->order_number }}</span>
                    <span class="badge-status {{ $order->status }}">
                        {{ $isDone ? 'SELESAI' : ($order->status === 'dikirim' ? 'SEDANG DIANTAR' : 'SIAP DIANTAR') }}
                    </span>
                </div>

                <div class="customer-name">{{ $order->customer_name }}</div>
                <div class="customer-phone">
                    <span>{{ $order->customer_phone }}</span>
                    @if($order->courier_name)
                        <span>• Kurir: <strong>{{ $order->courier_name }}</strong></span>
                    @endif
                </div>

                @php
                    $normPhone = \App\Models\Order::normalizePhone($order->customer_phone);
                    $activeLoanCount = $activeLoansMap[$normPhone] ?? 0;
                @endphp

                @if($activeLoanCount > 0)
                    <div style="background:#fffbeb;border:1.5px solid #f59e0b;color:#92400e;border-radius:10px;padding:9px 12px;margin-bottom:10px;display:flex;align-items:center;justify-content:space-between;gap:8px;">
                        <div style="display:flex;align-items:center;gap:6px;font-size:12.5px;font-weight:700;">
                            <span>Pelanggan meminjam {{ $activeLoanCount }} galon kosong!</span>
                        </div>
                        @if(!$isDone)
                            <button type="button" onclick="openCourierReturnModal('{{ $order->customer_name }}', '{{ $normPhone }}', {{ $activeLoanCount }})" style="background:#d97706;color:#ffffff;border:none;padding:5px 10px;border-radius:6px;font-size:11.5px;font-weight:700;cursor:pointer;white-space:nowrap;">
                                Diterima
                            </button>
                        @endif
                    </div>
                @endif

                <!-- Box Alamat & Patokan -->
                <div class="address-box">
                    <div class="address-text">
                        {{ $order->address }}
                        @if($order->service_area)
                            <span style="color:var(--blue-dark);font-weight:700;">({{ $order->service_area }})</span>
                        @endif
                    </div>
                    @if($order->landmark)
                        <div class="landmark-badge">Patokan: {{ $order->landmark }}</div>
                    @endif
                    @if($order->notes)
                        <div class="order-notes">Catatan: {{ $order->notes }}</div>
                    @endif
                </div>

                <!-- Box Muatan Galon -->
                <div class="payload-box">
                    <span class="payload-qty">
                        {{ $order->quantity }} Galon Total
                        <span style="font-size:11.5px;font-weight:500;color:#475569;">
                            ({{ $order->qty_isi_ulang }} Isi Ulang{{ $order->qty_galon_baru > 0 ? ', ' . $order->qty_galon_baru . ' Baru' : '' }})
                        </span>
                    </span>
                    @if($order->qty_isi_ulang > 0)
                        <span class="payload-tukar">Ambil {{ $order->qty_isi_ulang }} Kosong</span>
                    @endif
                </div>

                <!-- Tagihan & Metode Pembayaran -->
                @if($isCod)
                    <div class="payment-row is-cod">
                        <div>
                            <div style="font-weight:700;">COD (Bayar di Tempat)</div>
                            <div style="font-size:11px;">
                                {{ $order->payment_status === 'lunas' ? 'Sudah Lunas' : 'Wajib Tagih Tunai ke Pelanggan' }}
                            </div>
                        </div>
                        <div class="payment-amount">
                            Rp {{ number_format($order->total, 0, ',', '.') }}
                        </div>
                    </div>
                @else
                    <div class="payment-row is-paid">
                        <div>
                            <div style="font-weight:700;">{{ strtoupper($order->payment_method) }} (LUNAS)</div>
                            <div style="font-size:11px;">Tidak perlu menagih uang tunai</div>
                        </div>
                        <div class="payment-amount" style="color:var(--green);">
                            Rp 0
                        </div>
                    </div>
                @endif

                <!-- 2 Tombol Bantuan Lapangan -->
                <div class="actions-two">
                    <!-- 1. BUKA GOOGLE MAPS -->
                    <a href="{{ $mapsUrl }}" target="_blank" rel="noopener" class="btn-sub-action btn-sub-maps">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <polygon points="1 6 1 22 8 18 16 22 23 18 23 2 16 6 8 2 1 6"></polygon>
                            <line x1="8" y1="2" x2="8" y2="18"></line>
                            <line x1="16" y1="6" x2="16" y2="22"></line>
                        </svg>
                        <span>Buka Maps</span>
                    </a>

                    <!-- 2. KABARI VIA WHATSAPP -->
                    <a href="{{ $waChatUrl }}" target="_blank" rel="noopener" class="btn-sub-action btn-sub-wa">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor">
                            <path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/>
                        </svg>
                        <span>Kabari via WA</span>
                    </a>
                </div>

                <!-- 3. TOMBOL DIKIRIM & SELESAI DIANTAR -->
                @if(!$isDone)
                    @php
                        $activeCourierForOrder = ($selectedCourier && $selectedCourier !== 'all')
                            ? $selectedCourier
                            : ($order->courier_name ?: (auth()->user()?->name ?: ($couriers->first()?->name ?: 'Kurir')));
                    @endphp

                    @if($order->status !== 'dikirim')
                        <form action="{{ route('admin.couriers.assign') }}" method="POST" style="margin:0;">
                            @csrf
                            <input type="hidden" name="order_id" value="{{ $order->id }}">
                            <input type="hidden" name="courier_name" value="{{ $activeCourierForOrder }}">
                            <input type="hidden" name="next_status" value="dikirim">
                            <input type="hidden" name="from_mobile" value="1">
                            <button type="submit" class="btn-ship-full">
                                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect x="1" y="3" width="15" height="13"></rect>
                                    <polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon>
                                    <circle cx="5.5" cy="18.5" r="2.5"></circle>
                                    <circle cx="18.5" cy="18.5" r="2.5"></circle>
                                </svg>
                                <span>Dikirim (Mulai Antar)</span>
                            </button>
                        </form>
                    @endif

                    <form action="{{ route('admin.couriers.mobile.complete', $order) }}" method="POST" onsubmit="return confirmSelesai(event, '{{ $order->order_number }}', '{{ $order->customer_name }}', '{{ $isCod ? 'Rp ' . number_format($order->total, 0, ',', '.') : 'Lunas' }}')">
                        @csrf
                        <input type="hidden" name="courier_name" value="{{ $activeCourierForOrder }}">

                        <!-- Opsi Pinjam Galon Kosong jika pelanggan belum tukar -->
                        <div style="background:#f8fafc;border:1.5px dashed #cbd5e1;border-radius:10px;padding:9px 12px;margin-bottom:10px;">
                            <label style="display:flex;align-items:center;gap:8px;font-size:12px;font-weight:700;color:#475569;cursor:pointer;">
                                <input type="checkbox" name="loan_gallon" value="1" id="chk_loan_{{ $order->id }}" onchange="toggleCourierLoan('{{ $order->id }}', this.checked)" style="width:16px;height:16px;accent-color:#d97706;">
                                <span>Pelanggan belum tukar galon (Catat Pinjam)</span>
                            </label>
                            <div id="sec_loan_{{ $order->id }}" style="display:none;margin-top:6px;padding-top:6px;border-top:1px dashed #e2e8f0;align-items:center;justify-content:space-between;">
                                <span style="font-size:11.5px;color:#64748b;">Jumlah galon pinjam:</span>
                                <input type="number" name="loan_quantity" value="{{ $order->qty_isi_ulang ?: 1 }}" min="1" max="20" style="width:65px;padding:4px 6px;text-align:center;font-weight:700;border:1px solid #cbd5e1;border-radius:6px;font-size:12px;">
                            </div>
                        </div>

                        <button type="submit" class="btn-complete-full">
                            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="20 6 9 17 4 12"></polyline>
                            </svg>
                            <span>Selesai Diantar &amp; {{ $isCod ? 'Terima COD (Rp ' . number_format($order->total, 0, ',', '.') . ')' : 'Selesai' }}</span>
                        </button>
                    </form>
                @else
                    <div class="badge-done-banner">
                        Beres Diantar {{ ($order->delivered_at ?? $order->completed_at) ? '(' . ($order->delivered_at ?? $order->completed_at)->format('H:i') . ')' : '' }}
                    </div>
                @endif
            </div>
        @empty
            <div class="empty-state">
                <div class="empty-icon">
                    <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                        <polyline points="22 4 12 14.01 9 11.01"></polyline>
                    </svg>
                </div>
                <div class="empty-title">
                    {{ $tab === 'antrean' ? 'Tidak Ada Antrean Pengantaran' : 'Belum Ada Data' }}
                </div>
                <div class="empty-text">
                    @if($tab === 'antrean')
                        Semua tugas antar galon hari ini sudah beres! Istirahat sejenak atau cek tab Selesai.
                    @else
                        Tidak ditemukan pesanan dengan filter saat ini.
                    @endif
                </div>
            </div>
        @endforelse
    </div>

    <script>
        function toggleCourierLoan(orderId, checked) {
            const sec = document.getElementById('sec_loan_' + orderId);
            if (sec) sec.style.display = checked ? 'flex' : 'none';
        }

        function openCourierReturnModal(custName, custPhone, activeLoans) {
            const inputQty = prompt(`Konfirmasi Pengembalian Galon Kosong:\n\nPelanggan: ${custName}\nJumlah galon dipinjam: ${activeLoans} galon.\n\nMasukkan jumlah galon kosong yang diterima kurir hari ini:`, activeLoans);
            if (inputQty === null) return;
            const qty = parseInt(inputQty);
            if (isNaN(qty) || qty <= 0) {
                alert('Jumlah galon tidak valid.');
                return;
            }

            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '{{ route("admin.couriers.mobile.return-loan") }}';

            const tokenInput = document.createElement('input');
            tokenInput.type = 'hidden';
            tokenInput.name = '_token';
            tokenInput.value = '{{ csrf_token() }}';
            form.appendChild(tokenInput);

            const phoneInput = document.createElement('input');
            phoneInput.type = 'hidden';
            phoneInput.name = 'customer_phone';
            phoneInput.value = custPhone;
            form.appendChild(phoneInput);

            const qtyInput = document.createElement('input');
            qtyInput.type = 'hidden';
            qtyInput.name = 'return_qty';
            qtyInput.value = qty;
            form.appendChild(qtyInput);

            document.body.appendChild(form);
            form.submit();
        }

        function confirmSelesai(event, orderNumber, customerName, codAmount) {
            const confirmed = confirm(`Konfirmasi Selesai Antar:\n\nPesanan: ${orderNumber}\nPelanggan: ${customerName}\nStatus Bayar: ${codAmount}\n\nPastikan galon sudah diturunkan & uang tunai (jika COD) sudah diterima. Lanjutkan?`);
            if (!confirmed) {
                event.preventDefault();
                return false;
            }
            return true;
        }
    </script>
@endsection
