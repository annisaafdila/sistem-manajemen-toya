@extends('admin.layout')

@section('title', 'Monitoring Tangki & Produksi Galon')

@section('content')
@php
    $isManagerReadOnly = auth()->user() && method_exists(auth()->user(), 'isManager') && auth()->user()->isManager();
@endphp

<style>
    .tank-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        margin-bottom: 16px;
    }
    .tank-title {
        font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
        font-size: 22px;
        font-weight: 700;
        color: #0f172a;
        margin: 0 0 3px 0;
        letter-spacing: -0.3px;
    }
    .tank-subtitle {
        font-size: 13px;
        color: #64748b;
        margin: 0;
    }
    .tank-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }
    .tank-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 12px;
        margin-bottom: 16px;
    }
    .tank-kpi-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 14px 16px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
    }
    .tank-kpi-card.accent-blue { border-left: 3px solid #1d6fe8; }
    .tank-kpi-card.accent-green { border-left: 3px solid #16a34a; }
    .tank-kpi-label {
        font-size: 12px;
        font-weight: 600;
        color: #64748b;
        margin-bottom: 4px;
    }
    .tank-kpi-val {
        font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
        font-size: 20px;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.2;
    }
    .tank-kpi-sub {
        font-size: 11.5px;
        color: #64748b;
        margin-top: 3px;
    }
    .tank-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
        overflow: clip;
    }
    .tank-card-head {
        position: sticky;
        top: 0;
        z-index: 30;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        padding: 14px 18px;
        background: rgba(255, 255, 255, 0.96);
        backdrop-filter: blur(6px);
        -webkit-backdrop-filter: blur(6px);
        border-bottom: 1px solid #e2e8f0;
    }
    .tank-filter-row {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }
    .tank-select {
        height: 36px;
        padding: 0 10px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        background: #ffffff;
        font-size: 12.5px;
        color: #0f172a;
        font-family: inherit;
    }
    table.tank-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 12.5px;
    }
    table.tank-table thead th {
        text-align: left;
        padding: 10px 12px;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        font-size: 11px;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.3px;
    }
    table.tank-table tbody td {
        padding: 12px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
        color: #1e293b;
    }
    table.tank-table tbody tr:last-child td {
        border-bottom: none;
    }
    table.tank-table tbody tr:hover td {
        background: #f8fafc;
    }
    table.tank-table tfoot td {
        padding: 12px;
        background: #f8fafc;
        border-top: 2px solid #e2e8f0;
        font-weight: 700;
        color: #0f172a;
        vertical-align: middle;
    }
    .tank-pivot-tabs {
        display: inline-flex;
        align-items: center;
        background: #f1f5f9;
        padding: 3px;
        border-radius: 8px;
        gap: 3px;
    }
    .tank-pivot-tab {
        border: none;
        background: transparent;
        color: #475569;
        font-size: 12px;
        font-weight: 600;
        padding: 5px 12px;
        border-radius: 6px;
        cursor: pointer;
        font-family: inherit;
        transition: all 0.15s ease;
    }
    .tank-pivot-tab.is-active {
        background: #ffffff;
        color: #1d6fe8;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.08);
    }
    .tank-avg-pill {
        display: inline-flex;
        align-items: baseline;
        gap: 4px;
        padding: 3px 10px;
        border-radius: 999px;
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        color: #1d4ed8;
        font-weight: 800;
        font-size: 13px;
        white-space: nowrap;
    }
    .tank-table-wrap {
        width: 100%;
        overflow-x: auto;
    }
    .tank-badge {
        display: inline-flex;
        align-items: center;
        padding: 2px 8px;
        border-radius: 999px;
        font-size: 10.5px;
        font-weight: 700;
        white-space: nowrap;
    }
    .tank-badge-ongoing {
        background: #eff6ff;
        color: #1d4ed8;
        border: 1px solid #bfdbfe;
    }
    .tank-badge-done {
        background: #ecfdf5;
        color: #047857;
        border: 1px solid #a7f3d0;
    }
    .tank-bar-bg {
        width: 100%;
        max-width: 150px;
        height: 7px;
        background: #e2e8f0;
        border-radius: 999px;
        overflow: hidden;
        margin-top: 5px;
    }
    .tank-bar-fill {
        height: 100%;
        border-radius: 999px;
        background: #1d6fe8;
    }
    .tank-bar-fill.is-high { background: #16a34a; }
    .tank-bar-fill.is-warn { background: #f59e0b; }
    .tank-icon-btn {
        width: 30px;
        height: 30px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 7px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #334155;
        cursor: pointer;
        text-decoration: none;
        transition: all 0.15s ease;
    }
    .tank-icon-btn:hover {
        background: #f1f5f9;
        border-color: #94a3b8;
        color: #0f172a;
    }
    .tank-icon-btn.is-del {
        border-color: #fca5a5;
        color: #dc2626;
    }
    .tank-icon-btn.is-del:hover {
        background: #fef2f2;
    }
    .tank-modal-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.45);
        display: none;
        align-items: center;
        justify-content: center;
        padding: 16px;
        z-index: 1200;
    }
    .tank-modal-box {
        width: 100%;
        max-width: 480px;
        background: #ffffff;
        border-radius: 14px;
        padding: 20px 22px;
        box-shadow: 0 20px 45px rgba(15, 23, 42, 0.22);
    }
    .tank-quick-vol {
        display: inline-flex;
        gap: 6px;
        margin-top: 6px;
        flex-wrap: wrap;
    }
    .tank-vol-chip {
        padding: 3px 9px;
        border-radius: 999px;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #334155;
        font-size: 11px;
        font-weight: 600;
        cursor: pointer;
    }
    .tank-vol-chip:hover {
        background: #eff6ff;
        border-color: #60a5fa;
        color: #1d4ed8;
    }
    .tank-mob-toggle-btn,
    .tank-mobile-detail-row {
        display: none;
    }
    @media (max-width: 960px) {
        .tank-kpi-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    @media (max-width: 768px) {
        .tank-kpi-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
            gap: 8px;
        }
        .tank-kpi-card {
            padding: 11px 13px;
        }
        .tank-kpi-val {
            font-size: 16px;
        }
        .tank-card-head {
            padding: 10px 12px;
            gap: 8px;
        }
        .tank-filter-row {
            width: 100%;
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 6px;
        }
        .tank-select {
            width: 100%;
            height: 36px;
            font-size: 12px;
        }

        /* Tabel Riwayat Tangki 1-Baris Ringkas + Expand Detail (v) di Mobile (≤768px); di laptop (>768px) tetap penuh 7 kolom */
        #tankPanelHistory.tank-table-wrap {
            overflow-x: visible !important;
        }
        #tankPanelHistory table.tank-table {
            width: 100% !important;
            table-layout: fixed;
        }
        #tankPanelHistory table.tank-table thead th:nth-child(3),
        #tankPanelHistory table.tank-table thead th:nth-child(5),
        #tankPanelHistory table.tank-table tbody tr.tank-data-row > td:nth-child(3),
        #tankPanelHistory table.tank-table tbody tr.tank-data-row > td:nth-child(5) {
            display: none !important;
        }
        #tankPanelHistory table.tank-table thead th {
            padding: 8px 4px !important;
            font-size: 10px;
            width: auto !important;
            min-width: 0 !important;
        }
        #tankPanelHistory table.tank-table thead th:nth-child(7) {
            text-align: center !important;
            font-size: 0 !important;
        }
        #tankPanelHistory table.tank-table tbody tr.tank-data-row > td {
            padding: 9px 4px !important;
            font-size: 11.5px !important;
            width: auto !important;
            min-width: 0 !important;
            white-space: normal !important;
            word-break: break-word;
            vertical-align: middle;
        }
        #tankPanelHistory table.tank-table thead th:nth-child(1),
        #tankPanelHistory table.tank-table tbody tr.tank-data-row > td:nth-child(1) { width: 8% !important; text-align: center !important; }
        #tankPanelHistory table.tank-table thead th:nth-child(2),
        #tankPanelHistory table.tank-table tbody tr.tank-data-row > td:nth-child(2) { width: 25% !important; }
        #tankPanelHistory table.tank-table thead th:nth-child(4),
        #tankPanelHistory table.tank-table tbody tr.tank-data-row > td:nth-child(4) { width: 24% !important; }
        #tankPanelHistory table.tank-table thead th:nth-child(6),
        #tankPanelHistory table.tank-table tbody tr.tank-data-row > td:nth-child(6) { width: 31% !important; }
        #tankPanelHistory table.tank-table thead th:nth-child(7),
        #tankPanelHistory table.tank-table tbody tr.tank-data-row > td:nth-child(7) { width: 12% !important; text-align: center !important; }

        #tankPanelHistory table.tank-table tbody tr.tank-data-row > td:nth-child(7) .tank-actions-wrap {
            display: none !important;
        }
        .tank-mob-toggle-btn {
            display: inline-flex !important;
            align-items: center;
            justify-content: center;
            width: 28px;
            height: 28px;
            border-radius: 7px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            color: #475569;
            cursor: pointer;
            padding: 0;
            transition: background 0.15s ease, border-color 0.15s ease, color 0.15s ease;
        }
        .tank-mob-toggle-btn svg {
            transition: transform 0.2s ease;
        }
        .tank-mob-toggle-btn.is-open {
            background: #eff6ff;
            border-color: #93c5fd;
            color: #1d6fe8;
        }
        .tank-mob-toggle-btn.is-open svg {
            transform: rotate(180deg);
        }
        .tank-mobile-detail-row.is-open {
            display: table-row !important;
        }
        .tank-mobile-detail-cell {
            background: #f8fafc;
            padding: 10px 12px !important;
            border-bottom: 1px solid #e2e8f0;
        }
        .tank-mob-detail-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px 12px;
            margin-bottom: 10px;
            font-size: 11.5px;
        }
        .tank-mob-detail-lbl {
            font-size: 10px;
            font-weight: 600;
            color: #64748b;
            margin-bottom: 2px;
        }
        .tank-mob-detail-val {
            font-weight: 600;
            color: #0f172a;
            word-break: break-word;
        }
        .tank-mob-detail-actions {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
            padding-top: 8px;
            border-top: 1px dashed #cbd5e1;
        }
    }
