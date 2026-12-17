@extends('admin.layout')

@section('title', 'Pemasukan & Pengeluaran')

@section('content')
@php
    $isManagerReadOnly = auth()->user() && method_exists(auth()->user(), 'isManager') && auth()->user()->isManager();
    $incomes = $incomes ?? collect();
    $expenses = $expenses ?? collect();
    $totalOtherIncome = $totalOtherIncome ?? 0;
    $totalSales = $totalSales ?? 0;
    $totalIncome = $totalIncome ?? ($totalSales + $totalOtherIncome);
    $totalExpenses = $totalExpenses ?? 0;
    $grossProfit = $grossProfit ?? ($totalIncome - $totalExpenses);
    $activeTab = $activeTab ?? 'pengeluaran';
    $incomeCashTotal = $incomeCashTotal ?? 0;
    $incomeTransferTotal = $incomeTransferTotal ?? 0;
    $periodWord = $selectedMonth === 'all' ? 'tahun ini' : 'bulan ini';
@endphp

<style>
    .fin-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        margin-bottom: 12px;
    }
    .fin-header h1 {
        font-family: 'Plus Jakarta Sans', sans-serif;
        font-size: 21px;
        font-weight: 700;
        color: #0f172a;
        margin: 0;
    }
    .fin-header-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }
    .fin-filter-bar {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
        margin-bottom: 16px;
    }
    .fin-period {
        display: inline-flex;
        align-items: center;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        padding: 0 8px;
        height: 34px;
        gap: 4px;
    }
    .fin-period select {
        border: none;
        background: transparent;
        font-family: inherit;
        font-size: 12.5px;
        font-weight: 600;
        color: #0f172a;
        cursor: pointer;
        outline: none;
    }
    .btn-simple-inc {
        height: 36px;
        padding: 0 14px;
        border-radius: 8px;
        font-size: 12.5px;
        font-weight: 600;
        cursor: pointer;
        background: #ffffff;
        color: #334155;
        border: 1px solid #cbd5e1;
        transition: all 0.15s ease;
    }
    .btn-simple-inc:hover {
        background: #f8fafc;
        border-color: #94a3b8;
        color: #0f172a;
    }
    .btn-simple-exp {
        height: 36px;
        padding: 0 14px;
        border-radius: 8px;
        font-size: 12.5px;
        font-weight: 600;
        cursor: pointer;
        background: #1d6fe8;
        color: #ffffff;
        border: 1px solid #1d6fe8;
        transition: all 0.15s ease;
    }
    .btn-simple-exp:hover { background: #175bc2; }

    /* Minimal Underline Tabs */
    .fin-tabs {
        display: flex;
        align-items: center;
        gap: 20px;
        border-bottom: 1px solid #e2e8f0;
        margin-bottom: 16px;
    }
    .fin-tab {
        position: relative;
        background: transparent;
        border: none;
        padding: 8px 2px 10px 2px;
        font-size: 13.5px;
        font-weight: 600;
        color: #64748b;
        cursor: pointer;
        transition: color 0.15s;
    }
    .fin-tab:hover { color: #0f172a; }
    .fin-tab::after {
        content: '';
        position: absolute;
        left: 0;
        right: 0;
        bottom: -1px;
        height: 2px;
        background: transparent;
        border-radius: 2px;
    }
    .fin-tab.active-pengeluaran { color: #0284c7; }
    .fin-tab.active-pengeluaran::after { background: #0284c7; }
    .fin-tab.active-pemasukan { color: #15803d; }
    .fin-tab.active-pemasukan::after { background: #15803d; }
    .fin-tab.active-semua { color: #0f172a; }
    .fin-tab.active-semua::after { background: #0f172a; }

    /* Compact KPI Grid */
    .fin-kpi-4 {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 12px;
        margin-bottom: 14px;
    }
    .fin-kpi-3 {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 12px;
        margin-bottom: 14px;
    }
    @media (max-width: 960px) {
        .fin-kpi-4 { grid-template-columns: repeat(2, 1fr); }
    }
    @media (max-width: 600px) {
        .fin-kpi-4, .fin-kpi-3 { grid-template-columns: 1fr; }
    }
    .fin-kpi-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 14px 16px;
    }
    .fin-kpi-label {
        font-size: 12px;
        color: #64748b;
        margin-bottom: 4px;
    }
    .fin-kpi-val {
        font-family: 'Plus Jakarta Sans', sans-serif;
        font-size: 19px;
        font-weight: 800;
        color: #0f172a;
        letter-spacing: -0.3px;
    }

    /* Compact Category Progress Card */
    .fin-cat-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 16px 18px;
        margin-bottom: 14px;
    }
    .fin-cat-title {
        font-size: 14px;
        font-weight: 700;
        color: #0f172a;
        margin: 0 0 12px 0;
    }
    .fin-cat-list {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    .fin-cat-row {
        display: flex;
        flex-direction: column;
        gap: 4px;
    }
    .fin-cat-head {
        display: flex;
        justify-content: space-between;
        font-size: 13px;
    }
    .fin-cat-name { color: #1e293b; font-weight: 500; }
    .fin-cat-amt { color: #64748b; font-weight: 500; }
    .fin-cat-track {
        height: 6px;
        background: #f1f5f9;
        border-radius: 3px;
        overflow: hidden;
    }
    .fin-cat-bar {
        height: 100%;
        border-radius: 3px;
    }
    .bar-blue { background: #0284c7; }
    .bar-green { background: #15803d; }

    /* Minimal Table */
    .fin-table-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        overflow: hidden;
    }
    .fin-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
    }
    .fin-table th {
        background: #f8fafc;
        padding: 10px 16px;
        font-size: 12px;
        font-weight: 600;
        color: #64748b;
        border-bottom: 1px solid #e2e8f0;
        text-align: left;
    }
    .fin-table td {
        padding: 11px 16px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
        color: #1e293b;
    }
    .fin-table tr:last-child td { border-bottom: none; }
    .fin-table tr:hover td { background: #fafcff; }
    .tag-in {
        color: #15803d;
        background: #dcfce7;
        padding: 2px 8px;
        border-radius: 6px;
        font-size: 11px;
        font-weight: 600;
    }
    .tag-out {
        color: #b91c1c;
        background: #fee2e2;
        padding: 2px 8px;
        border-radius: 6px;
        font-size: 11px;
        font-weight: 600;
    }
    .btn-del {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 25px;
        height: 25px;
        border-radius: 5px;
        background: #ffffff;
        border: 1px solid #fca5a5;
        color: #dc2626;
        cursor: pointer;
        padding: 0;
        transition: all 0.15s ease;
    }
    .btn-del:hover {
        background: #fef2f2;
        border-color: #f87171;
        color: #b91c1c;
    }
    .btn-action-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 25px;
        height: 25px;
        border-radius: 5px;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        color: #475569;
        cursor: pointer;
        padding: 0;
        text-decoration: none;
        transition: all 0.15s ease;
    }
    .btn-action-icon svg,
    .btn-del svg {
        width: 13px;
        height: 13px;
    }
    .btn-action-icon:hover {
        background: #f8fafc;
        color: #0f172a;
        border-color: #94a3b8;
    }
    .btn-action-icon.btn-receipt-view {
        color: #475569;
        border-color: #cbd5e1;
        background: #ffffff;
    }
    .btn-action-icon.btn-receipt-view:hover {
        background: #eff6ff;
        color: #1e40af;
        border-color: #93c5fd;
    }
    .btn-action-icon.btn-receipt-upload {
        color: #475569;
        border-color: #cbd5e1;
        background: #ffffff;
    }
    .btn-action-icon.btn-receipt-upload:hover {
        background: #ecfdf5;
        color: #047857;
        border-color: #a7f3d0;
    }
    .btn-action-icon.btn-edit-item {
        color: #475569;
        border-color: #cbd5e1;
        background: #ffffff;
    }
    .btn-action-icon.btn-edit-item:hover {
        background: #eff6ff;
        color: #1d4ed8;
        border-color: #93c5fd;
    }

    /* Modal */
    .modal-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.45);
        display: none;
        align-items: center;
        justify-content: center;
        z-index: 999;
        padding: 16px;
    }
    .modal-panel {
        background: #ffffff;
        border-radius: 12px;
        max-width: 440px;
        width: 100%;
        max-height: 90vh;
        overflow-y: auto;
        padding: 20px;
    }
    .modal-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 14px;
    }
    .modal-head h3 {
        font-size: 15px;
        font-weight: 700;
        color: #0f172a;
        margin: 0;
    }
    .modal-close-btn {
        border: none;
        background: transparent;
        font-size: 20px;
        color: #94a3b8;
        cursor: pointer;
    }
    .segmented-btn-group {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 6px;
        background: #f1f5f9;
        padding: 3px;
        border-radius: 8px;
    }
    .segmented-btn {
        border: none;
        background: transparent;
        padding: 7px 10px;
        font-size: 12.5px;
        font-weight: 600;
        color: #64748b;
        border-radius: 6px;
        cursor: pointer;
    }
    .segmented-btn.active {
        background: #ffffff;
        color: #0f172a;
        box-shadow: 0 1px 2px rgba(0,0,0,0.06);
    }
    .btn-simple-outline {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        height: 36px;
        padding: 0 12px;
        background: #ffffff;
        color: #334155;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-family: inherit;
        font-size: 12.5px;
        font-weight: 600;
        text-decoration: none;
        cursor: pointer;
    }
    .btn-simple-outline:hover {
        background: #f8fafc;
        border-color: #94a3b8;
        color: #0f172a;
    }
    @media print {
        .admin-sidebar, .admin-topbar, .fin-filter-bar, .fin-header-actions, .fin-tabs, .modal-backdrop, .fin-no-print {
            display: none !important;
        }
        .admin-main { margin-left: 0 !important; padding: 0 !important; }
        .fin-table th:last-child, .fin-table td:last-child { display: none !important; }
    }
</style>

@php
    $exportQuery = array_filter([
        'tab' => $activeTab,
        'month' => $isCustomDate ? null : $selectedMonth,
        'year' => $isCustomDate ? null : $selectedYear,
        'date_from' => $isCustomDate ? $dateFrom : null,
        'date_to' => $isCustomDate ? $dateTo : null,
        'category' => $categoryFilter ?? '',
        'payment_method' => $paymentMethodFilter ?? '',
        'q' => request('q'),
    ], fn ($v) => $v !== null && $v !== '');
@endphp

{{-- Header Sederhana --}}
<div class="fin-header">
    <div>
        <h1>Pemasukan &amp; Pengeluaran</h1>
        <div style="font-size:12px;color:#64748b;margin-top:2px;">Periode {{ $periodLabel }}</div>
    </div>

    <div class="fin-header-actions">
        <a href="{{ route('admin.expenses.export', $exportQuery) }}" class="btn-simple-outline" title="Unduh data sesuai filter dalam format Excel (CSV)">
            Ekspor Excel
        </a>
        <button type="button" class="btn-simple-outline" onclick="window.print()" title="Cetak rekap sesuai filter">
            Cetak
        </button>
        @if(! $isManagerReadOnly)
            <button type="button" class="btn-simple-inc" onclick="openAddIncomeModal()">+ Pemasukan</button>
            <button type="button" class="btn-simple-exp" onclick="openAddExpenseModal()">+ Pengeluaran</button>
        @endif
    </div>
</div>

{{-- Bar Filter & Pencarian Ringkas --}}
<form action="{{ route('admin.expenses.index') }}" method="GET" class="fin-filter-bar" data-no-loading="true">
    <input type="hidden" name="tab" id="filterTabInput" value="{{ $activeTab }}">

    {{-- Kotak Pencarian Pengeluaran & Pemasukan --}}
    <div style="display:inline-flex;align-items:center;background:#ffffff;border:1px solid {{ request('q') ? '#2563eb' : '#e2e8f0' }};border-radius:8px;padding:0 10px;height:34px;gap:6px;flex:1;min-width:170px;max-width:230px;">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="color:#64748b;flex-shrink:0;">
            <circle cx="11" cy="11" r="8"></circle>
            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
        </svg>
        <input type="text"
               name="q"
               value="{{ request('q') }}"
               placeholder="Cari keterangan / nominal..."
               style="border:none;background:transparent;font-size:12px;font-family:inherit;color:#0f172a;outline:none;width:100%;"
               aria-label="Cari pengeluaran atau pemasukan">
        @if(request('q'))
            <a href="{{ route('admin.expenses.index', array_filter(['tab' => $activeTab, 'month' => $selectedMonth, 'year' => $selectedYear, 'category' => $categoryFilter ?? '', 'payment_method' => $paymentMethodFilter ?? ''])) }}" style="font-size:11.5px;color:#ef4444;text-decoration:none;font-weight:700;" title="Hapus pencarian">✕</a>
        @endif
    </div>

    {{-- Filter Kategori --}}
    <select name="category"
            onchange="this.form.submit()"
            aria-label="Filter Kategori"
            style="height:34px;padding:0 10px;border:1px solid {{ ($categoryFilter ?? '') !== '' ? '#2563eb' : '#e2e8f0' }};border-radius:8px;background:#ffffff;font-size:12px;font-family:inherit;color:#0f172a;max-width:190px;">
        <option value="">Semua Kategori</option>
        <optgroup label="Pengeluaran">
            @foreach($categories as $cKey => $cLabel)
                <option value="{{ $cKey }}" {{ ($categoryFilter ?? '') === $cKey ? 'selected' : '' }}>{{ $cLabel }}</option>
            @endforeach
        </optgroup>
        <optgroup label="Pemasukan Lain">
            @foreach($incomeCategories as $icKey => $icLabel)
                <option value="{{ $icKey }}" {{ ($categoryFilter ?? '') === $icKey ? 'selected' : '' }}>{{ $icLabel }}</option>
            @endforeach
        </optgroup>
    </select>

    {{-- Filter Metode Pembayaran --}}
    <select name="payment_method"
            onchange="this.form.submit()"
            aria-label="Filter Metode Pembayaran"
            style="height:34px;padding:0 10px;border:1px solid {{ ($paymentMethodFilter ?? '') !== '' ? '#2563eb' : '#e2e8f0' }};border-radius:8px;background:#ffffff;font-size:12px;font-family:inherit;color:#0f172a;">
        <option value="">Semua Metode</option>
        <option value="tunai" {{ ($paymentMethodFilter ?? '') === 'tunai' ? 'selected' : '' }}>Tunai (Kas Laci)</option>
        <option value="transfer" {{ ($paymentMethodFilter ?? '') === 'transfer' ? 'selected' : '' }}>Transfer (Rekening)</option>
    </select>

    <div class="fin-period">
        <select name="month" onchange="clearDateInputsAndSubmit(this.form)" aria-label="Pilih Bulan">
            <option value="all" {{ (! $isCustomDate && (string)$selectedMonth === 'all') ? 'selected' : '' }}>Semua Bulan (Tahun {{ $selectedYear }})</option>
            @foreach($monthNames as $mKey => $mLabel)
                <option value="{{ $mKey }}" {{ (! $isCustomDate && (string)$selectedMonth === (string)$mKey) ? 'selected' : '' }}>
                    {{ $mLabel }}
                </option>
            @endforeach
        </select>
        <span style="color:#cbd5e1;">/</span>
        <select name="year" onchange="clearDateInputsAndSubmit(this.form)" aria-label="Pilih Tahun">
            @foreach($availableYears as $y)
                <option value="{{ $y }}" {{ (! $isCustomDate && (int)$selectedYear === (int)$y) ? 'selected' : '' }}>
                    {{ $y }}
                </option>
            @endforeach
        </select>
    </div>

    <div style="display:inline-flex;align-items:center;background:#ffffff;border:1px solid {{ $isCustomDate ? '#2563eb' : '#e2e8f0' }};border-radius:8px;padding:0 8px;height:34px;gap:6px;">
        <span style="font-size:11.5px;font-weight:600;color:{{ $isCustomDate ? '#2563eb' : '#64748b' }};">Tanggal:</span>
        <input type="date" name="date_from" value="{{ $dateFrom }}" class="fin-date-inp" style="border:none;background:transparent;font-size:12px;font-family:inherit;color:#0f172a;outline:none;padding:0;" title="Dari Tanggal">
        <span style="color:#94a3b8;font-size:11px;">s/d</span>
        <input type="date" name="date_to" value="{{ $dateTo }}" class="fin-date-inp" style="border:none;background:transparent;font-size:12px;font-family:inherit;color:#0f172a;outline:none;padding:0;" title="Sampai Tanggal">
        <button type="submit" style="background:#1d6fe8;color:#ffffff;border:none;border-radius:6px;padding:3px 10px;font-size:11.5px;font-weight:600;cursor:pointer;">
            Cari
        </button>
        @if($isCustomDate || ($categoryFilter ?? '') !== '' || ($paymentMethodFilter ?? '') !== '' || request('q'))
            <a href="{{ route('admin.expenses.index', ['tab' => $activeTab, 'month' => $selectedMonth, 'year' => $selectedYear]) }}" style="font-size:11.5px;color:#ef4444;text-decoration:none;font-weight:600;margin-left:2px;" title="Reset semua filter">
                Reset
            </a>
        @endif
    </div>
</form>

{{-- Tab Pembeda Sederhana --}}
<div class="fin-tabs">
    <button type="button" id="btnModePengeluaran" class="fin-tab {{ $activeTab === 'pengeluaran' ? 'active-pengeluaran' : '' }}" onclick="switchMode('pengeluaran')">
        Pengeluaran
    </button>
    <button type="button" id="btnModePemasukan" class="fin-tab {{ $activeTab === 'pemasukan' ? 'active-pemasukan' : '' }}" onclick="switchMode('pemasukan')">
        Pemasukan Lain
    </button>
    <button type="button" id="btnModeSemua" class="fin-tab {{ $activeTab === 'semua' ? 'active-semua' : '' }}" onclick="switchMode('semua')">
        Semua
    </button>
</div>

{{-- 1. TAB PENGELUARAN (Biru) --}}
<div id="view-pengeluaran" style="{{ $activeTab === 'pengeluaran' ? '' : 'display:none;' }}">
    <div class="fin-kpi-4">
        <div class="fin-kpi-card">
            <div class="fin-kpi-label">Pengeluaran {{ $periodWord }}</div>
            <div class="fin-kpi-val">Rp {{ number_format($totalExpenses, 0, ',', '.') }}</div>
        </div>
        <div class="fin-kpi-card">
            <div class="fin-kpi-label">Penjualan {{ $periodWord }}</div>
            <div class="fin-kpi-val">Rp {{ number_format($totalSales, 0, ',', '.') }}</div>
        </div>
        <div class="fin-kpi-card">
            <div class="fin-kpi-label">Pemasukan lain {{ $periodWord }}</div>
            <div class="fin-kpi-val">Rp {{ number_format($totalOtherIncome, 0, ',', '.') }}</div>
        </div>
        <div class="fin-kpi-card">
            <div class="fin-kpi-label">Laba kotor</div>
            <div class="fin-kpi-val">Rp {{ number_format($grossProfit, 0, ',', '.') }}</div>
        </div>
    </div>

    <div class="fin-cat-card">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:10px;flex-wrap:wrap;">
            <div class="fin-cat-title" style="margin:0;">Ringkasan Pengeluaran per Kategori ({{ $periodWord }})</div>
            <div style="font-size:11.5px;color:#64748b;">
                Tunai: <strong style="color:#0f172a;">Rp {{ number_format($expenseCashTotal, 0, ',', '.') }}</strong>
                &middot;
                Transfer: <strong style="color:#0f172a;">Rp {{ number_format($expenseTransferTotal, 0, ',', '.') }}</strong>
            </div>
        </div>
        <div class="fin-cat-list">
            @foreach($categoryBreakdown as $catKey => $catData)
                @php
                    $isActiveCat = ($categoryFilter ?? '') === $catKey;
                    $catToggleUrl = route('admin.expenses.index', array_filter([
                        'tab' => 'pengeluaran',
                        'month' => $isCustomDate ? null : $selectedMonth,
                        'year' => $isCustomDate ? null : $selectedYear,
                        'date_from' => $isCustomDate ? $dateFrom : null,
                        'date_to' => $isCustomDate ? $dateTo : null,
                        'payment_method' => $paymentMethodFilter ?? '',
                        'category' => $isActiveCat ? '' : $catKey,
                    ], fn ($v) => $v !== null && $v !== ''));
                @endphp
                <a href="{{ $catToggleUrl }}" class="fin-cat-row" style="text-decoration:none;display:block;padding:4px 6px;border-radius:6px;background:{{ $isActiveCat ? '#eff6ff' : 'transparent' }};">
                    <div class="fin-cat-head">
                        <span class="fin-cat-name">
                            <strong>{{ $loop->iteration }}.</strong> {{ $catData['label'] }}
                            @if(($catData['count'] ?? 0) > 0)
                                <span style="font-size:11px;color:#64748b;font-weight:500;">({{ $catData['count'] }}x &middot; {{ number_format($catData['share_pct'] ?? 0, 1, ',', '.') }}%)</span>
                            @endif
                        </span>
                        <span class="fin-cat-amt">Rp {{ number_format($catData['amount'], 0, ',', '.') }}</span>
                    </div>
                    <div class="fin-cat-track">
                        <div class="fin-cat-bar bar-blue" style="width: {{ $catData['percentage'] }}%;"></div>
                    </div>
                </a>
            @endforeach
        </div>
    </div>

    <div class="fin-table-card">
        <div style="overflow-x:auto;">
            <table class="fin-table">
                <thead>
                    <tr>
                        <th style="width:45px;text-align:center;">No.</th>
                        <th style="width:110px;">Tanggal</th>
                        <th style="width:160px;">Kategori</th>
                        <th>Keterangan</th>
                        <th style="width:130px;">Nominal</th>
                        <th style="width:90px;">Dibayar</th>
                        <th style="width:125px;text-align:center;">Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($expenses as $exp)
                        <tr>
                            <td style="text-align:center;color:#64748b;font-weight:600;font-size:12px;">{{ $loop->iteration }}</td>
                            <td style="color:#64748b;white-space:nowrap;">{{ $exp->expense_date ? $exp->expense_date->format('d/m/Y') : '-' }}</td>
                            <td>{{ $exp->categoryLabel() }}</td>
                            <td>
                                {{ $exp->description }}
                            </td>
                            <td style="white-space:nowrap;font-weight:600;">Rp {{ number_format($exp->amount, 0, ',', '.') }}</td>
                            <td style="color:#64748b;">{{ $exp->paymentMethodLabel() }}</td>
                            <td style="text-align:center;white-space:nowrap;">
                                <div style="display:inline-flex;align-items:center;gap:4px;justify-content:center;">
                                    {{-- 1. Tombol Lihat / Upload Nota --}}
                                    @if($exp->receipt_path)
                                        <a href="{{ asset('storage/' . $exp->receipt_path) }}" target="_blank" class="btn-action-icon btn-receipt-view" title="Lihat Nota" aria-label="Lihat Nota">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                                <circle cx="12" cy="12" r="3"></circle>
                                            </svg>
                                        </a>
                                    @elseif(! $isManagerReadOnly)
                                        <button type="button" class="btn-action-icon btn-receipt-upload" onclick="openUploadReceiptModal({{ $exp->id }}, 'expense', '{{ addslashes($exp->description) }}')" title="Upload Nota" aria-label="Upload Nota">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                                <polyline points="17 8 12 3 7 8"></polyline>
                                                <line x1="12" y1="3" x2="12" y2="15"></line>
                                            </svg>
                                        </button>
                                    @endif

                                    @if(! $isManagerReadOnly)
                                        {{-- 2. Tombol Edit --}}
                                        <button type="button" class="btn-action-icon btn-edit-item" onclick="openEditExpenseModal({{ json_encode($exp) }})" title="Edit Pengeluaran" aria-label="Edit">
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M12 20h9"/>
                                                <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                                            </svg>
                                        </button>

                                        {{-- 3. Tombol Hapus --}}
                                        <form id="formDeleteExpense-{{ $exp->id }}" action="{{ route('admin.expenses.destroy', $exp) }}" method="POST" style="margin:0;display:inline-block;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" class="btn-del" onclick="confirmDeleteExpense({{ $exp->id }}, {{ json_encode($exp->categoryLabel() . ': ' . $exp->description) }})" title="Hapus" aria-label="Hapus">
                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                    <polyline points="3 6 5 6 21 6"/>
                                                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                                    <line x1="10" y1="11" x2="10" y2="17"/>
                                                    <line x1="14" y1="11" x2="14" y2="17"/>
                                                </svg>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align:center;padding:28px;color:#94a3b8;">
                                <div style="font-size:13.5px;color:#64748b;margin-bottom:6px;">
                                    Belum ada catatan pengeluaran pada periode {{ $periodLabel }}.
                                </div>
                                @php
                                    $yearExpenseCount = \App\Models\Expense::whereYear('expense_date', $selectedYear)->count();
                                @endphp
                                @if($yearExpenseCount > 0 && (string)$selectedMonth !== 'all')
                                    <div style="font-size:12.5px;color:#0284c7;margin-top:8px;">
                                        Terdapat <strong>{{ $yearExpenseCount }} catatan pengeluaran</strong> di tahun {{ $selectedYear }}.
                                        <a href="{{ route('admin.expenses.index', ['year' => $selectedYear, 'month' => 'all', 'tab' => $activeTab]) }}" style="color:#0284c7;font-weight:600;text-decoration:underline;margin-left:4px;">
                                            Tampilkan Semua Bulan ({{ $yearExpenseCount }} Pengeluaran)
                                        </a>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- 2. TAB PEMASUKAN LAIN (Hijau) --}}
<div id="view-pemasukan" style="{{ $activeTab === 'pemasukan' ? '' : 'display:none;' }}">
    <div class="fin-kpi-3">
        <div class="fin-kpi-card">
            <div class="fin-kpi-label">Pemasukan lain {{ $periodWord }}</div>
            <div class="fin-kpi-val">Rp {{ number_format($totalOtherIncome, 0, ',', '.') }}</div>
        </div>
        <div class="fin-kpi-card">
            <div class="fin-kpi-label">Diterima tunai</div>
            <div class="fin-kpi-val">Rp {{ number_format($incomeCashTotal, 0, ',', '.') }}</div>
        </div>
        <div class="fin-kpi-card">
            <div class="fin-kpi-label">Diterima transfer</div>
            <div class="fin-kpi-val">Rp {{ number_format($incomeTransferTotal, 0, ',', '.') }}</div>
        </div>
    </div>

    <div class="fin-cat-card">
        <div class="fin-cat-title">Ringkasan Pemasukan Lain per Kategori ({{ $periodWord }})</div>
        <div class="fin-cat-list">
            @foreach($incomeCategoryBreakdown as $incKey => $catData)
                @php
                    $isActiveIncCat = ($categoryFilter ?? '') === $incKey;
                    $incToggleUrl = route('admin.expenses.index', array_filter([
                        'tab' => 'pemasukan',
                        'month' => $isCustomDate ? null : $selectedMonth,
                        'year' => $isCustomDate ? null : $selectedYear,
                        'date_from' => $isCustomDate ? $dateFrom : null,
                        'date_to' => $isCustomDate ? $dateTo : null,
                        'payment_method' => $paymentMethodFilter ?? '',
                        'category' => $isActiveIncCat ? '' : $incKey,
                    ], fn ($v) => $v !== null && $v !== ''));
                @endphp
                <a href="{{ $incToggleUrl }}" class="fin-cat-row" style="text-decoration:none;display:block;padding:4px 6px;border-radius:6px;background:{{ $isActiveIncCat ? '#ecfdf5' : 'transparent' }};">
                    <div class="fin-cat-head">
                        <span class="fin-cat-name">
                            <strong>{{ $loop->iteration }}.</strong> {{ $catData['label'] }}
                            @if(($catData['count'] ?? 0) > 0)
                                <span style="font-size:11px;color:#64748b;font-weight:500;">({{ $catData['count'] }}x &middot; {{ number_format($catData['share_pct'] ?? 0, 1, ',', '.') }}%)</span>
                            @endif
                        </span>
                        <span class="fin-cat-amt">Rp {{ number_format($catData['amount'], 0, ',', '.') }}</span>
                    </div>
                    <div class="fin-cat-track">
                        <div class="fin-cat-bar bar-green" style="width: {{ $catData['percentage'] }}%;"></div>
                    </div>
                </a>
            @endforeach
        </div>
    </div>

    <div class="fin-table-card">
        <div style="overflow-x:auto;">
            <table class="fin-table">
                <thead>
                    <tr>
                        <th style="width:45px;text-align:center;">No.</th>
                        <th style="width:110px;">Tanggal</th>
                        <th style="width:160px;">Kategori</th>
                        <th>Keterangan</th>
                        <th style="width:130px;">Nominal</th>
                        <th style="width:90px;">Diterima</th>
                        <th style="width:125px;text-align:center;">Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($incomes as $inc)
                        <tr>
                            <td style="text-align:center;color:#64748b;font-weight:600;font-size:12px;">{{ $loop->iteration }}</td>
                            <td style="color:#64748b;white-space:nowrap;">{{ $inc->income_date ? $inc->income_date->format('d/m/Y') : '-' }}</td>
                            <td>{{ $inc->categoryLabel() }}</td>
                            <td>
                                {{ $inc->description }}
                            </td>
                            <td style="white-space:nowrap;font-weight:600;">Rp {{ number_format($inc->amount, 0, ',', '.') }}</td>
                            <td style="color:#64748b;">{{ $inc->paymentMethodLabel() }}</td>
                            <td style="text-align:center;white-space:nowrap;">
                                <div style="display:inline-flex;align-items:center;gap:4px;justify-content:center;">
                                    {{-- 1. Tombol Lihat / Upload Nota --}}
                                    @if($inc->receipt_path)
                                        <a href="{{ asset('storage/' . $inc->receipt_path) }}" target="_blank" class="btn-action-icon btn-receipt-view" title="Lihat Nota" aria-label="Lihat Nota">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                                <circle cx="12" cy="12" r="3"></circle>
                                            </svg>
                                        </a>
                                    @elseif(! $isManagerReadOnly)
                                        <button type="button" class="btn-action-icon btn-receipt-upload" onclick="openUploadReceiptModal({{ $inc->id }}, 'income', '{{ addslashes($inc->description) }}')" title="Upload Nota" aria-label="Upload Nota">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                                <polyline points="17 8 12 3 7 8"></polyline>
                                                <line x1="12" y1="3" x2="12" y2="15"></line>
                                            </svg>
                                        </button>
                                    @endif

                                    @if(! $isManagerReadOnly)
                                        {{-- 2. Tombol Edit --}}
                                        <button type="button" class="btn-action-icon btn-edit-item" onclick="openEditIncomeModal({{ json_encode($inc) }})" title="Edit Pemasukan" aria-label="Edit">
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M12 20h9"/>
                                                <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                                            </svg>
                                        </button>

                                        {{-- 3. Tombol Hapus --}}
                                        <form id="formDeleteIncome-{{ $inc->id }}" action="{{ route('admin.incomes.destroy', $inc) }}" method="POST" style="margin:0;display:inline-block;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" class="btn-del" onclick="confirmDeleteIncome({{ $inc->id }}, {{ json_encode($inc->categoryLabel() . ': ' . $inc->description) }})" title="Hapus" aria-label="Hapus">
                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                    <polyline points="3 6 5 6 21 6"/>
                                                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                                    <line x1="10" y1="11" x2="10" y2="17"/>
                                                    <line x1="14" y1="11" x2="14" y2="17"/>
                                                </svg>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align:center;padding:28px;color:#94a3b8;">
                                Belum ada pemasukan lain pada periode {{ $periodLabel }}.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- 3. TAB SEMUA (Gabungan Ringkas) --}}
<div id="view-semua" style="{{ $activeTab === 'semua' ? '' : 'display:none;' }}">
    <div class="fin-kpi-3">
        <div class="fin-kpi-card">
            <div class="fin-kpi-label">Total pemasukan ({{ $periodWord }})</div>
            <div class="fin-kpi-val" style="color:#15803d;">Rp {{ number_format($totalIncome, 0, ',', '.') }}</div>
        </div>
        <div class="fin-kpi-card">
            <div class="fin-kpi-label">Total pengeluaran ({{ $periodWord }})</div>
            <div class="fin-kpi-val" style="color:#dc2626;">Rp {{ number_format($totalExpenses, 0, ',', '.') }}</div>
        </div>
        <div class="fin-kpi-card">
            <div class="fin-kpi-label">Laba kotor</div>
            <div class="fin-kpi-val">Rp {{ number_format($grossProfit, 0, ',', '.') }}</div>
        </div>
    </div>

    <div class="fin-table-card">
        <div style="overflow-x:auto;">
            <table class="fin-table">
                <thead>
                    <tr>
                        <th style="width:45px;text-align:center;">No.</th>
                        <th style="width:110px;">Tanggal</th>
                        <th style="width:120px;">Jenis</th>
                        <th style="width:160px;">Kategori</th>
                        <th>Keterangan</th>
                        <th style="width:90px;">Metode</th>
                        <th style="width:130px;text-align:right;">Nominal</th>
                        <th style="width:125px;text-align:center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $allRows = collect();
                        foreach ($expenses as $exp) {
                            $allRows->push([
                                'type' => 'expense',
                                'date' => $exp->expense_date,
                                'category_label' => $exp->categoryLabel(),
                                'description' => $exp->description,
                                'amount' => $exp->amount,
                                'payment_method' => $exp->paymentMethodLabel(),
                                'receipt_path' => $exp->receipt_path,
                                'model' => $exp,
                            ]);
                        }
                        foreach ($incomes as $inc) {
                            $allRows->push([
                                'type' => 'income',
                                'date' => $inc->income_date,
                                'category_label' => $inc->categoryLabel(),
                                'description' => $inc->description,
                                'amount' => $inc->amount,
                                'payment_method' => $inc->paymentMethodLabel(),
                                'receipt_path' => $inc->receipt_path,
                                'model' => $inc,
                            ]);
                        }
                        $allRows = $allRows->sortByDesc(fn ($r) => ($r['date'] ? $r['date']->timestamp : 0));
                    @endphp

                    @forelse($allRows as $row)
                        <tr>
                            <td style="text-align:center;color:#64748b;font-weight:600;font-size:12px;">{{ $loop->iteration }}</td>
                            <td style="color:#64748b;white-space:nowrap;">{{ $row['date'] ? $row['date']->format('d/m/Y') : '-' }}</td>
                            <td>
                                @if($row['type'] === 'income')
                                    <span class="tag-in">Pemasukan</span>
                                @else
                                    <span class="tag-out">Pengeluaran</span>
                                @endif
                            </td>
                            <td>{{ $row['category_label'] }}</td>
                            <td>
                                {{ $row['description'] }}
                            </td>
                            <td style="color:#64748b;">{{ $row['payment_method'] }}</td>
                            <td style="text-align:right;white-space:nowrap;font-weight:600;color:{{ $row['type'] === 'income' ? '#15803d' : '#0f172a' }};">
                                {{ $row['type'] === 'income' ? '+' : '-' }} Rp {{ number_format($row['amount'], 0, ',', '.') }}
                            </td>
                            <td style="text-align:center;white-space:nowrap;">
                                <div style="display:inline-flex;align-items:center;gap:4px;justify-content:center;">
                                    {{-- 1. Tombol Lihat / Upload Nota --}}
                                    @if($row['receipt_path'])
                                        <a href="{{ asset('storage/' . $row['receipt_path']) }}" target="_blank" class="btn-action-icon btn-receipt-view" title="Lihat Nota" aria-label="Lihat Nota">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                                <circle cx="12" cy="12" r="3"></circle>
                                            </svg>
                                        </a>
                                    @elseif(! $isManagerReadOnly)
                                        <button type="button" class="btn-action-icon btn-receipt-upload" onclick="openUploadReceiptModal({{ $row['model']->id }}, '{{ $row['type'] }}', '{{ addslashes($row['description']) }}')" title="Upload Nota" aria-label="Upload Nota">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                                <polyline points="17 8 12 3 7 8"></polyline>
                                                <line x1="12" y1="3" x2="12" y2="15"></line>
                                            </svg>
                                        </button>
                                    @endif

                                    @if(! $isManagerReadOnly)
                                        {{-- 2. Tombol Edit --}}
                                        @if($row['type'] === 'income')
                                            <button type="button" class="btn-action-icon btn-edit-item" onclick="openEditIncomeModal({{ json_encode($row['model']) }})" title="Edit Pemasukan" aria-label="Edit">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                                </svg>
                                            </button>
                                        @else
                                            <button type="button" class="btn-action-icon btn-edit-item" onclick="openEditExpenseModal({{ json_encode($row['model']) }})" title="Edit Pengeluaran" aria-label="Edit">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                                </svg>
                                            </button>
                                        @endif

                                        {{-- 3. Tombol Hapus --}}
                                        @if($row['type'] === 'income')
                                            <button type="button" class="btn-del" onclick="confirmDeleteIncome({{ $row['model']->id }}, {{ json_encode($row['category_label'] . ': ' . $row['description']) }})" title="Hapus" aria-label="Hapus">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                            </button>
                                        @else
                                            <button type="button" class="btn-del" onclick="confirmDeleteExpense({{ $row['model']->id }}, {{ json_encode($row['category_label'] . ': ' . $row['description']) }})" title="Hapus" aria-label="Hapus">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                            </button>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align:center;padding:28px;color:#94a3b8;">
                                Belum ada transaksi pada periode {{ $periodLabel }}.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@if(! $isManagerReadOnly)
{{-- Modal Catat Pengeluaran (Seragam dengan Laporan) --}}
<div id="expenseModal" class="modal-backdrop" onclick="if (event.target === this) closeAddExpenseModal()">
    <div class="modal-panel" style="max-width:480px;padding:22px;border-radius:14px;">
        <div class="modal-head">
            <h3>Catat Pengeluaran</h3>
            <button type="button" onclick="closeAddExpenseModal()" class="modal-close-btn">&times;</button>
        </div>

        <form action="{{ route('admin.expenses.store') }}" method="POST" enctype="multipart/form-data">
            @csrf

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px;">
                <div class="form-group" style="margin:0;">
                    <label class="form-label" for="expDate" style="font-size:12.5px;font-weight:600;">Tanggal *</label>
                    <input type="date" id="expDate" name="expense_date" class="form-control" required value="{{ date('Y-m-d') }}">
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label" for="expCategorySelect" style="font-size:12.5px;font-weight:600;">Kategori *</label>
                    <select id="expCategorySelect" name="category" class="form-control" required style="font-size:13px;" onchange="toggleCustomCategory(this, 'expCustomCategoryWrap', 'expCustomCategory')">
                        @foreach($categories as $catKey => $catLabel)
                            <option value="{{ $catKey }}">{{ $catLabel }}</option>
                        @endforeach
                        <option value="__custom__">+ Tambah kategori lain...</option>
                    </select>
                </div>
            </div>

            <div id="expCustomCategoryWrap" style="display:none;margin-bottom:12px;">
                <input type="text" id="expCustomCategory" name="custom_category" class="form-control" maxlength="50" placeholder="Tulis nama kategori baru (contoh: Sewa Ruko, Internet)" style="font-size:12.5px;">
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px;">
                <div class="form-group" style="margin:0;">
                    <label class="form-label" for="expAmount" style="font-size:12.5px;font-weight:600;">Nominal (Rp) *</label>
                    <input type="text" inputmode="numeric" id="expAmount" name="amount" class="form-control" required placeholder="Contoh: 150.000" style="font-size:14px;font-weight:700;" oninput="formatRupiahInput(this)">
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label" for="modalPaymentMethodSelect" style="font-size:12.5px;font-weight:600;">Metode Bayar *</label>
                    <select id="modalPaymentMethodSelect" name="payment_method" class="form-control" required style="font-size:13px;">
                        <option value="tunai">Tunai / Cash</option>
                        <option value="transfer">Transfer Bank</option>
                    </select>
                </div>
            </div>

            <div class="form-group" style="margin-bottom:12px;">
                <label class="form-label" for="expDescription" style="font-size:12.5px;font-weight:600;">Keterangan *</label>
                <input type="text" id="expDescription" name="description" class="form-control" required>
            </div>

            <div class="form-group" style="margin-bottom:18px;">
                <label class="form-label" for="expReceipt" style="font-size:12px;color:#64748b;">Bukti Nota / Kuitansi (Opsional)</label>
                <input type="file" id="expReceipt" name="receipt_file" class="form-control" accept="image/*,application/pdf" style="height:auto;padding:6px 10px;font-size:12px;">
            </div>

            <div style="display:flex;justify-content:flex-end;gap:8px;">
                <button type="button" class="btn btn-outline" onclick="closeAddExpenseModal()" style="height:36px;font-size:12.5px;">Batal</button>
                <button type="submit" class="btn-simple-exp">Simpan Pengeluaran</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Catat Pemasukan Lain (Seragam dengan Laporan) --}}
