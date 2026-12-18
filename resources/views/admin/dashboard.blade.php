@extends('admin.layout')

@section('title', 'Dashboard')

@section('content')
@php
    $isManagerReadOnly = auth()->user() && method_exists(auth()->user(), 'isManager') && auth()->user()->isManager();
    $moneyMax = max(1, (int) ($moneyScale['max'] ?? 6000000));
    $gallonMax = max(1, (int) ($gallonScale['max'] ?? 600));
@endphp

<style>
    /* Gaya Dashboard Bersih & Minimalis Selaras Mockup Referensi */
    .dash-page-header {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 18px;
    }
    .dash-heading {
        font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
        font-size: 22px;
        font-weight: 700;
        color: #0f172a;
        letter-spacing: -0.4px;
        line-height: 1.25;
        margin: 0;
    }
    .dash-subtitle {
        font-size: 13px;
        color: #64748b;
        margin-top: 4px;
        font-weight: 400;
    }
    .dash-top-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }
    .dash-action-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        height: 36px;
        padding: 0 15px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        font-family: inherit;
        font-size: 12.5px;
        font-weight: 600;
        color: #0f172a;
        cursor: pointer;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
        transition: all 0.15s ease;
        white-space: nowrap;
    }
    .dash-action-btn:hover {
        background: #f8fafc;
        border-color: #cbd5e1;
    }
    .dash-year-select {
        height: 36px;
        padding: 0 12px;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        background: #ffffff;
        color: #0f172a;
        font-family: inherit;
        font-size: 12.5px;
        font-weight: 600;
        cursor: pointer;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
    }

    /* 4 Kartu Ringkasan KPI Minimalis */
    .dash-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 14px;
        margin-bottom: 16px;
    }
    .dash-kpi-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 16px 20px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.02);
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .dash-kpi-card:hover {
        border-color: #cbd5e1;
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.03);
    }
    .dash-kpi-label {
        font-size: 12px;
        font-weight: 500;
        color: #64748b;
        margin-bottom: 6px;
    }
    .dash-kpi-value {
        font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
        font-size: clamp(17px, 1.55vw, 21px);
        font-weight: 700;
        color: #0f172a;
        letter-spacing: -0.35px;
        line-height: 1.2;
        white-space: nowrap;
    }

    /* Kartu Grafik & Konten Dashboard */
    .dash-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 20px 22px 18px;
        margin-bottom: 16px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.02);
    }
    .dash-card-title {
        font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
        font-size: 14.5px;
        font-weight: 700;
        color: #0f172a;
        letter-spacing: -0.2px;
        margin: 0 0 16px 0;
    }

    /* Grafik Batang Bulanan */
    .bar-chart-wrap {
        position: relative;
        padding-top: 6px;
    }
    .bar-chart-scroll {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        padding-bottom: 4px;
    }
    .bar-chart-inner {
        min-width: 760px;
    }
    .bar-chart-area {
        position: relative;
        display: flex;
        height: 210px;
        margin-left: 48px;
        border-left: 1px solid #e2e8f0;
        border-bottom: 1px solid #e2e8f0;
    }
    .bar-chart-grid {
        position: absolute;
        inset: 0;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        pointer-events: none;
    }
    .bar-grid-line {
        position: relative;
        width: 100%;
        border-top: 1px solid #eef2f6;
        height: 0;
    }
    .bar-grid-line:last-child {
        border-top: none;
    }
    .bar-grid-label {
        position: absolute;
        left: -50px;
        top: -7px;
        width: 40px;
        text-align: right;
        font-size: 11px;
        color: #94a3b8;
        font-weight: 400;
    }
    .bar-columns {
        position: relative;
        z-index: 2;
        display: grid;
        grid-template-columns: repeat(12, 1fr);
        width: 100%;
        height: 100%;
        gap: 6px;
        padding: 0 10px;
    }
    .bar-month-col {
        position: relative;
        display: flex;
        flex-direction: column;
        justify-content: flex-end;
        align-items: center;
        height: 100%;
        cursor: pointer;
        border-radius: 6px 6px 0 0;
        transition: background 0.15s ease;
    }
    .bar-month-col:hover {
        background: rgba(241, 245, 249, 0.55);
    }
    .bar-pair {
        display: flex;
        align-items: flex-end;
        justify-content: center;
        gap: 4px;
        width: 100%;
        height: 100%;
        padding-top: 4px;
    }
    .bar-stick {
        width: 12px;
        max-width: 42%;
        border-radius: 4px 4px 0 0;
        transition: opacity 0.15s ease;
    }
    .bar-stick.income {
        background: #1d6fe8;
    }
    .bar-stick.expense {
        background: #f96b27;
    }
    .bar-month-labels {
        display: grid;
        grid-template-columns: repeat(12, 1fr);
        margin-left: 48px;
        gap: 6px;
        padding: 9px 10px 0;
    }
    .bar-month-label {
        text-align: center;
        font-size: 11px;
        color: #94a3b8;
        font-weight: 500;
    }
    .bar-real-row {
        display: flex;
        align-items: center;
        margin-top: 3px;
    }
    .bar-real-axis {
        width: 48px;
        flex-shrink: 0;
        text-align: right;
        padding-right: 6px;
        font-size: 9.5px;
        font-weight: 700;
        line-height: 1.2;
    }
    .bar-real-axis.income { color: #1d6fe8; }
    .bar-real-axis.expense { color: #f96b27; }
    .bar-real-grid {
        flex: 1;
        display: grid;
        grid-template-columns: repeat(12, 1fr);
        gap: 6px;
        padding: 0 10px;
    }
    .bar-real-val {
        text-align: center;
        font-size: 9.5px;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
        line-height: 1.25;
    }
    .bar-real-val.income { color: #1d6fe8; }
    .bar-real-val.expense { color: #f96b27; }
    .bar-real-val.is-zero { color: #cbd5e1; font-weight: 500; }
    .chart-legend {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 18px;
        margin-top: 12px;
        font-size: 11.5px;
        color: #64748b;
        font-weight: 500;
    }
    .legend-item {
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .legend-dot {
        width: 9px;
        height: 9px;
        border-radius: 2px;
        display: inline-block;
    }

    /* Baris Bawah 2 Kolom Sesuai Proporsi Mockup */
    .dash-bottom-grid {
        display: grid;
        grid-template-columns: 1fr 1.25fr;
        gap: 16px;
        align-items: stretch;
    }
    .gallon-chart-scroll {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        padding-bottom: 2px;
    }
    .gallon-chart-inner {
        min-width: 430px;
    }
    .gallon-chart-area {
        position: relative;
        display: flex;
        height: 180px;
        margin-left: 38px;
        border-left: 1px solid #e2e8f0;
        border-bottom: 1px solid #e2e8f0;
    }
    .gallon-chart-grid {
        position: absolute;
        inset: 0;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        pointer-events: none;
    }
    .gallon-grid-line {
        position: relative;
        width: 100%;
        border-top: 1px dashed #eef2f6;
        height: 0;
    }
    .gallon-grid-line:last-child {
        border-top: none;
    }
    .gallon-grid-label {
        position: absolute;
        left: -42px;
        top: -7px;
        width: 36px;
        text-align: right;
        font-size: 10.5px;
        color: #94a3b8;
        font-weight: 400;
    }
    .gallon-columns {
        position: relative;
        z-index: 2;
        display: grid;
        grid-template-columns: repeat(12, 1fr);
        width: 100%;
        height: 100%;
        gap: 4px;
        padding: 0 6px;
    }
    .gallon-col {
        display: flex;
        flex-direction: column;
        justify-content: flex-end;
        align-items: center;
        height: 100%;
        cursor: pointer;
        border-radius: 6px 6px 0 0;
        transition: background 0.15s ease;
    }
    .gallon-col:hover {
        background: rgba(239, 246, 255, 0.7);
    }
    .gallon-bar-val {
        font-size: 10px;
        font-weight: 700;
        color: #1e40af;
        font-variant-numeric: tabular-nums;
        line-height: 1;
        margin-bottom: 4px;
        white-space: nowrap;
    }
    .gallon-bar-val.is-peak {
        color: #0369a1;
        background: #e0f2fe;
        padding: 2px 5px;
        border-radius: 5px;
    }
    .gallon-bar-val.is-zero {
        color: #cbd5e1;
        font-weight: 500;
    }
    .gallon-bar-stick {
        width: 16px;
        max-width: 72%;
        border-radius: 6px 6px 2px 2px;
        background: linear-gradient(180deg, #1d6fe8 0%, #60a5fa 100%);
        transition: transform 0.15s ease, opacity 0.15s ease;
    }
    .gallon-bar-stick.is-peak {
        background: linear-gradient(180deg, #0284c7 0%, #1d6fe8 100%);
        box-shadow: 0 3px 10px rgba(29, 111, 232, 0.25);
    }
    .gallon-col:hover .gallon-bar-stick {
        transform: translateY(-1px);
        opacity: 0.92;
    }
    .gallon-month-labels {
        display: grid;
        grid-template-columns: repeat(12, 1fr);
        margin-left: 38px;
        gap: 4px;
        padding: 8px 6px 0;
    }
    .gallon-month-label {
        text-align: center;
        font-size: 10.5px;
        color: #94a3b8;
        font-weight: 500;
    }

    /* Pelanggan Loyal */
    .loyal-list {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }
    .loyal-item {
        display: flex;
        flex-direction: column;
        gap: 6px;
        padding: 9px 10px;
        border: 1px solid #f1f5f9;
        border-radius: 10px;
        background: #ffffff;
        transition: all 0.15s ease;
    }
    .loyal-item:hover {
        background: #f8fafc;
        border-color: #cbd5e1;
    }
    .loyal-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }
    .loyal-left {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
        flex: 1;
    }
    .loyal-rank {
        width: 24px;
        height: 24px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 11px;
        font-weight: 800;
        flex-shrink: 0;
        background: #f1f5f9;
        color: #475569;
    }
    .loyal-rank.rank-1 { background: #fef3c7; color: #b45309; }
    .loyal-rank.rank-2 { background: #e0f2fe; color: #0369a1; }
    .loyal-rank.rank-3 { background: #e0e7ff; color: #4338ca; }
    .loyal-info {
        min-width: 0;
        flex: 1;
    }
    .loyal-name {
        font-size: 13px;
        font-weight: 700;
        color: #0f172a;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .loyal-meta {
        font-size: 11px;
        color: #64748b;
        margin-top: 1px;
        font-variant-numeric: tabular-nums;
    }
    .loyal-orders {
        font-size: 11.5px;
        font-weight: 700;
        color: #1d6fe8;
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        padding: 3px 9px;
        border-radius: 999px;
        white-space: nowrap;
        flex-shrink: 0;
    }
    .loyal-bar-track {
        width: 100%;
        height: 5px;
        border-radius: 999px;
        background: #f1f5f9;
        overflow: hidden;
    }
    .loyal-bar-fill {
        height: 100%;
        border-radius: 999px;
        background: linear-gradient(90deg, #1d6fe8 0%, #60a5fa 100%);
    }

    /* Tooltip Melayang */
    .chart-tooltip {
        position: fixed;
        display: none;
        background: #27272a;
        color: #ffffff;
        padding: 8px 11px;
        border-radius: 8px;
        font-size: 11.5px;
        line-height: 1.5;
        pointer-events: none;
        z-index: 999;
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.25);
        white-space: nowrap;
    }

    @media (max-width: 1100px) {
        .dash-kpi-grid { grid-template-columns: repeat(2, 1fr); }
    }
    @media (max-width: 900px) {
        .dash-bottom-grid { grid-template-columns: 1fr; }
    }
    @media (max-width: 640px) {
        .dash-kpi-grid { grid-template-columns: 1fr; }
        .bar-stick { width: 9px; }
    }
    .dash-btn-icon-detail {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 30px;
        height: 30px;
        padding: 0;
        border-radius: 7px;
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        color: #1d6fe8;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .dash-btn-icon-detail:hover {
        background: #dbeafe;
        color: #1e40af;
        border-color: #93c5fd;
    }
</style>

@php
    $selectedMonthName = $selectedMonth ? ($monthOptions[$selectedMonth] ?? '') : '';
    $periodStart = $selectedMonth
        ? \Illuminate\Support\Carbon::create($selectedYear, $selectedMonth, 1)->startOfMonth()->toDateString()
        : $selectedYear . '-01-01';
    $periodEnd = $selectedMonth
        ? \Illuminate\Support\Carbon::create($selectedYear, $selectedMonth, 1)->endOfMonth()->toDateString()
        : $selectedYear . '-12-31';
    $periodLabel = $selectedMonth ? ($selectedMonthName . ' ' . $selectedYear) : ('tahun ' . $selectedYear);
@endphp

{{-- Header Ringkasan Tahun & Bulan --}}
<div class="dash-page-header">
    <div>
        <h1 class="dash-heading">
            {{ $selectedMonth ? ('Ringkasan ' . $selectedMonthName . ' ' . $selectedYear) : ('Ringkasan tahun ' . $selectedYear) }}
        </h1>
        <p class="dash-subtitle">
            {{ $selectedMonth ? ('Gambaran singkat penjualan bulan ' . $selectedMonthName . ' ' . $selectedYear . '.') : 'Gambaran singkat penjualan tahun ini.' }}
        </p>
    </div>

    <div class="dash-top-actions">
        <form action="{{ route('admin.dashboard') }}" method="GET" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin:0;" data-no-loading="true">
            <select name="month" class="dash-year-select" onchange="this.form.submit()" aria-label="Pilih Bulan">
                <option value="">Semua bulan</option>
                @foreach($monthOptions as $mNum => $mLabel)
                    <option value="{{ $mNum }}" {{ (int) ($selectedMonth ?? 0) === (int) $mNum ? 'selected' : '' }}>
                        {{ $mLabel }}
                    </option>
                @endforeach
            </select>

            <select name="year" class="dash-year-select" onchange="this.form.submit()" aria-label="Pilih Tahun">
                @foreach($availableYears as $yr)
                    <option value="{{ $yr }}" {{ (int) $selectedYear === (int) $yr ? 'selected' : '' }}>Tahun {{ $yr }}</option>
                @endforeach
            </select>
        </form>

        @if(! $isManagerReadOnly)
            <a href="{{ route('admin.import-export.index') }}" class="dash-action-btn" style="text-decoration:none;">
                Impor spreadsheet
            </a>
        @endif

        <a href="{{ route('admin.reports.export', ['export_type' => 'cashflow', 'format' => 'xlsx', 'date_from' => $periodStart, 'date_to' => $periodEnd]) }}"
           class="dash-action-btn">
            Ekspor
        </a>
    </div>
</div>

{{-- Baris 1: 4 Kartu KPI Minimalis (Pemasukan, Pengeluaran, Galon terjual, Pelanggan aktif) --}}
<div class="dash-kpi-grid">
    <div class="dash-kpi-card" title="Total penjualan {{ $periodLabel }}: Rp {{ number_format($yearlyRevenue, 0, ',', '.') }}">
        <div class="dash-kpi-label">Pemasukan</div>
        <div class="dash-kpi-value">Rp {{ number_format($yearlyRevenue, 0, ',', '.') }}</div>
    </div>

    <div class="dash-kpi-card" title="Total pengeluaran operasional {{ $periodLabel }}: Rp {{ number_format($yearlyExpenses, 0, ',', '.') }}">
        <div class="dash-kpi-label">Pengeluaran</div>
        <div class="dash-kpi-value">Rp {{ number_format($yearlyExpenses, 0, ',', '.') }}</div>
    </div>

    <div class="dash-kpi-card" title="Total galon terjual {{ $periodLabel }}">
        <div class="dash-kpi-label">Galon terjual</div>
        <div class="dash-kpi-value">{{ number_format($yearlyGallons, 0, ',', '.') }}</div>
    </div>

    <div class="dash-kpi-card" title="Pelanggan aktif terdaftar">
        <div class="dash-kpi-label">Pelanggan aktif</div>
        <div class="dash-kpi-value">{{ number_format($activeCustomersCount, 0, ',', '.') }}</div>
    </div>
</div>

{{-- Baris 2: Grafik Batang Pemasukan dan Pengeluaran per Bulan --}}
<div class="dash-card">
    <h2 class="dash-card-title">Pemasukan dan pengeluaran per bulan</h2>

    <div class="bar-chart-wrap">
        <div class="bar-chart-scroll">
            <div class="bar-chart-inner">
                <div class="bar-chart-area">
                    {{-- Garis Grid Horizontal & Label Sumbu Y --}}
                    <div class="bar-chart-grid">
                        @foreach($moneyScale['ticks'] as $tick)
                            <div class="bar-grid-line">
                                <span class="bar-grid-label">{{ $tick['label'] }}</span>
                            </div>
                        @endforeach
                    </div>

                    {{-- Kolom 12 Bulan --}}
                    <div class="bar-columns">
                        @foreach($monthlySeries as $m)
                            @php
                                $tooltipHtml = '<div style="font-weight:700;margin-bottom:3px;">' . e($m['label']) . ' ' . e($selectedYear) . '</div>'
                                    . '<div style="display:flex;align-items:center;gap:6px;">'
                                    . '<span style="width:8px;height:8px;border-radius:2px;background:#1d6fe8;display:inline-block;"></span>'
                                    . '<span>Pemasukan: Rp ' . number_format($m['income'], 0, ',', '.') . '</span>'
                                    . '</div>'
                                    . '<div style="display:flex;align-items:center;gap:6px;margin-top:2px;">'
                                    . '<span style="width:8px;height:8px;border-radius:2px;background:#f96b27;display:inline-block;"></span>'
                                    . '<span>Pengeluaran: Rp ' . number_format($m['expense'], 0, ',', '.') . '</span>'
                                    . '</div>';
                            @endphp
                            <div class="bar-month-col"
                                 data-tooltip="{{ $tooltipHtml }}"
                                 onmouseenter="showDashTooltip(event, this.dataset.tooltip)"
                                 onmousemove="moveDashTooltip(event)"
                                 onmouseleave="hideDashTooltip()">
                                <div class="bar-pair">
                                    <div class="bar-stick income"
                                         style="height:{{ $m['income'] > 0 ? $m['income_pct'] . '%' : '0px' }};">
                                    </div>
                                    <div class="bar-stick expense"
                                         style="height:{{ $m['expense'] > 0 ? $m['expense_pct'] . '%' : '0px' }};">
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Label Bulan Sumbu X --}}
                <div class="bar-month-labels">
                    @foreach($monthlySeries as $m)
                        <div class="bar-month-label">{{ $m['label'] }}</div>
                    @endforeach
                </div>

                {{-- Angka Real Pemasukan & Pengeluaran per Bulan --}}
                <div class="bar-real-row" style="margin-top:6px;">
                    <span class="bar-real-axis income">Masuk</span>
                    <div class="bar-real-grid">
                        @foreach($monthlySeries as $m)
                            <div class="bar-real-val income {{ $m['income'] > 0 ? '' : 'is-zero' }}"
                                 title="Pemasukan {{ $m['label'] }}: Rp {{ number_format($m['income'], 0, ',', '.') }}">
                                {{ $m['income'] > 0 ? number_format($m['income'], 0, ',', '.') : '-' }}
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="bar-real-row">
                    <span class="bar-real-axis expense">Keluar</span>
                    <div class="bar-real-grid">
                        @foreach($monthlySeries as $m)
                            <div class="bar-real-val expense {{ $m['expense'] > 0 ? '' : 'is-zero' }}"
                                 title="Pengeluaran {{ $m['label'] }}: Rp {{ number_format($m['expense'], 0, ',', '.') }}">
                                {{ $m['expense'] > 0 ? number_format($m['expense'], 0, ',', '.') : '-' }}
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <div class="chart-legend">
            <span class="legend-item">
                <span class="legend-dot" style="background:#1d6fe8;"></span>
                Pemasukan
            </span>
            <span class="legend-item">
                <span class="legend-dot" style="background:#f96b27;"></span>
                Pengeluaran
            </span>
        </div>
    </div>
</div>

{{-- Baris 3: Galon Terjual per Bulan & Pelanggan Loyal --}}
<div class="dash-bottom-grid">
    {{-- Kiri: Galon terjual per bulan --}}
    @php
        $totalYearlyGallonsSeries = (int) collect($monthlySeries)->sum('gallons');
        $peakGallonValue = (int) (collect($monthlySeries)->max('gallons') ?? 0);
        $safeGallonMax = max(1, (int) $gallonMax);
    @endphp
    <div class="dash-card" style="margin-bottom:0;display:flex;flex-direction:column;">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:12px;flex-wrap:wrap;">
            <h2 class="dash-card-title" style="margin:0;">Galon terjual per bulan</h2>
            <span style="font-size:11.5px;font-weight:700;color:#0369a1;background:#eff6ff;border:1px solid #bfdbfe;padding:3px 9px;border-radius:999px;">
                Total: {{ number_format($totalYearlyGallonsSeries, 0, ',', '.') }} galon
            </span>
        </div>

        <div class="gallon-chart-scroll" style="flex:1;">
            <div class="gallon-chart-inner">
                <div class="gallon-chart-area" role="img" aria-label="Grafik batang galon terjual per bulan">
                    {{-- Garis Grid & Label Y --}}
                    <div class="gallon-chart-grid">
                        @foreach($gallonScale['ticks'] as $tick)
                            <div class="gallon-grid-line">
                                <span class="gallon-grid-label">{{ $tick['label'] }}</span>
                            </div>
                        @endforeach
                    </div>

                    {{-- Kolom Batang 12 Bulan + Angka Real --}}
                    <div class="gallon-columns">
                        @foreach($monthlySeries as $m)
                            @php
                                $galVal = (int) ($m['gallons'] ?? 0);
                                $isPeak = $peakGallonValue > 0 && $galVal === $peakGallonValue;
                                $barHeightPct = $galVal > 0
                                    ? min(84, max(4, round(($galVal / $safeGallonMax) * 84, 1)))
                                    : 0;
                            @endphp
                            <div class="gallon-col"
                                 onmouseenter="showDashTooltip(event, '<strong>{{ e($m['label']) }} {{ e($selectedYear) }}</strong><br>Galon terjual: {{ number_format($galVal, 0, ',', '.') }} galon')"
                                 onmousemove="moveDashTooltip(event)"
                                 onmouseleave="hideDashTooltip()">
                                <span class="gallon-bar-val {{ $galVal === 0 ? 'is-zero' : ($isPeak ? 'is-peak' : '') }}">
                                    {{ $galVal > 0 ? number_format($galVal, 0, ',', '.') : '0' }}
                                </span>
                                <div class="gallon-bar-stick {{ $isPeak ? 'is-peak' : '' }}"
                                     style="height:{{ $barHeightPct > 0 ? $barHeightPct . '%' : '0px' }};">
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="gallon-month-labels">
                    @foreach($monthlySeries as $m)
                        <div class="gallon-month-label">{{ $m['label'] }}</div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- Kanan: Pelanggan loyal --}}
    <div class="dash-card" style="margin-bottom:0;display:flex;flex-direction:column;">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:10px;">
            <h2 class="dash-card-title" style="margin:0;">Pelanggan loyal</h2>
            <a href="{{ route('admin.customers.index') }}" class="view-all-link">
                <span>Lihat Pelanggan</span>
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                    <polyline points="12 5 19 12 12 19"></polyline>
                </svg>
            </a>
        </div>

        @if($loyalCustomers->isEmpty())
            <div class="empty-state-modern" style="flex:1;">
                <div class="empty-state-text">Belum ada data pelanggan loyal pada {{ $periodLabel }}.</div>
            </div>
        @else
            @php
                $maxLoyalOrders = max(1, (int) ($loyalCustomers->max('order_count') ?? 1));
            @endphp
            <div class="loyal-list">
                @foreach($loyalCustomers as $cust)
                    @php
                        $rankNum = $loop->iteration;
                        $rankClass = $rankNum <= 3 ? 'rank-' . $rankNum : '';
                        $pctWidth = min(100, max(8, round((((int) $cust->order_count) / $maxLoyalOrders) * 100, 1)));
                    @endphp
                    <a href="{{ route('admin.orders.index', ['q' => $cust->search_query ?? $cust->customer_phone]) }}"
                       class="loyal-item"
                       title="Lihat riwayat pesanan {{ $cust->customer_name }} ({{ number_format((int) ($cust->total_gallons ?? 0), 0, ',', '.') }} galon · Rp {{ number_format((int) $cust->total_spent, 0, ',', '.') }})">
                        <div class="loyal-top">
                            <div class="loyal-left">
                                <span class="loyal-rank {{ $rankClass }}">{{ $rankNum }}</span>
                                <div class="loyal-info">
                                    <div class="loyal-name">{{ $cust->customer_name }}</div>
                                    <div class="loyal-meta">
                                        {{ number_format((int) ($cust->total_gallons ?? 0), 0, ',', '.') }} galon &middot; Rp {{ number_format((int) ($cust->total_spent ?? 0), 0, ',', '.') }}
                                    </div>
                                </div>
                            </div>
                            <span class="loyal-orders">{{ number_format((int) $cust->order_count, 0, ',', '.') }}x order</span>
                        </div>
                        <div class="loyal-bar-track">
                            <div class="loyal-bar-fill" style="width: {{ $pctWidth }}%;"></div>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</div>

{{-- Bagian Bawah: Daftar Pesanan Terbaru TOYA+ --}}
<div class="dash-card" style="margin-top:22px;margin-bottom:0;">
    <div class="card-header" style="margin-bottom:10px;">
        <h2 class="dash-card-title" style="margin:0;">Pesanan Terbaru</h2>
        <a href="{{ route('admin.orders.index', array_filter(['month' => $selectedMonth, 'year' => $selectedYear])) }}" class="view-all-link">
            <span>Lihat Semua</span>
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <line x1="5" y1="12" x2="19" y2="12"></line>
                <polyline points="12 5 19 12 12 19"></polyline>
            </svg>
        </a>
    </div>

    @if($recentOrders->isEmpty())
        <div class="empty-state-modern" style="padding:18px 16px;">
            <div class="empty-state-text">Belum ada pesanan masuk terbaru.</div>
        </div>
    @else
        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Pelanggan</th>
                        <th>Tanggal</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th style="text-align:right;">Detail</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($recentOrders as $order)
                        @php
                            $dashCustomerName = $order->customer?->name ?: $order->customer_name;
                        @endphp
                        <tr>
                            <td>
                                <div style="font-weight:600;color:#0f172a;">{{ $dashCustomerName }}</div>
                                <div style="font-size:11.5px;color:#64748b;margin-top:2px;">{{ (int) $order->quantity }} galon</div>
                            </td>
                            <td style="color:#475569;white-space:nowrap;">{{ $order->created_at ? $order->created_at->format('d/m/Y') : '-' }}</td>
                            <td style="font-weight:600;color:#0f172a;white-space:nowrap;">Rp {{ number_format($order->total, 0, ',', '.') }}</td>
                            <td>
                                @include('admin.partials.status-badge', ['status' => $order->status])
                            </td>
                            <td style="text-align:right;">
                                <a href="{{ route('admin.orders.show', $order) }}"
                                   class="dash-btn-icon-detail"
                                   title="Lihat Detail Pesanan"
                                   aria-label="Detail">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                        <polyline points="14 2 14 8 20 8"></polyline>
                                        <line x1="16" y1="13" x2="8" y2="13"></line>
                                        <line x1="16" y1="17" x2="8" y2="17"></line>
                                        <polyline points="10 9 9 9 8 9"></polyline>
                                    </svg>
                                    <span class="sr-only">Detail</span>
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

{{-- Tooltip Grafik Interaktif --}}
<div id="dashChartTooltip" class="chart-tooltip"></div>

<script>
    const dashTooltip = document.getElementById('dashChartTooltip');

    function showDashTooltip(e, html) {
        if (!dashTooltip) return;
        dashTooltip.innerHTML = html;
        dashTooltip.style.display = 'block';
        moveDashTooltip(e);
    }

    function moveDashTooltip(e) {
        if (!dashTooltip) return;
        const offsetX = 14;
        const offsetY = 14;
        let left = e.clientX + offsetX;
        let top  = e.clientY + offsetY;
        if (left + 210 > window.innerWidth) {
            left = e.clientX - 200;
        }
        if (top + 90 > window.innerHeight) {
            top = e.clientY - 80;
        }
        dashTooltip.style.left = left + 'px';
        dashTooltip.style.top = top + 'px';
    }

    function hideDashTooltip() {
        if (dashTooltip) {
            dashTooltip.style.display = 'none';
        }
    }
</script>
@endsection