</style>

<div class="tank-header">
    <div>
        <h1 class="tank-title">Monitoring Tangki</h1>
    </div>

    <div class="tank-actions">
        @if(! $isManagerReadOnly)
            @if($unsyncedExpensesCount > 0)
                <form action="{{ route('admin.tank-monitoring.sync-expenses') }}" method="POST" style="margin:0;">
                    @csrf
                    <button type="submit" class="btn btn-outline" style="height:36px;font-size:12.5px;border-color:#cbd5e1;color:#334155;background:#ffffff;">
                        Sinkron Pengeluaran ({{ $unsyncedExpensesCount }})
                    </button>
                </form>
            @endif

            <button type="button" class="btn btn-primary" style="height:36px;font-size:12.5px;padding:0 14px;" onclick="openCreateTankModal()">
                + Isi Tangki
            </button>
        @endif
    </div>
</div>

{{-- 4 Kartu KPI Ringkas --}}
<div class="tank-kpi-grid">
    <div class="tank-kpi-card accent-blue">
        <div class="tank-kpi-label">Rata-rata 1 Tangki</div>
        <div class="tank-kpi-val" style="color:#1d6fe8;">
            {{ number_format($summary['avg_gallons_per_tank'], 1, ',', '.') }} <span style="font-size:13px;font-weight:600;color:#64748b;">galon</span>
        </div>
        <div class="tank-kpi-sub">
            @if(($summary['completed_refills'] ?? 0) > 0)
                ~{{ number_format($summary['avg_days_per_tank'] ?? 0, 1, ',', '.') }} hari/tangki &middot; {{ $summary['completed_refills'] }} tangki selesai
            @else
                ~{{ number_format($summary['avg_days_per_tank'] ?? 0, 1, ',', '.') }} hari/tangki
            @endif
        </div>
    </div>

    <div class="tank-kpi-card">
        <div class="tank-kpi-label">Isi Tangki</div>
        <div class="tank-kpi-val">{{ number_format($summary['total_refills'], 0, ',', '.') }} <span style="font-size:13px;font-weight:600;color:#64748b;">kali</span></div>
        <div class="tank-kpi-sub">Total {{ number_format($summary['total_gallons'], 0, ',', '.') }} galon</div>
    </div>

    <div class="tank-kpi-card">
        <div class="tank-kpi-label">Biaya Tangki</div>
        <div class="tank-kpi-val">Rp {{ number_format($summary['total_cost'], 0, ',', '.') }}</div>
        <div class="tank-kpi-sub">Biaya air Rp {{ number_format($summary['avg_cost_per_gallon'] ?? 0, 0, ',', '.') }} / galon</div>
    </div>

    <div class="tank-kpi-card accent-green">
        <div class="tank-kpi-label">Total Omzet</div>
        <div class="tank-kpi-val" style="color:#15803d;">Rp {{ number_format($summary['total_revenue'], 0, ',', '.') }}</div>
        <div class="tank-kpi-sub">Rata-rata Rp {{ number_format($summary['avg_revenue_per_tank'] ?? 0, 0, ',', '.') }} / tangki</div>
    </div>