<div id="incomeModal" class="modal-backdrop" onclick="if (event.target === this) closeAddIncomeModal()">
    <div class="modal-panel" style="max-width:480px;padding:22px;border-radius:14px;">
        <div class="modal-head">
            <h3>Catat Pemasukan Lain</h3>
            <button type="button" onclick="closeAddIncomeModal()" class="modal-close-btn">&times;</button>
        </div>

        <form action="{{ route('admin.incomes.store') }}" method="POST" enctype="multipart/form-data">
            @csrf

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px;">
                <div class="form-group" style="margin:0;">
                    <label class="form-label" for="incDate" style="font-size:12.5px;font-weight:600;">Tanggal *</label>
                    <input type="date" id="incDate" name="income_date" class="form-control" required value="{{ date('Y-m-d') }}">
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label" for="incCategorySelect" style="font-size:12.5px;font-weight:600;">Kategori *</label>
                    <select id="incCategorySelect" name="category" class="form-control" required style="font-size:13px;" onchange="toggleCustomCategory(this, 'incCustomCategoryWrap', 'incCustomCategory')">
                        @foreach($incomeCategories as $incKey => $incLabel)
                            <option value="{{ $incKey }}">{{ $incLabel }}</option>
                        @endforeach
                        <option value="__custom__">+ Tambah kategori lain...</option>
                    </select>
                </div>
            </div>

            <div id="incCustomCategoryWrap" style="display:none;margin-bottom:12px;">
                <input type="text" id="incCustomCategory" name="custom_category" class="form-control" maxlength="50" placeholder="Tulis sumber pemasukan baru (contoh: Jual Kardus, Sewa Tempat)" style="font-size:12.5px;">
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px;">
                <div class="form-group" style="margin:0;">
                    <label class="form-label" for="incAmount" style="font-size:12.5px;font-weight:600;">Nominal (Rp) *</label>
                    <input type="text" inputmode="numeric" id="incAmount" name="amount" class="form-control" required placeholder="Contoh: 75.000" style="font-size:14px;font-weight:700;" oninput="formatRupiahInput(this)">
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label" for="modalIncomePaymentMethodSelect" style="font-size:12.5px;font-weight:600;">Metode Bayar *</label>
                    <select id="modalIncomePaymentMethodSelect" name="payment_method" class="form-control" required style="font-size:13px;">
                        <option value="tunai">Tunai / Cash</option>
                        <option value="transfer">Transfer Bank</option>
                    </select>
                </div>
            </div>

            <div class="form-group" style="margin-bottom:12px;">
                <label class="form-label" for="incDescription" style="font-size:12.5px;font-weight:600;">Keterangan *</label>
                <input type="text" id="incDescription" name="description" class="form-control" required>
            </div>

            <div class="form-group" style="margin-bottom:18px;">
                <label class="form-label" for="incReceipt" style="font-size:12px;color:#64748b;">Bukti Kuitansi / Transfer (Opsional)</label>
                <input type="file" id="incReceipt" name="receipt_file" class="form-control" accept="image/*,application/pdf" style="height:auto;padding:6px 10px;font-size:12px;">
            </div>

            <div style="display:flex;justify-content:flex-end;gap:8px;">
                <button type="button" class="btn btn-outline" onclick="closeAddIncomeModal()" style="height:36px;font-size:12.5px;">Batal</button>
                <button type="submit" class="btn-simple-exp" style="background:#15803d;border-color:#15803d;">Simpan Pemasukan</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Upload Nota / Bukti --}}
<div id="uploadReceiptModal" class="modal-backdrop">
    <div class="modal-panel" style="max-width:400px;">
        <div class="modal-head">
            <h3 id="uploadReceiptModalTitle">Unggah Nota / Bukti</h3>
            <button type="button" onclick="closeUploadReceiptModal()" class="modal-close-btn">&times;</button>
        </div>

        <form id="uploadReceiptForm" action="" method="POST" enctype="multipart/form-data">
            @csrf
            <p id="uploadReceiptDesc" style="font-size:12.5px;color:#64748b;margin:0 0 14px 0;"></p>

            <div class="form-group" style="margin-bottom:16px;">
                <label class="form-label" for="receiptFileInput" style="font-size:12.5px;font-weight:600;">Pilih Foto / Dokumen Nota</label>
                <input type="file" id="receiptFileInput" name="receipt_file" class="form-control" accept="image/*,application/pdf" required style="height:auto;padding:8px 10px;font-size:12px;">
                <span style="font-size:11px;color:#94a3b8;display:block;margin-top:4px;">Format didukung: JPG, PNG, WEBP, PDF (Maks 4 MB)</span>
            </div>

            <div style="display:flex;justify-content:flex-end;gap:8px;">
                <button type="button" class="btn btn-outline" onclick="closeUploadReceiptModal()" style="height:34px;font-size:12.5px;">Batal</button>
                <button type="submit" class="btn-simple-exp" style="background:#059669;border-color:#059669;">Unggah Nota</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Edit Pengeluaran --}}