</div>

{{-- 1 Kartu Utama dengan Menu Tab: Riwayat Tangki | Pivot per Bulan --}}
<div class="tank-card">
    <div class="tank-card-head">
        <div class="tank-pivot-tabs" role="tablist" aria-label="Tampilan data tangki">
            <button type="button" id="tankTabHistory" class="tank-pivot-tab is-active" onclick="switchTankView('history')">Riwayat Tangki</button>
            <button type="button" id="tankTabPivot" class="tank-pivot-tab" onclick="switchTankView('pivot')">Pivot per Bulan</button>
        </div>

        <form action="{{ route('admin.tank-monitoring.index') }}" method="GET" class="tank-filter-row" data-no-loading="true">
            <select name="month" class="tank-select" onchange="this.form.submit()" aria-label="Filter bulan">
                <option value="">Semua bulan</option>
                @foreach($monthOptions as $mNum => $mName)
                    <option value="{{ $mNum }}" {{ (int) ($selectedMonth ?? 0) === (int) $mNum ? 'selected' : '' }}>{{ $mName }}</option>
                @endforeach
            </select>

            <select name="year" class="tank-select" onchange="this.form.submit()" aria-label="Filter tahun">
                <option value="">Semua tahun</option>
                @foreach($availableYears as $yr)
                    <option value="{{ $yr }}" {{ (int) ($selectedYear ?? 0) === (int) $yr ? 'selected' : '' }}>{{ $yr }}</option>
                @endforeach
            </select>

            @if($selectedMonth || $selectedYear)
                <a href="{{ route('admin.tank-monitoring.index') }}" class="btn btn-sm btn-outline" style="height:36px;display:inline-flex;align-items:center;">Reset</a>
            @endif
        </form>
    </div>

    @if(empty($cycles))
        <div style="padding:36px 20px;text-align:center;color:#64748b;">
            <div style="font-size:14px;font-weight:600;color:#0f172a;margin-bottom:8px;">Belum ada data pengisian tangki</div>
            @if(! $isManagerReadOnly)
                <button type="button" class="btn btn-primary" onclick="openCreateTankModal()">+ Isi Tangki</button>
            @endif
        </div>
    @else
        {{-- Panel 1: Riwayat Tangki --}}
        <div id="tankPanelHistory" class="tank-table-wrap">
            <table class="tank-table">
            <thead>
                <tr>
                    <th style="width:48px;text-align:center;">No</th>
                    <th>Tangki</th>
                    <th>Periode</th>
                    <th>Hasil Galon</th>
                    <th>Pemakaian</th>
                    <th>Omzet</th>
                    <th style="text-align:right;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($cycles as $c)
                    @php
                        $refill = $c['refill'];
                        $barWidth = min(100, max(0, $c['yield_percent']));
                        $barClass = $c['yield_percent'] >= 80 ? 'is-high' : ($c['yield_percent'] >= 50 ? '' : 'is-warn');
                    @endphp
                    <tr class="tank-data-row">
                        <td style="text-align:center;color:#64748b;font-weight:600;">{{ $loop->iteration }}</td>
                        <td>
                            <div style="font-weight:700;color:#0f172a;">Tangki #{{ $c['sequence'] }}</div>
                            <div style="font-size:11.5px;color:#64748b;">
                                {{ number_format($refill->tank_volume_liters, 0, ',', '.') }} L
                                @if(($c['tank_units'] ?? 1) > 1)
                                    ({{ $c['tank_units'] }} tangki)
                                @endif
                            </div>
                        </td>

                        <td>
                            <div style="font-weight:600;color:#0f172a;">
                                {{ $c['start_label'] }} – {{ $c['is_ongoing'] ? 'Sekarang' : $c['end_label'] }}
                            </div>
                            <div style="margin-top:3px;">
                                @if($c['is_ongoing'])
                                    <span class="tank-badge tank-badge-ongoing">Berjalan &middot; {{ $c['duration_days'] }} hari</span>
                                @else
                                    <span class="tank-badge tank-badge-done">Selesai &middot; {{ $c['duration_days'] }} hari</span>
                                @endif
                            </div>
                        </td>

                        <td>
                            <div style="font-size:15px;font-weight:800;color:#1d6fe8;">
                                {{ number_format($c['total_gallons'], 0, ',', '.') }} <span style="font-size:12px;font-weight:600;color:#475569;">galon</span>
                            </div>
                            @if(($c['tank_units'] ?? 1) > 1)
                                <div style="font-size:11px;color:#64748b;margin-top:2px;">
                                    ~{{ number_format($c['gallons_per_tank'] ?? 0, 0, ',', '.') }} galon / tangki
                                </div>
                            @endif
                        </td>

                        <td>
                            <div style="font-weight:700;color:#0f172a;font-size:12.5px;">
                                {{ number_format($c['yield_percent'], 1, ',', '.') }}%
                            </div>
                            <div class="tank-bar-bg" style="max-width:110px;">
                                <div class="tank-bar-fill {{ $barClass }}" style="width: {{ $barWidth }}%;"></div>
                            </div>
                        </td>

                        <td>
                            <div style="font-weight:700;color:#15803d;">Rp {{ number_format($c['total_revenue'], 0, ',', '.') }}</div>
                            <div style="font-size:11.5px;color:#64748b;">Biaya Rp {{ number_format($refill->cost, 0, ',', '.') }}</div>
                        </td>

                        <td style="text-align:right;white-space:nowrap;">
                            <div class="tank-actions-wrap" style="display:inline-flex;align-items:center;gap:5px;">
                                <a href="{{ route('admin.orders.index', ['date_from' => $c['start_date'], 'date_to' => $c['end_date']]) }}"
                                   class="tank-icon-btn"
                                   title="Lihat daftar pesanan pada periode tangki ini"
                                   aria-label="Lihat Pesanan">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                </a>

                                @if(! $isManagerReadOnly)
                                    <button type="button"
                                            class="tank-icon-btn"
                                            onclick="openEditTankModal({{ json_encode([
                                                'id' => $refill->id,
                                                'refill_date' => $c['start_date'],
                                                'tank_volume_liters' => $refill->tank_volume_liters,
                                                'cost' => $refill->cost,
                                                'supplier_name' => $refill->supplier_name ?? '',
                                                'notes' => $refill->notes ?? '',
                                                'update_url' => route('admin.tank-monitoring.update', $refill),
                                            ]) }})"
                                            title="Edit Pengisian Tangki"
                                            aria-label="Edit">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M12 20h9"></path>
                                            <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path>
                                        </svg>
                                    </button>

                                    <form id="deleteTankForm-{{ $refill->id }}" action="{{ route('admin.tank-monitoring.destroy', $refill) }}" method="POST" style="margin:0;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="button"
                                                class="tank-icon-btn is-del"
                                                onclick="confirmDeleteTank({{ $refill->id }}, '{{ $c['start_label'] }}')"
                                                title="Hapus Pengisian Tangki"
                                                aria-label="Hapus">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                <polyline points="3 6 5 6 21 6"></polyline>
                                                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                            </svg>
                                        </button>
                                    </form>
                                @endif
                            </div>

                            {{-- Tombol Panah Expand Detail (hanya tampil di Mobile ≤768px) --}}
                            <button type="button"
                                    class="tank-mob-toggle-btn"
                                    onclick="toggleMobileTankDetail({{ $refill->id }}, this)"
                                    aria-expanded="false"
                                    aria-label="Lihat detail tangki"
                                    title="Lihat detail">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <polyline points="6 9 12 15 18 9"></polyline>
                                </svg>
                            </button>
                        </td>
                    </tr>

                    {{-- Baris Expand Detail Khusus Mobile (≤768px) --}}
                    <tr id="tankMobDetail-{{ $refill->id }}" class="tank-mobile-detail-row">
                        <td colspan="7" class="tank-mobile-detail-cell">
                            <div class="tank-mob-detail-grid">
                                <div style="grid-column:1 / -1;">
                                    <div class="tank-mob-detail-lbl">Periode</div>
                                    <div class="tank-mob-detail-val">
                                        {{ $c['start_label'] }} – {{ $c['is_ongoing'] ? 'Sekarang' : $c['end_label'] }}
                                        @if($c['is_ongoing'])
                                            <span class="tank-badge tank-badge-ongoing" style="margin-left:4px;">Berjalan &middot; {{ $c['duration_days'] }} hari</span>
                                        @else
                                            <span class="tank-badge tank-badge-done" style="margin-left:4px;">Selesai &middot; {{ $c['duration_days'] }} hari</span>
                                        @endif
                                    </div>
                                </div>
                                <div>
                                    <div class="tank-mob-detail-lbl">Pemakaian</div>
                                    <div class="tank-mob-detail-val">{{ number_format($c['yield_percent'], 1, ',', '.') }}%</div>
                                    <div class="tank-bar-bg" style="max-width:110px;">
                                        <div class="tank-bar-fill {{ $barClass }}" style="width: {{ $barWidth }}%;"></div>
                                    </div>
                                </div>
                                <div>
                                    <div class="tank-mob-detail-lbl">Biaya Tangki</div>
                                    <div class="tank-mob-detail-val">Rp {{ number_format($refill->cost, 0, ',', '.') }}</div>
                                </div>
                                @if(! empty($refill->notes))
                                    <div style="grid-column:1 / -1;">
                                        <div class="tank-mob-detail-lbl">Catatan</div>
                                        <div class="tank-mob-detail-val" style="font-weight:500;color:#475569;">{{ $refill->notes }}</div>
                                    </div>
                                @endif
                            </div>
                            <div class="tank-mob-detail-actions">
                                <a href="{{ route('admin.orders.index', ['date_from' => $c['start_date'], 'date_to' => $c['end_date']]) }}"
                                   class="btn btn-sm btn-outline"
                                   style="background:#ffffff;font-size:11.5px;padding:4px 10px;">
                                    Lihat Pesanan
                                </a>
                                @if(! $isManagerReadOnly)
                                    <button type="button"
                                            class="btn btn-sm btn-outline"
                                            style="background:#ffffff;font-size:11.5px;padding:4px 10px;"
                                            onclick="openEditTankModal({{ json_encode([
                                                'id' => $refill->id,
                                                'refill_date' => $c['start_date'],
                                                'tank_volume_liters' => $refill->tank_volume_liters,
                                                'cost' => $refill->cost,
                                                'supplier_name' => $refill->supplier_name ?? '',
                                                'notes' => $refill->notes ?? '',
                                                'update_url' => route('admin.tank-monitoring.update', $refill),
                                            ]) }})">
                                        Edit
                                    </button>
                                    <button type="button"
                                            class="btn btn-sm btn-outline"
                                            style="background:#ffffff;border-color:#fca5a5;color:#dc2626;font-size:11.5px;padding:4px 10px;"
                                            onclick="confirmDeleteTank({{ $refill->id }}, '{{ $c['start_label'] }}')">
                                        Hapus
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
            </table>
        </div>

        {{-- Panel 2: Pivot per Bulan --}}
        <div id="tankPanelPivot" class="tank-table-wrap" style="display:none;">
            <table class="tank-table">
                <thead>
                    <tr>
                        <th>Bulan</th>
                        <th style="text-align:center;">Isi Tangki</th>
                        <th style="text-align:right;">Total Galon</th>
                        <th style="text-align:right;">Rata-rata / Tangki</th>
                        <th style="width:130px;">Pemakaian</th>
                        <th style="text-align:right;">Biaya Tangki</th>
                        <th style="text-align:right;">Omzet &amp; Margin</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($pivotByMonth as $row)
                        @php
                            $pBarWidth = min(100, max(0, $row['avg_yield_percent']));
                            $pBarClass = $row['avg_yield_percent'] >= 80 ? 'is-high' : ($row['avg_yield_percent'] >= 50 ? '' : 'is-warn');
                        @endphp
                        <tr>
                            <td style="font-weight:700;color:#0f172a;">
                                {{ $row['label'] }}
                                @if($row['has_ongoing'])
                                    <span class="tank-badge tank-badge-ongoing" style="margin-left:4px;">Berjalan</span>
                                @endif
                            </td>
                            <td style="text-align:center;">
                                <div style="font-weight:700;color:#0f172a;">{{ number_format($row['refills_count'], 0, ',', '.') }}x</div>
                                <div style="font-size:11px;color:#64748b;">{{ number_format($row['total_volume'], 0, ',', '.') }} L</div>
                            </td>
                            <td style="text-align:right;">
                                <div style="font-weight:700;color:#0f172a;">{{ number_format($row['total_gallons'], 0, ',', '.') }} galon</div>
                                <div style="font-size:11px;color:#64748b;">~{{ number_format($row['avg_duration_days'], 1, ',', '.') }} hari/tangki</div>
                            </td>
                            <td style="text-align:right;">
                                <span class="tank-avg-pill">
                                    {{ number_format($row['avg_gallons_per_tank'], 1, ',', '.') }} <span style="font-size:11px;font-weight:600;">galon</span>
                                </span>
                            </td>
                            <td>
                                <div style="font-weight:700;color:#0f172a;font-size:12px;">{{ number_format($row['avg_yield_percent'], 1, ',', '.') }}%</div>
                                <div class="tank-bar-bg" style="max-width:100px;">
                                    <div class="tank-bar-fill {{ $pBarClass }}" style="width: {{ $pBarWidth }}%;"></div>
                                </div>
                            </td>
                            <td style="text-align:right;">
                                <div style="font-weight:600;color:#334155;">Rp {{ number_format($row['total_cost'], 0, ',', '.') }}</div>
                                <div style="font-size:11px;color:#64748b;">Rp {{ number_format($row['cost_per_gallon'], 0, ',', '.') }} / galon</div>
                            </td>
                            <td style="text-align:right;">
                                <div style="font-weight:700;color:#15803d;">Rp {{ number_format($row['total_revenue'], 0, ',', '.') }}</div>
                                <div style="font-size:11px;color:#64748b;">Margin Rp {{ number_format($row['gross_margin'], 0, ',', '.') }}</div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    @php
                        $gtBarWidth = min(100, max(0, $pivotGrandTotal['avg_yield_percent']));
                        $gtBarClass = $pivotGrandTotal['avg_yield_percent'] >= 80 ? 'is-high' : ($pivotGrandTotal['avg_yield_percent'] >= 50 ? '' : 'is-warn');
                    @endphp
                    <tr>
                        <td>Total / Rata-rata</td>
                        <td style="text-align:center;">
                            <div>{{ number_format($pivotGrandTotal['refills_count'], 0, ',', '.') }}x</div>
                            <div style="font-size:11px;color:#64748b;font-weight:500;">{{ number_format($pivotGrandTotal['total_volume'], 0, ',', '.') }} L</div>
                        </td>
                        <td style="text-align:right;">
                            <div>{{ number_format($pivotGrandTotal['total_gallons'], 0, ',', '.') }} galon</div>
                            <div style="font-size:11px;color:#64748b;font-weight:500;">~{{ number_format($pivotGrandTotal['avg_duration_days'], 1, ',', '.') }} hari/tangki</div>
                        </td>
                        <td style="text-align:right;">
                            <span class="tank-avg-pill">
                                {{ number_format($pivotGrandTotal['avg_gallons_per_tank'], 1, ',', '.') }} <span style="font-size:11px;font-weight:600;">galon</span>
                            </span>
                        </td>
                        <td>
                            <div style="font-size:12px;">{{ number_format($pivotGrandTotal['avg_yield_percent'], 1, ',', '.') }}%</div>
                            <div class="tank-bar-bg" style="max-width:100px;">
                                <div class="tank-bar-fill {{ $gtBarClass }}" style="width: {{ $gtBarWidth }}%;"></div>
                            </div>
                        </td>
                        <td style="text-align:right;">
                            <div>Rp {{ number_format($pivotGrandTotal['total_cost'], 0, ',', '.') }}</div>
                            <div style="font-size:11px;color:#64748b;font-weight:500;">Rp {{ number_format($pivotGrandTotal['cost_per_gallon'], 0, ',', '.') }} / galon</div>
                        </td>
                        <td style="text-align:right;">
                            <div style="color:#15803d;">Rp {{ number_format($pivotGrandTotal['total_revenue'], 0, ',', '.') }}</div>
                            <div style="font-size:11px;color:#64748b;font-weight:600;">Margin Rp {{ number_format($pivotGrandTotal['gross_margin'], 0, ',', '.') }}</div>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    @endif