<div id="editExpenseModal" class="modal-backdrop">
    <div class="modal-panel">
        <div class="modal-head">
            <h3>Ubah Catatan Pengeluaran</h3>
            <button type="button" onclick="closeEditExpenseModal()" class="modal-close-btn">&times;</button>
        </div>

        <form id="editExpenseForm" action="" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="form-group" style="margin-bottom:12px;">
                <label class="form-label" for="editExpDate" style="font-size:12.5px;font-weight:600;">Tanggal</label>
                <input type="date" id="editExpDate" name="expense_date" class="form-control" required>
            </div>

            <div class="form-group" style="margin-bottom:12px;">
                <label class="form-label" for="editExpCategorySelect" style="font-size:12.5px;font-weight:600;">Kategori Pengeluaran</label>
                <select id="editExpCategorySelect" name="category" class="form-control" required style="font-size:13px;" onchange="toggleCustomCategory(this, 'editExpCustomCategoryWrap', 'editExpCustomCategory')">
                    @foreach($categories as $catKey => $catLabel)
                        <option value="{{ $catKey }}">{{ $catLabel }}</option>
                    @endforeach
                    <option value="__custom__">+ Tambah kategori lain...</option>
                </select>
                <div id="editExpCustomCategoryWrap" style="display:none;margin-top:8px;">
                    <input type="text" id="editExpCustomCategory" name="custom_category" class="form-control" maxlength="50" placeholder="Tulis untuk apa (contoh: Sewa Ruko, Internet, Iuran RT)" style="font-size:12.5px;">
                </div>
            </div>

            <div class="form-group" style="margin-bottom:12px;">
                <label class="form-label" for="editExpAmount" style="font-size:12.5px;font-weight:600;">Nominal (Rp)</label>
                <input type="text" inputmode="numeric" id="editExpAmount" name="amount" class="form-control" required style="font-size:15px;font-weight:700;" oninput="formatRupiahInput(this)">
            </div>

            <div class="form-group" style="margin-bottom:12px;">
                <label class="form-label" for="editExpDescription" style="font-size:12.5px;font-weight:600;">Keterangan</label>
                <input type="text" id="editExpDescription" name="description" class="form-control" required>
            </div>

            <div class="form-group" style="margin-bottom:12px;">
                <label class="form-label" style="font-size:12.5px;font-weight:600;">Metode Pembayaran</label>
                <input type="hidden" id="editModalPaymentMethod" name="payment_method" value="tunai">
                <div class="segmented-btn-group">
                    <button type="button" id="editBtnPayTunai" class="segmented-btn active" onclick="selectEditPaymentMethod('tunai')">Tunai</button>
                    <button type="button" id="editBtnPayTransfer" class="segmented-btn" onclick="selectEditPaymentMethod('transfer')">Transfer</button>
                </div>
            </div>

            <div class="form-group" style="margin-bottom:16px;">
                <label class="form-label" for="editExpReceipt" style="font-size:12px;color:#64748b;">Ganti Foto Nota / Bukti (Opsional)</label>
                <input type="file" id="editExpReceipt" name="receipt_file" class="form-control" accept="image/*,application/pdf" style="height:auto;padding:6px 10px;font-size:12px;">
                <div id="editExpCurrentReceipt" style="margin-top:6px;font-size:12px;"></div>
            </div>

            <div style="display:flex;justify-content:flex-end;gap:8px;">
                <button type="button" class="btn btn-outline" onclick="closeEditExpenseModal()" style="height:34px;font-size:12.5px;">Batal</button>
                <button type="submit" class="btn-simple-exp">Perbarui</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Edit Pemasukan Lain --}}