</div>

@if(! $isManagerReadOnly)
    {{-- Modal Catat Isi Tangki Baru --}}
    <div id="createTankModal" class="tank-modal-backdrop">
        <div class="tank-modal-box">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;">
                <h3 style="margin:0;font-size:16px;font-weight:700;color:#0f172a;">Catat Pengisian Tangki Baru</h3>
                <button type="button" onclick="closeCreateTankModal()" style="border:none;background:none;font-size:20px;color:#64748b;cursor:pointer;">&times;</button>
            </div>

            <form action="{{ route('admin.tank-monitoring.store') }}" method="POST">
                @csrf
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px;">
                    <div>
                        <label class="form-label" for="createTankDate">Tanggal Isi Tangki *</label>
                        <input type="date" id="createTankDate" name="refill_date" class="form-control" value="{{ now()->toDateString() }}" required>
                    </div>
                    <div>
                        <label class="form-label" for="createTankCost">Biaya Tangki (Rp) *</label>
                        <input type="number" id="createTankCost" name="cost" class="form-control" value="550000" min="0" required>
                    </div>
                </div>

                <div style="margin-bottom:12px;">
                    <label class="form-label" for="createTankVolume">Kapasitas Tangki (Liter) *</label>
                    <input type="number" id="createTankVolume" name="tank_volume_liters" class="form-control" value="8000" min="500" max="50000" required>
                    <div class="tank-quick-vol">
                        <button type="button" class="tank-vol-chip" onclick="document.getElementById('createTankVolume').value=5000">5.000 L</button>
                        <button type="button" class="tank-vol-chip" onclick="document.getElementById('createTankVolume').value=6000">6.000 L</button>
                        <button type="button" class="tank-vol-chip" onclick="document.getElementById('createTankVolume').value=8000">8.000 L</button>
                        <button type="button" class="tank-vol-chip" onclick="document.getElementById('createTankVolume').value=10000">10.000 L</button>
                    </div>
                </div>

                <div style="margin-bottom:12px;">
                    <label class="form-label" for="createTankSupplier">Pemasok / Sopir Tangki (opsional)</label>
                    <input type="text" id="createTankSupplier" name="supplier_name" class="form-control" placeholder="Contoh: Tangki Sumber Mata Air">
                </div>

                <div style="margin-bottom:12px;">
                    <label class="form-label" for="createTankNotes">Catatan (opsional)</label>
                    <input type="text" id="createTankNotes" name="notes" class="form-control" placeholder="Contoh: Pengisian pagi jam 08.00">
                </div>

                <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:10px 12px;margin-bottom:16px;">
                    <label style="display:flex;align-items:center;gap:8px;font-size:12.5px;font-weight:600;color:#1e293b;cursor:pointer;margin:0;">
                        <input type="checkbox" name="also_record_expense" value="1" checked style="width:16px;height:16px;accent-color:#1d6fe8;">
                        <span>Sekaligus catat ke menu Pengeluaran (Isi Ulang Air Tangki)</span>
                    </label>
                </div>

                <div style="display:flex;justify-content:flex-end;gap:8px;">
                    <button type="button" class="btn btn-secondary" onclick="closeCreateTankModal()">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Pengisian Tangki</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Edit Pengisian Tangki --}}
    <div id="editTankModal" class="tank-modal-backdrop">
        <div class="tank-modal-box">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;">
                <h3 style="margin:0;font-size:16px;font-weight:700;color:#0f172a;">Edit Data Pengisian Tangki</h3>
                <button type="button" onclick="closeEditTankModal()" style="border:none;background:none;font-size:20px;color:#64748b;cursor:pointer;">&times;</button>
            </div>

            <form id="editTankForm" action="" method="POST">
                @csrf
                @method('PUT')

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px;">
                    <div>
                        <label class="form-label" for="editTankDate">Tanggal Isi Tangki *</label>
                        <input type="date" id="editTankDate" name="refill_date" class="form-control" required>
                    </div>
                    <div>
                        <label class="form-label" for="editTankCost">Biaya Tangki (Rp) *</label>
                        <input type="number" id="editTankCost" name="cost" class="form-control" min="0" required>
                    </div>
                </div>

                <div style="margin-bottom:12px;">
                    <label class="form-label" for="editTankVolume">Kapasitas Tangki (Liter) *</label>
                    <input type="number" id="editTankVolume" name="tank_volume_liters" class="form-control" min="500" max="50000" required>
                    <div class="tank-quick-vol">
                        <button type="button" class="tank-vol-chip" onclick="document.getElementById('editTankVolume').value=5000">5.000 L</button>
                        <button type="button" class="tank-vol-chip" onclick="document.getElementById('editTankVolume').value=6000">6.000 L</button>
                        <button type="button" class="tank-vol-chip" onclick="document.getElementById('editTankVolume').value=8000">8.000 L</button>
                        <button type="button" class="tank-vol-chip" onclick="document.getElementById('editTankVolume').value=10000">10.000 L</button>
                    </div>
                </div>

                <div style="margin-bottom:12px;">
                    <label class="form-label" for="editTankSupplier">Pemasok / Sopir Tangki (opsional)</label>
                    <input type="text" id="editTankSupplier" name="supplier_name" class="form-control">
                </div>

                <div style="margin-bottom:16px;">
                    <label class="form-label" for="editTankNotes">Catatan (opsional)</label>
                    <input type="text" id="editTankNotes" name="notes" class="form-control">
                </div>

                <div style="display:flex;justify-content:flex-end;gap:8px;">
                    <button type="button" class="btn btn-secondary" onclick="closeEditTankModal()">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openCreateTankModal() {
            document.getElementById('createTankModal').style.display = 'flex';
        }
        function closeCreateTankModal() {
            document.getElementById('createTankModal').style.display = 'none';
        }
        function openEditTankModal(data) {
            const form = document.getElementById('editTankForm');
            form.action = data.update_url;
            document.getElementById('editTankDate').value = data.refill_date || '';
            document.getElementById('editTankVolume').value = data.tank_volume_liters || 5000;
            document.getElementById('editTankCost').value = data.cost || 0;
            document.getElementById('editTankSupplier').value = data.supplier_name || '';
            document.getElementById('editTankNotes').value = data.notes || '';
            document.getElementById('editTankModal').style.display = 'flex';
        }
        function closeEditTankModal() {
            document.getElementById('editTankModal').style.display = 'none';
        }
        function confirmDeleteTank(id, label) {
            if (confirm('Hapus catatan pengisian tangki tanggal ' + label + '?')) {
                document.getElementById('deleteTankForm-' + id).submit();
            }
        }
    </script>
@endif

<script>
    function switchTankView(mode) {
        const isHistory = mode === 'history';
        const historyPanel = document.getElementById('tankPanelHistory');
        const pivotPanel = document.getElementById('tankPanelPivot');
        const historyTab = document.getElementById('tankTabHistory');
        const pivotTab = document.getElementById('tankTabPivot');
        if (!historyPanel || !pivotPanel) {
            return;
        }
        historyPanel.style.display = isHistory ? '' : 'none';
        pivotPanel.style.display = isHistory ? 'none' : '';
        historyTab.classList.toggle('is-active', isHistory);
        pivotTab.classList.toggle('is-active', !isHistory);
    }

    function toggleMobileTankDetail(refillId, btn) {
        const detailRow = document.getElementById('tankMobDetail-' + refillId);
        if (!detailRow) return;
        const willOpen = !detailRow.classList.contains('is-open');
        detailRow.classList.toggle('is-open', willOpen);
        if (btn) {
            btn.classList.toggle('is-open', willOpen);
            btn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        }
    }
</script>
@endsection