<div id="editIncomeModal" class="modal-backdrop">
    <div class="modal-panel">
        <div class="modal-head">
            <h3>Ubah Catatan Pemasukan Lain</h3>
            <button type="button" onclick="closeEditIncomeModal()" class="modal-close-btn">&times;</button>
        </div>

        <form id="editIncomeForm" action="" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="form-group" style="margin-bottom:12px;">
                <label class="form-label" for="editIncDate" style="font-size:12.5px;font-weight:600;">Tanggal</label>
                <input type="date" id="editIncDate" name="income_date" class="form-control" required>
            </div>

            <div class="form-group" style="margin-bottom:12px;">
                <label class="form-label" for="editIncCategorySelect" style="font-size:12.5px;font-weight:600;">Kategori Pemasukan</label>
                <select id="editIncCategorySelect" name="category" class="form-control" required style="font-size:13px;" onchange="toggleCustomCategory(this, 'editIncCustomCategoryWrap', 'editIncCustomCategory')">
                    @foreach($incomeCategories as $incKey => $incLabel)
                        <option value="{{ $incKey }}">{{ $incLabel }}</option>
                    @endforeach
                    <option value="__custom__">+ Tambah kategori lain...</option>
                </select>
                <div id="editIncCustomCategoryWrap" style="display:none;margin-top:8px;">
                    <input type="text" id="editIncCustomCategory" name="custom_category" class="form-control" maxlength="50" placeholder="Tulis sumber pemasukan (contoh: Jual Kardus, Sewa Tempat)" style="font-size:12.5px;">
                </div>
            </div>

            <div class="form-group" style="margin-bottom:12px;">
                <label class="form-label" for="editIncAmount" style="font-size:12.5px;font-weight:600;">Nominal (Rp)</label>
                <input type="text" inputmode="numeric" id="editIncAmount" name="amount" class="form-control" required style="font-size:15px;font-weight:700;" oninput="formatRupiahInput(this)">
            </div>

            <div class="form-group" style="margin-bottom:12px;">
                <label class="form-label" for="editIncDescription" style="font-size:12.5px;font-weight:600;">Keterangan</label>
                <input type="text" id="editIncDescription" name="description" class="form-control" required>
            </div>

            <div class="form-group" style="margin-bottom:12px;">
                <label class="form-label" style="font-size:12.5px;font-weight:600;">Metode Penerimaan</label>
                <input type="hidden" id="editModalIncomePaymentMethod" name="payment_method" value="tunai">
                <div class="segmented-btn-group">
                    <button type="button" id="editBtnIncTunai" class="segmented-btn active" onclick="selectEditIncomePaymentMethod('tunai')">Tunai</button>
                    <button type="button" id="editBtnIncTransfer" class="segmented-btn" onclick="selectEditIncomePaymentMethod('transfer')">Transfer</button>
                </div>
            </div>

            <div class="form-group" style="margin-bottom:16px;">
                <label class="form-label" for="editIncReceipt" style="font-size:12px;color:#64748b;">Ganti Foto Nota / Bukti (Opsional)</label>
                <input type="file" id="editIncReceipt" name="receipt_file" class="form-control" accept="image/*,application/pdf" style="height:auto;padding:6px 10px;font-size:12px;">
                <div id="editIncCurrentReceipt" style="margin-top:6px;font-size:12px;"></div>
            </div>

            <div style="display:flex;justify-content:flex-end;gap:8px;">
                <button type="button" class="btn btn-outline" onclick="closeEditIncomeModal()" style="height:34px;font-size:12.5px;">Batal</button>
                <button type="submit" class="btn-simple-inc">Perbarui</button>
            </div>
        </form>
    </div>
</div>

<script>
    function toggleCustomCategory(selectEl, wrapId, inputId) {
        const wrap = document.getElementById(wrapId);
        const inp = document.getElementById(inputId);
        if (!wrap || !inp) return;
        const isCustom = selectEl && selectEl.value === '__custom__';
        wrap.style.display = isCustom ? 'block' : 'none';
        inp.required = isCustom;
        if (isCustom) {
            inp.focus();
        } else {
            inp.value = '';
        }
    }

    function formatRupiahInput(el) {
        if (!el) return;
        let raw = el.value.replace(/[^\d]/g, '');
        el.value = raw ? new Intl.NumberFormat('id-ID').format(raw) : '';
    }

    function clearDateInputsAndSubmit(form) {
        if (!form) return;
        form.querySelectorAll('.fin-date-inp').forEach(function(el) { el.value = ''; });
        form.submit();
    }

    function switchMode(mode) {
        const vExp = document.getElementById('view-pengeluaran');
        const vInc = document.getElementById('view-pemasukan');
        const vAll = document.getElementById('view-semua');

        if (vExp) vExp.style.display = (mode === 'pengeluaran') ? '' : 'none';
        if (vInc) vInc.style.display = (mode === 'pemasukan') ? '' : 'none';
        if (vAll) vAll.style.display = (mode === 'semua') ? '' : 'none';

        const bExp = document.getElementById('btnModePengeluaran');
        const bInc = document.getElementById('btnModePemasukan');
        const bAll = document.getElementById('btnModeSemua');

        if (bExp) bExp.classList.toggle('active-pengeluaran', mode === 'pengeluaran');
        if (bInc) bInc.classList.toggle('active-pemasukan', mode === 'pemasukan');
        if (bAll) bAll.classList.toggle('active-semua', mode === 'semua');

        const tabInput = document.getElementById('filterTabInput');
        if (tabInput) tabInput.value = mode;

        if (window.history && window.history.replaceState) {
            const url = new URL(window.location.href);
            url.searchParams.set('tab', mode);
            window.history.replaceState({}, '', url.toString());
        }
    }

    function openAddExpenseModal() {
        const modal = document.getElementById('expenseModal');
        if (modal) modal.style.display = 'flex';
        const amount = document.getElementById('expAmount');
        if (amount) amount.value = '';
        const desc = document.getElementById('expDescription');
        if (desc) { desc.value = ''; desc.focus(); }
    }

    function closeAddExpenseModal() {
        const modal = document.getElementById('expenseModal');
        if (modal) modal.style.display = 'none';
    }

    function openAddIncomeModal() {
        const modal = document.getElementById('incomeModal');
        if (modal) modal.style.display = 'flex';
        const amount = document.getElementById('incAmount');
        if (amount) amount.value = '';
        const desc = document.getElementById('incDescription');
        if (desc) { desc.value = ''; desc.focus(); }
    }

    function closeAddIncomeModal() {
        const modal = document.getElementById('incomeModal');
        if (modal) modal.style.display = 'none';
    }

    function selectPaymentMethod(method) {
        document.getElementById('modalPaymentMethod').value = method;
        document.getElementById('btnPayTunai').classList.toggle('active', method === 'tunai');
        document.getElementById('btnPayTransfer').classList.toggle('active', method === 'transfer');
    }

    function selectIncomePaymentMethod(method) {
        document.getElementById('modalIncomePaymentMethod').value = method;
        document.getElementById('btnIncTunai').classList.toggle('active', method === 'tunai');
        document.getElementById('btnIncTransfer').classList.toggle('active', method === 'transfer');
    }

    function confirmDeleteExpense(id, label) {
        if (confirm('Hapus catatan pengeluaran: "' + label + '"?')) {
            document.getElementById('formDeleteExpense-' + id).submit();
        }
    }

    function confirmDeleteIncome(id, label) {
        if (confirm('Hapus catatan pemasukan: "' + label + '"?')) {
            document.getElementById('formDeleteIncome-' + id).submit();
        }
    }

    function openUploadReceiptModal(id, type, desc) {
        const modal = document.getElementById('uploadReceiptModal');
        const form = document.getElementById('uploadReceiptForm');
        const title = document.getElementById('uploadReceiptModalTitle');
        const descEl = document.getElementById('uploadReceiptDesc');
        const fileInput = document.getElementById('receiptFileInput');

        if (type === 'income') {
            title.textContent = 'Unggah Nota Pemasukan';
            form.action = "{{ url('admin/pemasukan') }}/" + id + "/upload-nota";
        } else {
            title.textContent = 'Unggah Nota Pengeluaran';
            form.action = "{{ url('admin/pengeluaran') }}/" + id + "/upload-nota";
        }

        if (descEl) descEl.textContent = 'Transaksi: ' + (desc || '-');
        if (fileInput) fileInput.value = '';
        if (modal) modal.style.display = 'flex';
    }

    function closeUploadReceiptModal() {
        const modal = document.getElementById('uploadReceiptModal');
        if (modal) modal.style.display = 'none';
    }

    function openEditExpenseModal(exp) {
        const modal = document.getElementById('editExpenseModal');
        const form = document.getElementById('editExpenseForm');
        form.action = "{{ url('admin/pengeluaran') }}/" + exp.id;

        document.getElementById('editExpDate').value = exp.expense_date ? exp.expense_date.substring(0, 10) : '';
        document.getElementById('editExpCategorySelect').value = exp.category || 'lainnya';
        document.getElementById('editExpAmount').value = new Intl.NumberFormat('id-ID').format(exp.amount || 0);
        document.getElementById('editExpDescription').value = exp.description || '';
        selectEditPaymentMethod(exp.payment_method === 'transfer' ? 'transfer' : 'tunai');

        const curReceipt = document.getElementById('editExpCurrentReceipt');
        if (exp.receipt_path) {
            curReceipt.innerHTML = '<span style="color:#0284c7;">Sudah ada nota terunggah:</span> <a href="{{ asset('storage') }}/' + exp.receipt_path + '" target="_blank" style="color:#0284c7;text-decoration:underline;font-weight:600;">Lihat Nota Saat Ini</a>';
        } else {
            curReceipt.innerHTML = '<span style="color:#94a3b8;">Belum ada nota terunggah.</span>';
        }

        if (modal) modal.style.display = 'flex';
    }

    function closeEditExpenseModal() {
        const modal = document.getElementById('editExpenseModal');
        if (modal) modal.style.display = 'none';
    }

    function selectEditPaymentMethod(method) {
        document.getElementById('editModalPaymentMethod').value = method;
        document.getElementById('editBtnPayTunai').classList.toggle('active', method === 'tunai');
        document.getElementById('editBtnPayTransfer').classList.toggle('active', method === 'transfer');
    }

    function openEditIncomeModal(inc) {
        const modal = document.getElementById('editIncomeModal');
        const form = document.getElementById('editIncomeForm');
        form.action = "{{ url('admin/pemasukan') }}/" + inc.id;

        document.getElementById('editIncDate').value = inc.income_date ? inc.income_date.substring(0, 10) : '';
        document.getElementById('editIncCategorySelect').value = inc.category || 'lainnya';
        document.getElementById('editIncAmount').value = new Intl.NumberFormat('id-ID').format(inc.amount || 0);
        document.getElementById('editIncDescription').value = inc.description || '';
        selectEditIncomePaymentMethod(inc.payment_method === 'transfer' ? 'transfer' : 'tunai');

        const curReceipt = document.getElementById('editIncCurrentReceipt');
        if (inc.receipt_path) {
            curReceipt.innerHTML = '<span style="color:#15803d;">Sudah ada nota terunggah:</span> <a href="{{ asset('storage') }}/' + inc.receipt_path + '" target="_blank" style="color:#15803d;text-decoration:underline;font-weight:600;">Lihat Nota Saat Ini</a>';
        } else {
            curReceipt.innerHTML = '<span style="color:#94a3b8;">Belum ada nota terunggah.</span>';
        }

        if (modal) modal.style.display = 'flex';
    }

    function closeEditIncomeModal() {
        const modal = document.getElementById('editIncomeModal');
        if (modal) modal.style.display = 'none';
    }

    function selectEditIncomePaymentMethod(method) {
        document.getElementById('editModalIncomePaymentMethod').value = method;
        document.getElementById('editBtnIncTunai').classList.toggle('active', method === 'tunai');
        document.getElementById('editBtnIncTransfer').classList.toggle('active', method === 'transfer');
    }

    window.addEventListener('click', function(e) {
        if (e.target === document.getElementById('expenseModal')) closeAddExpenseModal();
        if (e.target === document.getElementById('incomeModal')) closeAddIncomeModal();
        if (e.target === document.getElementById('uploadReceiptModal')) closeUploadReceiptModal();
        if (e.target === document.getElementById('editExpenseModal')) closeEditExpenseModal();
        if (e.target === document.getElementById('editIncomeModal')) closeEditIncomeModal();
    });
</script>
@endif
@endsection
