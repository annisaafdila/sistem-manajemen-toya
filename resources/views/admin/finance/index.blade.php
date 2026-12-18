@extends('admin.layout')

@section('title', 'Laporan')

@section('content')
@php
    $isManagerReadOnly = auth()->user() && method_exists(auth()->user(), 'isManager') && auth()->user()->isManager();
    $moneyMax = max(1, (int) ($yearlyMoneyScale['max'] ?? 6000000));
    $periodFromLabel = \Carbon\Carbon::parse($dateFrom)->translatedFormat('d M Y');
    $periodToLabel = \Carbon\Carbon::parse($dateTo)->translatedFormat('d M Y');

    $exportParams = $activeTab === 'yearly'
        ? [
            'period' => 'yearly',
            'export_type' => 'cashflow',
            'format' => 'xlsx',
            'date_from' => $selectedYear . '-01-01',
            'date_to' => $selectedYear . '-12-31',
        ]
        : [
            'period' => $period,
            'order_source' => $orderSource,
            'export_type' => 'cashflow',
            'format' => 'xlsx',
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ];

    $printParams = $activeTab === 'yearly'
        ? [
            'period' => 'yearly',
            'date_from' => $selectedYear . '-01-01',
            'date_to' => $selectedYear . '-12-31',
        ]
        : [
            'period' => $period,
            'order_source' => $orderSource,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ];
@endphp

<style>
    /* Gaya Halaman Laporan Bersih & Minimalis Selaras Mockup Referensi */
    .rep-page-header {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 14px;
    }
    .rep-heading {
        font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
        font-size: 22px;
        font-weight: 700;
        color: #0f172a;
        letter-spacing: -0.4px;
        line-height: 1.25;
        margin: 0;
    }
    .rep-subtitle {
        font-size: 13px;
        color: #64748b;
        margin-top: 4px;
        font-weight: 400;
    }
    .rep-top-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }
    .rep-action-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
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
        text-decoration: none;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
        transition: all 0.15s ease;
        white-space: nowrap;
    }
    .rep-action-btn:hover {
        background: #f8fafc;
        border-color: #cbd5e1;
    }
    .rep-action-btn.primary {
        background: #2563eb;
        border-color: #2563eb;
        color: #ffffff;
    }
    .rep-action-btn.primary:hover {
        background: #1d4ed8;
    }
    .rep-year-select {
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

    /* Tab Pill Navigasi Utama */
    .rep-tabs-row {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
        margin-bottom: 16px;
    }
    .rep-tab-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 7px 15px;
        border-radius: 999px;
        font-size: 12.5px;
        font-weight: 500;
        color: #475569;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        text-decoration: none;
        transition: all 0.15s ease;
        white-space: nowrap;
    }
    .rep-tab-pill:hover {
        background: #f8fafc;
        color: #0f172a;
        border-color: #cbd5e1;
    }
    .rep-tab-pill.active {
        background: #eff6ff;
        border-color: #60a5fa;
        color: #2563eb;
        font-weight: 600;
    }

    /* Grid KPI Tahunan */
    .rep-kpi-grid-8 {
        display: grid;
        grid-template-columns: repeat(8, 1fr);
        gap: 12px;
        margin-bottom: 16px;
    }
    .rep-kpi-grid-7 {
        display: grid;
        grid-template-columns: repeat(7, 1fr);
        gap: 12px;
        margin-bottom: 16px;
    }
    .rep-kpi-grid-6 {
        display: grid;
        grid-template-columns: repeat(6, 1fr);
        gap: 12px;
        margin-bottom: 16px;
    }
    .rep-kpi-grid-5 {
        display: grid;
        grid-template-columns: repeat(5, 1fr);
        gap: 12px;
        margin-bottom: 16px;
    }
    .rep-kpi-grid-4 {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 14px;
        margin-bottom: 16px;
    }
    .rep-kpi-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 15px 16px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.02);
        transition: border-color 0.15s ease, box-shadow 0.15s ease, transform 0.15s ease;
        min-width: 0;
    }
    .rep-kpi-card:hover {
        border-color: #cbd5e1;
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.03);
    }
    a.rep-kpi-card {
        text-decoration: none;
        color: inherit;
        display: block;
        cursor: pointer;
    }
    a.rep-kpi-card:hover {
        transform: translateY(-2px);
        border-color: #93c5fd;
        box-shadow: 0 6px 16px rgba(37, 99, 235, 0.08);
    }
    .rep-kpi-label {
        font-size: 11.5px;
        font-weight: 500;
        color: #64748b;
        margin-bottom: 6px;
    }
    .rep-kpi-value {
        font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
        font-size: 20px;
        font-weight: 700;
        color: #0f172a;
        letter-spacing: -0.35px;
        line-height: 1.2;
        font-variant-numeric: tabular-nums;
    }
    .rep-kpi-note {
        font-size: 11px;
        color: #64748b;
        margin-top: 6px;
        line-height: 1.35;
    }

    /* Kartu Umum */
    .rep-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 20px 22px 18px;
        margin-bottom: 16px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.02);
    }
    .rep-card-title {
        font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
        font-size: 14.5px;
        font-weight: 700;
        color: #0f172a;
        letter-spacing: -0.2px;
        margin: 0 0 16px 0;
    }

    /* Grafik Batang Berkelompok */
    .rep-bar-wrap {
        position: relative;
        padding-top: 6px;
    }
    .rep-bar-scroll {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        padding-bottom: 4px;
    }
    .rep-bar-inner {
        min-width: 760px;
    }
    .rep-bar-area {
        position: relative;
        display: flex;
        height: 210px;
        margin-left: 48px;
        border-left: 1px solid #e2e8f0;
        border-bottom: 1px solid #e2e8f0;
    }
    .rep-bar-grid {
        position: absolute;
        inset: 0;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        pointer-events: none;
    }
    .rep-grid-line {
        position: relative;
        width: 100%;
        border-top: 1px solid #eef2f6;
        height: 0;
    }
    .rep-grid-line:last-child {
        border-top: none;
    }
    .rep-grid-label {
        position: absolute;
        left: -50px;
        top: -7px;
        width: 42px;
        text-align: right;
        font-size: 11px;
        color: #94a3b8;
        font-weight: 400;
    }
    .rep-bar-columns {
        position: relative;
        z-index: 2;
        display: grid;
        grid-template-columns: repeat(12, 1fr);
        width: 100%;
        height: 100%;
        gap: 6px;
        padding: 0 10px;
    }
    .rep-bar-col {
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
    .rep-bar-col:hover {
        background: rgba(241, 245, 249, 0.55);
    }
    .rep-bar-pair {
        display: flex;
        align-items: flex-end;
        justify-content: center;
        gap: 4px;
        width: 100%;
        height: 100%;
        padding-top: 4px;
    }
    .rep-bar-stick {
        width: 12px;
        max-width: 42%;
        border-radius: 4px 4px 0 0;
        transition: opacity 0.15s ease;
    }
    .rep-bar-stick.income { background: #1d6fe8; }
    .rep-bar-stick.expense { background: #f96b27; }
    .rep-month-labels {
        display: grid;
        grid-template-columns: repeat(12, 1fr);
        margin-left: 48px;
        gap: 6px;
        padding: 9px 10px 0;
    }
    .rep-month-label {
        text-align: center;
        font-size: 11px;
        color: #94a3b8;
        font-weight: 500;
    }
    .rep-real-row {
        display: flex;
        align-items: center;
        margin-top: 3px;
    }
    .rep-real-axis {
        width: 48px;
        flex-shrink: 0;
        text-align: right;
        padding-right: 6px;
        font-size: 9.5px;
        font-weight: 700;
        line-height: 1.2;
    }
    .rep-real-axis.income { color: #1d6fe8; }
    .rep-real-axis.expense { color: #f96b27; }
    .rep-real-grid {
        flex: 1;
        display: grid;
        grid-template-columns: repeat(12, 1fr);
        gap: 6px;
        padding: 0 10px;
    }
    .rep-real-val {
        text-align: center;
        font-size: 9.5px;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
        line-height: 1.25;
    }
    .rep-real-val.income { color: #1d6fe8; }
    .rep-real-val.expense { color: #f96b27; }
    .rep-real-val.is-zero { color: #cbd5e1; font-weight: 500; }
    .rep-legend {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 16px;
        flex-wrap: wrap;
        margin-top: 12px;
        font-size: 11.5px;
        color: #64748b;
        font-weight: 500;
    }
    .rep-legend-item {
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .rep-legend-square {
        width: 9px;
        height: 9px;
        border-radius: 2px;
        display: inline-block;
        flex-shrink: 0;
    }

    /* Grid Analitik 2x2 */
    .rep-grid-2col {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 16px;
        margin-bottom: 16px;
    }
    .rep-grid-2col .rep-card {
        margin-bottom: 0;
        display: flex;
        flex-direction: column;
    }
    .rep-profit-scroll {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        padding-bottom: 4px;
    }
    .rep-profit-inner {
        min-width: 640px;
    }
    .rep-profit-plot {
        display: flex;
        flex-direction: column;
        height: 175px;
        border-bottom: 1px solid #e2e8f0;
    }
    .rep-profit-zone {
        display: grid;
        grid-template-columns: repeat(12, 1fr);
        gap: 6px;
        padding: 0 6px;
        width: 100%;
    }
    .rep-profit-zone.pos {
        align-items: end;
    }
    .rep-profit-zone.neg {
        align-items: start;
        border-top: 1.5px solid #cbd5e1;
    }
    .rep-profit-col {
        display: flex;
        justify-content: center;
        height: 100%;
        cursor: pointer;
        border-radius: 4px;
        transition: background 0.15s ease;
    }
    .rep-profit-zone.pos .rep-profit-col {
        align-items: flex-end;
    }
    .rep-profit-zone.neg .rep-profit-col {
        align-items: flex-start;
    }
    .rep-profit-col:hover {
        background: rgba(241, 245, 249, 0.7);
    }
    .rep-profit-stick {
        width: 15px;
        max-width: 70%;
        transition: opacity 0.15s ease, transform 0.15s ease;
    }
    .rep-profit-stick.pos {
        border-radius: 5px 5px 0 0;
        background: linear-gradient(180deg, #059669 0%, #34d399 100%);
    }
    .rep-profit-stick.neg {
        border-radius: 0 0 5px 5px;
        background: linear-gradient(180deg, #fb7185 0%, #e11d48 100%);
    }
    .rep-profit-labels-grid {
        display: grid;
        grid-template-columns: repeat(12, 1fr);
        gap: 6px;
        padding: 8px 6px 0;
    }
    .rep-profit-month-lbl {
        text-align: center;
        font-size: 11px;
        color: #94a3b8;
        font-weight: 500;
    }
    .rep-profit-real-val {
        text-align: center;
        font-size: 9.5px;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
        line-height: 1.25;
    }
    .rep-profit-real-val.pos { color: #059669; }
    .rep-profit-real-val.neg { color: #dc2626; }
    .rep-profit-real-val.zero { color: #cbd5e1; font-weight: 500; }
    .donut-slice {
        cursor: pointer;
        transition: opacity 0.15s ease;
    }
    .donut-slice:hover {
        opacity: 0.85;
    }

    /* Progress Bars (Produk & Metode Pembayaran) */
    .rep-progress-list {
        display: flex;
        flex-direction: column;
        gap: 16px;
        margin-top: 4px;
    }
    .rep-progress-row {
        display: flex;
        flex-direction: column;
        gap: 7px;
    }
    .rep-progress-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        font-size: 12.5px;
    }
    .rep-progress-name {
        font-weight: 500;
        color: #0f172a;
    }
    .rep-progress-meta {
        font-weight: 400;
        color: #64748b;
        font-variant-numeric: tabular-nums;
    }
    .rep-progress-track {
        width: 100%;
        height: 7px;
        border-radius: 999px;
        background: #eef2f6;
        overflow: hidden;
    }
    .rep-progress-fill {
        height: 100%;
        border-radius: 999px;
        transition: width 0.25s ease;
    }

    /* Tabel Rekap Per Bulan */
    .rekap-table-wrap {
        overflow-x: auto;
    }
    table.rekap-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
    }
    table.rekap-table thead th {
        text-align: left;
        padding: 8px 10px 11px;
        font-size: 11.5px;
        font-weight: 500;
        color: #64748b;
        border-bottom: 1px solid #eef2f6;
        white-space: nowrap;
    }
    table.rekap-table thead th.num,
    table.rekap-table tbody td.num {
        text-align: right;
        font-variant-numeric: tabular-nums;
    }
    table.rekap-table tbody tr {
        border-bottom: 1px solid #f1f5f9;
        transition: background 0.12s ease;
    }
    table.rekap-table tbody tr:last-child {
        border-bottom: none;
    }
    table.rekap-table tbody tr:hover {
        background: #f8fafc;
    }
    table.rekap-table tbody td {
        padding: 11px 10px;
        color: #0f172a;
        vertical-align: middle;
        white-space: nowrap;
    }
    .rekap-lihat-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        height: 30px;
        padding: 0 12px;
        border-radius: 7px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        color: #0f172a;
        font-size: 12px;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.15s ease;
    }
    .rekap-lihat-btn:hover {
        background: #f8fafc;
        border-color: #cbd5e1;
    }

    /* Footer Operasional Ringkas di Tab Tahunan */
    .rep-footer-note {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 16px 20px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.02);
    }

    /* Filter Bar Bulanan / Detail */
    .rep-filter-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 16px 18px;
        margin-bottom: 16px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.02);
    }
    .rep-filter-row {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        gap: 12px;
        margin-top: 12px;
    }
    .rep-field-group {
        display: flex;
        flex-direction: column;
        gap: 5px;
    }
    .rep-field-label {
        font-size: 11.5px;
        font-weight: 600;
        color: #64748b;
    }
    .rep-input {
        height: 36px;
        padding: 0 11px;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        background: #ffffff;
        color: #0f172a;
        font-family: inherit;
        font-size: 12.5px;
    }
    .rep-input:focus {
        outline: none;
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
    }

    /* Tooltip Melayang */
    .rep-tooltip {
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

    .rep-alert {
        padding: 11px 14px;
        border-radius: 9px;
        font-size: 13px;
        font-weight: 500;
        margin-bottom: 14px;
    }
    .rep-alert.success {
        background: #ecfdf5;
        border: 1px solid #a7f3d0;
        color: #065f46;
    }
    .rep-alert.error {
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #991b1b;
    }

    @media (max-width: 1450px) {
        .rep-kpi-grid-8 { grid-template-columns: repeat(4, 1fr); }
    }
    @media (max-width: 1350px) {
        .rep-kpi-grid-7 { grid-template-columns: repeat(4, 1fr); }
    }
    @media (max-width: 1200px) {
        .rep-kpi-grid-7 { grid-template-columns: repeat(3, 1fr); }
        .rep-kpi-grid-6 { grid-template-columns: repeat(3, 1fr); }
        .rep-kpi-grid-5 { grid-template-columns: repeat(3, 1fr); }
        .rep-kpi-grid-4 { grid-template-columns: repeat(2, 1fr); }
        .rep-kpi-strip-5 { grid-template-columns: repeat(3, 1fr); }
        .rep-kpi-strip-4 { grid-template-columns: repeat(2, 1fr); }
    }
    @media (max-width: 900px) {
        .rep-grid-2col { grid-template-columns: 1fr; }
        .rep-kpi-grid-8,
        .rep-kpi-grid-7 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .rep-kpi-strip-5,
        .rep-kpi-strip-4 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 768px) {
        .rep-page-header {
            gap: 10px;
            margin-bottom: 12px;
        }
        .rep-top-actions {
            width: 100%;
            gap: 6px;
        }
        #repTopFilterForm {
            width: 100%;
            display: grid !important;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 6px !important;
        }
        #repTopFilterForm .rep-year-select {
            width: 100%;
            min-width: 0;
            height: 35px;
            font-size: 12px;
            padding: 0 8px;
        }
        #repTopFilterForm .rep-top-date-box {
            grid-column: 1 / -1;
            width: 100%;
            height: auto !important;
            min-height: 36px;
            padding: 6px 8px !important;
            flex-wrap: wrap;
            justify-content: space-between;
        }
        .rep-action-btn {
            height: 34px;
            padding: 0 11px;
            font-size: 12px;
            flex: 1 1 auto;
        }
        .rep-tabs-row {
            gap: 6px;
            margin-bottom: 12px;
        }
        .rep-tab-pill {
            padding: 5px 10px;
            font-size: 11.5px;
        }

        /* Semua grid kotak KPI menjadi 2 kolom kompak di mobile agar tidak berantakan */
        .rep-kpi-grid-8,
        .rep-kpi-grid-7,
        .rep-kpi-grid-6,
        .rep-kpi-grid-5,
        .rep-kpi-grid-4,
        .rep-kpi-strip-5,
        .rep-kpi-strip-4 {
            grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
            gap: 8px !important;
            margin-bottom: 12px !important;
        }
        .rep-kpi-card {
            padding: 10px 11px !important;
            border-radius: 10px;
        }
        .rep-kpi-label {
            font-size: 10.5px;
            margin-bottom: 3px;
        }
        .rep-kpi-value {
            font-size: 14.5px !important;
            line-height: 1.2;
            letter-spacing: -0.2px;
            word-break: break-word;
        }
        .rep-kpi-note {
            font-size: 10px;
            margin-top: 4px;
            line-height: 1.3;
        }
        .rep-card {
            padding: 13px 12px !important;
            margin-bottom: 12px;
            border-radius: 10px;
        }
        .rep-card-title {
            font-size: 13.5px;
            margin-bottom: 10px;
        }
        .rep-bar-wrap {
            padding-top: 4px;
        }
        .rep-bar-inner .rep-bar-area,
        .rep-bar-inner .rep-month-labels {
            margin-left: 48px;
        }
        .rep-bar-inner .rep-grid-label {
            left: -50px;
            width: 42px;
            font-size: 11px;
        }
        .rep-bar-area {
            height: 185px;
        }
        .rep-card table th,
        .rep-card table td {
            padding: 7px 6px !important;
            font-size: 11px !important;
        }

        /* Tabel Rekap per Bulan 1-Baris Ringkas + Expand Detail (v) di Mobile (≤768px) */
        .rekap-monthly-wrap {
            overflow-x: visible !important;
        }
        table.rekap-monthly-table {
            width: 100% !important;
            table-layout: fixed;
        }
        table.rekap-monthly-table thead th:nth-child(3),
        table.rekap-monthly-table thead th:nth-child(4),
        table.rekap-monthly-table thead th:nth-child(6),
        table.rekap-monthly-table thead th:nth-child(8),
        table.rekap-monthly-table tbody tr.rekap-data-row > td:nth-child(3),
        table.rekap-monthly-table tbody tr.rekap-data-row > td:nth-child(4),
        table.rekap-monthly-table tbody tr.rekap-data-row > td:nth-child(6),
        table.rekap-monthly-table tbody tr.rekap-data-row > td:nth-child(8) {
            display: none !important;
        }
        table.rekap-monthly-table thead th {
            padding: 7px 3px !important;
            font-size: 10px !important;
            white-space: normal !important;
        }
        table.rekap-monthly-table tbody tr.rekap-data-row > td {
            padding: 8px 3px !important;
            font-size: 11px !important;
            white-space: normal !important;
            word-break: break-word;
            vertical-align: middle;
        }
        table.rekap-monthly-table thead th:nth-child(1),
        table.rekap-monthly-table tbody tr.rekap-data-row > td:nth-child(1) { width: 24% !important; }
        table.rekap-monthly-table thead th:nth-child(2),
        table.rekap-monthly-table tbody tr.rekap-data-row > td:nth-child(2) { width: 27% !important; }
        table.rekap-monthly-table thead th:nth-child(5),
        table.rekap-monthly-table tbody tr.rekap-data-row > td:nth-child(5) { width: 27% !important; }
        table.rekap-monthly-table thead th:nth-child(7),
        table.rekap-monthly-table tbody tr.rekap-data-row > td:nth-child(7) { width: 12% !important; }
        table.rekap-monthly-table thead th:nth-child(9),
        table.rekap-monthly-table tbody tr.rekap-data-row > td:nth-child(9) { width: 10% !important; text-align: center !important; }

        table.rekap-monthly-table .rekap-action-desktop {
            display: none !important;
        }
        .rekap-mob-toggle-btn {
            display: inline-flex !important;
            align-items: center;
            justify-content: center;
            width: 26px;
            height: 26px;
            border-radius: 7px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            color: #475569;
            cursor: pointer;
            padding: 0;
            transition: background 0.15s ease, border-color 0.15s ease, color 0.15s ease;
        }
        .rekap-mob-toggle-btn svg {
            transition: transform 0.2s ease;
        }
        .rekap-mob-toggle-btn.is-open {
            background: #eff6ff;
            border-color: #93c5fd;
            color: #1d6fe8;
        }
        .rekap-mob-toggle-btn.is-open svg {
            transform: rotate(180deg);
        }
        .rekap-mobile-detail-row.is-open {
            display: table-row !important;
        }
        .rekap-mobile-detail-cell {
            background: #f8fafc;
            padding: 10px 12px !important;
            border-bottom: 1px solid #e2e8f0;
        }
        .rekap-mob-detail-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px 12px;
            margin-bottom: 10px;
            font-size: 11.5px;
        }
        .rekap-mob-detail-lbl {
            font-size: 10px;
            font-weight: 600;
            color: #64748b;
            margin-bottom: 2px;
        }
        .rekap-mob-detail-val {
            font-weight: 600;
            color: #0f172a;
        }
    }
    .rekap-mob-toggle-btn,
    .rekap-mobile-detail-row {
        display: none;
    }

    .rep-kpi-strip-5 {
        display: grid;
        grid-template-columns: repeat(5, 1fr);
        gap: 12px;
        margin-bottom: 16px;
    }
    .rep-kpi-strip-4 {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 12px;
        margin-bottom: 16px;
    }
    .rep-gap-banner {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        background: #fffbeb;
        border: 1px solid #fde68a;
        color: #92400e;
        border-radius: 9px;
        padding: 10px 13px;
        font-size: 12.5px;
        line-height: 1.45;
        margin-bottom: 16px;
    }
    .rep-weekday-grid {
        display: grid;
        grid-template-columns: repeat(7, 1fr);
        gap: 10px;
        align-items: end;
        height: 155px;
        padding-top: 10px;
    }
    .rep-weekday-col {
        display: flex;
        flex-direction: column;
        align-items: center;
        height: 100%;
        justify-content: flex-end;
        gap: 6px;
        cursor: pointer;
    }
    .rep-weekday-track {
        width: 100%;
        max-width: 42px;
        flex: 1;
        display: flex;
        align-items: flex-end;
        justify-content: center;
        background: #f8fafc;
        border-radius: 7px 7px 0 0;
        padding-top: 4px;
    }
    .rep-weekday-bar {
        width: 100%;
        background: #93c5fd;
        border-radius: 6px 6px 0 0;
        transition: opacity 0.15s ease;
        min-height: 3px;
    }
    .rep-weekday-bar.is-busiest { background: #3b82f6; }
    .rep-weekday-bar.is-quietest { background: #cbd5e1; }
    .rep-weekday-col:hover .rep-weekday-bar { opacity: 0.85; }
    .rep-weekday-lbl {
        font-size: 12px;
        font-weight: 600;
        color: #334155;
    }
    .rep-weekday-val {
        font-size: 11px;
        color: #64748b;
        white-space: nowrap;
    }
    .rep-daily-chart {
        display: flex;
        align-items: flex-end;
        gap: 4px;
        height: 140px;
        padding: 10px 4px 0;
        border-bottom: 1px solid #e2e8f0;
    }
    .rep-daily-col {
        flex: 1;
        min-width: 6px;
        height: 100%;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: flex-end;
        cursor: pointer;
    }
    .rep-daily-bar {
        width: 100%;
        max-width: 16px;
        background: #3b82f6;
        border-radius: 4px 4px 0 0;
        transition: opacity 0.15s ease;
    }
    .rep-daily-bar.is-empty {
        height: 2px !important;
        background: #e2e8f0;
    }
    .rep-daily-col:hover .rep-daily-bar { opacity: 0.82; }
    .rep-daily-labels {
        display: flex;
        gap: 4px;
        padding: 6px 4px 0;
    }
    .rep-daily-lbl {
        flex: 1;
        text-align: center;
        font-size: 10px;
        color: #94a3b8;
    }
    .rep-stacked-stick {
        width: 22px;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: flex-end;
        align-items: stretch;
        gap: 1px;
    }
    .rep-stack-seg.profit {
        background: #6366f1;
        border-radius: 4px 4px 0 0;
    }
    .rep-stack-seg.cost {
        background: #94a3b8;
    }
    .rep-badge-soft {
        display: inline-flex;
        align-items: center;
        padding: 2px 8px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 600;
        white-space: nowrap;
    }
    .rep-badge-soft.blue { background: #eff6ff; color: #1d4ed8; }
    .rep-badge-soft.green { background: #ecfdf5; color: #047857; }
    .rep-badge-soft.amber { background: #fffbeb; color: #b45309; }
    .rep-badge-soft.muted { background: #f1f5f9; color: #64748b; }
    .rep-insight-box {
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        color: #1e3a8a;
        border-radius: 9px;
        padding: 10px 13px;
        font-size: 12.5px;
        line-height: 1.45;
        margin-bottom: 14px;
    }
    .rep-wa-btn {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        height: 28px;
        padding: 0 10px;
        border-radius: 7px;
        border: 1px solid #bbf7d0;
        background: #f0fdf4;
        color: #15803d;
        font-size: 12px;
        font-weight: 600;
        text-decoration: none;
        white-space: nowrap;
    }
    .rep-wa-btn:hover { background: #dcfce7; }
    @media (max-width: 900px) {
        .rep-kpi-strip-4 { grid-template-columns: repeat(2, 1fr); }
    }
</style>

<div id="repChartTooltip" class="rep-tooltip"></div>

@if(session('success'))
    <div class="rep-alert success">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="rep-alert error">{{ session('error') }}</div>
@endif
@if($errors->any())
    <div class="rep-alert error">{{ $errors->first() }}</div>
@endif

{{-- Header Halaman Laporan --}}
<div class="rep-page-header">
    <div>
        <h1 class="rep-heading">Laporan</h1>
        <p class="rep-subtitle">Lihat hasil penjualan per tahun dan Laporan bulanan.</p>
    </div>

    <div class="rep-top-actions">
        <form method="GET" action="{{ route('admin.reports.index') }}" style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin:0;" data-no-loading="true" id="repTopFilterForm">
            @if(in_array($activeTab, ['products', 'customers', 'target'], true))
                <input type="hidden" name="tab" value="{{ $activeTab }}">
            @else
                <input type="hidden" name="tab" value="{{ $hasCustomDateRange ? 'monthly' : $activeTab }}">
            @endif
            <select name="month" class="rep-year-select" onchange="clearReportDatesAndSubmit(this.form)" aria-label="Pilih bulan laporan">
                <option value="" {{ $hasCustomDateRange ? 'selected' : '' }}>Semua bulan</option>
                @foreach($monthOptions as $mNum => $mLabel)
                    <option value="{{ $mNum }}" {{ (! $hasCustomDateRange && (int) ($selectedMonth ?? 0) === (int) $mNum) ? 'selected' : '' }}>
                        {{ $mLabel }}
                    </option>
                @endforeach
            </select>

            <select name="year" class="rep-year-select" onchange="clearReportDatesAndSubmit(this.form)" aria-label="Pilih tahun laporan">
                @foreach($availableYears as $yr)
                    <option value="{{ $yr }}" {{ (! $hasCustomDateRange && (int) $selectedYear === (int) $yr) ? 'selected' : '' }}>
                        Tahun {{ $yr }}
                    </option>
                @endforeach
            </select>

            {{-- Filter Pencarian Berdasarkan Tanggal (contoh: 1 Nov - 3 Nov atau 2 Des - 2 Des) --}}
            <div class="rep-top-date-box" style="display:inline-flex;align-items:center;background:#ffffff;border:1px solid {{ $hasCustomDateRange ? '#2563eb' : '#e2e8f0' }};border-radius:8px;padding:0 8px;height:36px;gap:6px;box-shadow:0 1px 2px rgba(15,23,42,0.03);">
                <span style="display:inline-flex;align-items:center;gap:4px;font-size:11.5px;font-weight:600;color:{{ $hasCustomDateRange ? '#2563eb' : '#64748b' }};">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="opacity:0.8;">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                        <line x1="16" y1="2" x2="16" y2="6"></line>
                        <line x1="8" y1="2" x2="8" y2="6"></line>
                        <line x1="3" y1="10" x2="21" y2="10"></line>
                    </svg>
                    Tanggal:
                </span>
                <input type="date" name="date_from" value="{{ $hasCustomDateRange ? $dateFrom : '' }}" class="rep-top-date-inp" style="border:none;background:transparent;font-size:12px;font-family:inherit;color:#0f172a;outline:none;padding:0;" title="Dari Tanggal">
                <span style="color:#94a3b8;font-size:11px;">s/d</span>
                <input type="date" name="date_to" value="{{ $hasCustomDateRange ? $dateTo : '' }}" class="rep-top-date-inp" style="border:none;background:transparent;font-size:12px;font-family:inherit;color:#0f172a;outline:none;padding:0;" title="Sampai Tanggal">
                <button type="submit" style="background:#2563eb;color:#ffffff;border:none;border-radius:6px;padding:4px 9px;font-size:11.5px;font-weight:600;cursor:pointer;">
                    Cari
                </button>
                @if($hasCustomDateRange)
                    <a href="{{ route('admin.reports.index', ['year' => $selectedYear]) }}" style="font-size:11.5px;color:#ef4444;text-decoration:none;font-weight:600;margin-left:2px;" title="Reset filter tanggal">
                        ✕
                    </a>
                @endif
            </div>
        </form>

        <a href="{{ route('admin.finance.print-report', $printParams) }}"
           target="_blank"
           class="rep-action-btn"
           style="display:inline-flex;align-items:center;gap:6px;font-weight:600;text-decoration:none;">
            Cetak PDF
        </a>

        <button type="button"
                class="rep-action-btn"
                onclick="openExportReportModal()"
                style="display:inline-flex;align-items:center;gap:6px;font-weight:600;">
            Ekspor Excel ▾
        </button>

        {{-- Hidden standard direct link fallback --}}
        <a href="{{ route('admin.reports.export', $exportParams) }}" class="rep-action-btn" style="display:none;" id="defaultExportExcelBtn">
            Ekspor Excel
        </a>
    </div>
</div>

{{-- Tab Pill: Ringkasan tahun vs Produk & Profit vs Pelanggan --}}
<div class="rep-tabs-row">
    <a href="{{ route('admin.reports.index', array_filter(['tab' => 'yearly', 'year' => $selectedYear, 'month' => $selectedMonth])) }}"
       class="rep-tab-pill {{ ($activeTab === 'yearly' || $activeTab === 'monthly') ? 'active' : '' }}">
        {{ $selectedMonth ? 'Ringkasan ' . ($monthOptions[$selectedMonth] ?? '') . ' ' . $selectedYear : 'Ringkasan tahun ' . $selectedYear }}
    </a>
    <a href="{{ route('admin.reports.index', array_filter(['tab' => 'products', 'year' => $selectedYear, 'month' => $selectedMonth])) }}"
       class="rep-tab-pill {{ $activeTab === 'products' ? 'active' : '' }}">
        Produk &amp; profitabilitas
    </a>
    <a href="{{ route('admin.reports.index', array_filter(['tab' => 'customers', 'year' => $selectedYear, 'month' => $selectedMonth])) }}"
       class="rep-tab-pill {{ $activeTab === 'customers' ? 'active' : '' }}">
        Analisis pelanggan
    </a>
    <a href="{{ route('admin.reports.index', array_filter(['tab' => 'target', 'year' => $selectedYear, 'month' => $selectedMonth])) }}"
       class="rep-tab-pill {{ $activeTab === 'target' ? 'active' : '' }}">
        Analisis &amp; Target Laba
    </a>
</div>

@if($activeTab === 'yearly')
    {{-- ===================================================================== --}}
    {{-- TAB 1: RINGKASAN TAHUN & TREN                                         --}}
    {{-- ===================================================================== --}}

    {{-- 8 Kartu KPI Tahunan (Termasuk Pemasukan Agen & Pemasukan Lain) --}}
    <div class="rep-kpi-grid-8">
        <a href="{{ route('admin.reports.index', array_filter(['tab' => 'monthly', 'year' => $selectedYear, 'month' => $selectedMonth, 'date_from' => $hasCustomDateRange ? $dateFrom : null, 'date_to' => $hasCustomDateRange ? $dateTo : null])) }}"
           class="rep-kpi-card"
           title="Klik untuk melihat rincian detail transaksi penjualan & omzet">
            <div class="rep-kpi-label">Total pemasukan</div>
            <div class="rep-kpi-value" style="color:#2563eb;">Rp {{ number_format($yearlyRevenue, 0, ',', '.') }}</div>
            <div class="rep-kpi-note">
                @if(($yearlyOtherIncome ?? 0) > 0)
                    Galon: Rp {{ number_format($pureYearlyOrderRevenue ?? 0, 0, ',', '.') }} · Lainnya: Rp {{ number_format($yearlyOtherIncome ?? 0, 0, ',', '.') }}
                @else
                    Uang masuk (lunas) · Omzet: Rp {{ number_format($yearlySalesTotal, 0, ',', '.') }}
                @endif
            </div>
        </a>

        <a href="{{ route('admin.agents.index', ['tab' => 'pesanan']) }}"
           class="rep-kpi-card"
           style="border-left:3px solid #0284c7;"
           title="Klik untuk melihat pesanan dan pemasukan mitra agen">
            <div class="rep-kpi-label">Pemasukan agen</div>
            <div class="rep-kpi-value" style="color:#0284c7;">Rp {{ number_format($agentRevenueTotal ?? 0, 0, ',', '.') }}</div>
            <div class="rep-kpi-note">{{ $agentOrdersCount ?? 0 }} pesanan · {{ number_format($agentGallonsTotal ?? 0, 0, ',', '.') }} galon</div>
        </a>

        <a href="{{ route('admin.expenses.index', ['tab' => 'pemasukan', 'year' => $selectedYear, 'month' => $selectedMonth ?? 'all']) }}"
           class="rep-kpi-card"
           style="border-left:3px solid #10b981;"
           title="Klik untuk masuk ke data pemasukan lain non-galon">
            <div class="rep-kpi-label">Pemasukan lain</div>
            <div class="rep-kpi-value" style="color:#059669;">Rp {{ number_format($yearlyOtherIncome ?? 0, 0, ',', '.') }}</div>
            <div class="rep-kpi-note">{{ $yearlyOtherIncomeCount ?? 0 }} transaksi · Non-galon</div>
        </a>

        <a href="{{ route('admin.orders.index', ['payment_status' => 'belum_lunas']) }}"
           class="rep-kpi-card"
           style="border-left:3px solid {{ $yearlyPiutang > 0 ? '#ef4444' : '#cbd5e1' }};"
           title="Klik untuk melihat daftar pesanan yang belum lunas (piutang)">
            <div class="rep-kpi-label">Total piutang</div>
            <div class="rep-kpi-value" style="color:{{ $yearlyPiutang > 0 ? '#b91c1c' : '#0f172a' }};">Rp {{ number_format($yearlyPiutang, 0, ',', '.') }}</div>
            <div class="rep-kpi-note">{{ $yearlyPiutangCount }} pesanan belum lunas</div>
        </a>

        <a href="{{ route('admin.expenses.index', ['tab' => 'pengeluaran', 'year' => $selectedYear, 'month' => $selectedMonth ?? 'all']) }}"
           class="rep-kpi-card"
           title="Klik untuk masuk ke halaman data pengeluaran operasional">
            <div class="rep-kpi-label">Total pengeluaran</div>
            <div class="rep-kpi-value" style="color:#f43f5e;">Rp {{ number_format($yearlyExpenses, 0, ',', '.') }}</div>
            <div class="rep-kpi-note">Biaya operasional</div>
        </a>

        <a href="{{ route('admin.reports.index', array_filter(['tab' => 'monthly', 'year' => $selectedYear, 'month' => $selectedMonth, 'date_from' => $hasCustomDateRange ? $dateFrom : null, 'date_to' => $hasCustomDateRange ? $dateTo : null])) }}"
           class="rep-kpi-card"
           title="Klik untuk melihat rincian laba / rugi bulanan">
            <div class="rep-kpi-label">Laba bersih</div>
            <div class="rep-kpi-value" style="color:{{ $yearlyProfit < 0 ? '#dc2626' : '#0f172a' }};">Rp {{ number_format($yearlyProfit, 0, ',', '.') }}</div>
            <div class="rep-kpi-note">
                @if(($yearlyPiutang ?? 0) > 0)
                    Setelah piutang: Rp {{ number_format($yearlyProfitAfterReceivables ?? ($yearlyProfit + $yearlyPiutang), 0, ',', '.') }}
                @else
                    Margin {{ $profitMarginPct }}%
                @endif
            </div>
        </a>

        <a href="{{ route('admin.reports.index', array_filter(['tab' => 'products', 'year' => $selectedYear, 'month' => $selectedMonth])) }}"
           class="rep-kpi-card"
           title="Klik untuk melihat analisis produk & profitabilitas">
            <div class="rep-kpi-label">Galon terjual</div>
            <div class="rep-kpi-value">{{ number_format($yearlyGallons, 0, ',', '.') }}</div>
            <div class="rep-kpi-note">{{ $kpiScopeLabel ?? ('Tahun ' . $selectedYear) }}</div>
        </a>

        <a href="{{ route('admin.reports.index', array_filter(['tab' => 'customers', 'year' => $selectedYear, 'month' => $selectedMonth])) }}"
           class="rep-kpi-card"
           title="Klik untuk melihat analisis pelanggan baru & repeat order">
            <div class="rep-kpi-label">Pelanggan baru</div>
            <div class="rep-kpi-value">{{ number_format($yearlyNewCustomers, 0, ',', '.') }}</div>
            <div class="rep-kpi-note">Akun / pelanggan baru</div>
        </a>
    </div>

    {{-- KPI Pelengkap Operasional --}}
    <div class="rep-kpi-strip-4">
        <a href="{{ route('admin.reports.index', array_filter(['tab' => 'monthly', 'year' => $selectedYear, 'month' => $selectedMonth])) }}"
           class="rep-kpi-card"
           title="Klik untuk melihat laporan detail bulanan">
            <div class="rep-kpi-label">Rata rata pemasukan</div>
            <div class="rep-kpi-value">Rp {{ number_format($avgMonthlyRevenue, 0, ',', '.') }}</div>
            <div class="rep-kpi-note">{{ $selectedMonth ? 'per hari' : 'per bulan' }}</div>
        </a>

        <a href="{{ route('admin.orders.index', array_filter(['year' => $selectedYear, 'month' => $selectedMonth])) }}"
           class="rep-kpi-card"
           title="Klik untuk melihat riwayat semua pesanan">
            <div class="rep-kpi-label">Jumlah transaksi</div>
            <div class="rep-kpi-value">{{ number_format($summaryTransactionsCount, 0, ',', '.') }}</div>
            <div class="rep-kpi-note">Pesanan aktif {{ strtolower($kpiScopeLabel ?? ('tahun ' . $selectedYear)) }}</div>
        </a>

        <a href="{{ route('admin.customers.index') }}"
           class="rep-kpi-card"
           title="Klik untuk masuk ke data master pelanggan">
            <div class="rep-kpi-label">Customer aktif</div>
            <div class="rep-kpi-value">{{ number_format($summaryActiveCustomers, 0, ',', '.') }}</div>
            <div class="rep-kpi-note">Pelanggan unik bertransaksi</div>
        </a>

        <a href="{{ route('admin.reports.index', array_filter(['tab' => 'products', 'year' => $selectedYear, 'month' => $selectedMonth])) }}"
           class="rep-kpi-card"
           title="Klik untuk melihat produk & profitabilitas">
            <div class="rep-kpi-label">Rata-rata per transaksi</div>
            <div class="rep-kpi-value">Rp {{ number_format($summaryAvgTransaction, 0, ',', '.') }}</div>
            <div class="rep-kpi-note">Nilai rata-rata keranjang</div>
        </a>
    </div>

    {{-- Ringkasan Rata-rata Hasil per 1 Tangki --}}
    @if(! empty($tankYieldSummary['has_data']))
        <div class="rep-card" style="padding:16px 20px;">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:12px;">
                <div>
                    <h2 class="rep-card-title" style="margin:0;">Rata-rata Hasil per 1 Tangki</h2>
                    <div style="font-size:12px;color:#64748b;margin-top:2px;">
                        Dihitung dari {{ $tankYieldSummary['completed_refills'] > 0 ? $tankYieldSummary['completed_refills'].' tangki selesai' : $tankYieldSummary['total_refills'].' tangki' }}
                        ({{ $tankYieldSummary['total_refills'] }} kali isi tangki pada periode ini)
                    </div>
                </div>
                <a href="{{ route('admin.tank-monitoring.index', array_filter(['year' => $selectedYear, 'month' => $selectedMonth])) }}"
                   class="rekap-lihat-btn">
                    Lihat Detail Tangki &rarr;
                </a>
            </div>

            <div class="rep-kpi-grid-4" style="margin-bottom:0;">
                <div class="rep-kpi-card" style="background:#f8fafc;border-left:3px solid #2563eb;">
                    <div class="rep-kpi-label">Rata-rata 1 Tangki</div>
                    <div class="rep-kpi-value" style="color:#1d4ed8;">
                        {{ number_format($tankYieldSummary['avg_gallons_per_tank'], 1, ',', '.') }}
                        <span style="font-size:13px;font-weight:600;color:#64748b;">galon</span>
                    </div>
                    <div class="rep-kpi-note">Habis dalam ~{{ number_format($tankYieldSummary['avg_days_per_tank'], 1, ',', '.') }} hari/tangki</div>
                </div>

                <div class="rep-kpi-card" style="background:#f8fafc;">
                    <div class="rep-kpi-label">Omzet per 1 Tangki</div>
                    <div class="rep-kpi-value" style="color:#15803d;">
                        Rp {{ number_format($tankYieldSummary['avg_revenue_per_tank'], 0, ',', '.') }}
                    </div>
                    <div class="rep-kpi-note">Margin tangki: Rp {{ number_format($tankYieldSummary['avg_margin_per_tank'], 0, ',', '.') }}</div>
                </div>

                <div class="rep-kpi-card" style="background:#f8fafc;">
                    <div class="rep-kpi-label">Biaya Air per Galon</div>
                    <div class="rep-kpi-value">
                        Rp {{ number_format($tankYieldSummary['avg_cost_per_gallon'], 0, ',', '.') }}
                    </div>
                    <div class="rep-kpi-note">Biaya tangki ~Rp {{ number_format($tankYieldSummary['avg_cost_per_tank'], 0, ',', '.') }}/isi</div>
                </div>

                <div class="rep-kpi-card" style="background:#f8fafc;">
                    <div class="rep-kpi-label">Efisiensi Pemakaian</div>
                    <div class="rep-kpi-value" style="color:{{ $tankYieldSummary['avg_yield_percent'] >= 80 ? '#15803d' : '#d97706' }};">
                        {{ number_format($tankYieldSummary['avg_yield_percent'], 1, ',', '.') }}%
                    </div>
                    <div class="rep-kpi-note">Dari kapasitas teoritis tangki</div>
                </div>
            </div>
        </div>
    @endif

    {{-- Tren Omzet Harian (Saat Filter Bulan Tertentu Dipilih) --}}
    @if($selectedMonth !== null && !empty($dailyTrend))
        <div class="rep-card" style="margin-top:16px;">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:8px;">
                <h2 class="rep-card-title" style="margin-bottom:0;">Tren omzet harian ({{ $monthOptions[$selectedMonth] ?? '' }} {{ $selectedYear }})</h2>
                @if(! empty($dailyTrend['has_data']))
                    <span style="font-size:12px;color:#475569;">
                        Puncak harian: <strong style="color:#2563eb;">{{ $dailyTrend['peak_label'] }}</strong>
                    </span>
                @endif
            </div>

            @if(empty($dailyTrend['has_data']))
                <p style="font-size:12.5px;color:#94a3b8;margin:4px 0 0;">Belum ada catatan transaksi pada bulan {{ $monthOptions[$selectedMonth] ?? '' }} {{ $selectedYear }}.</p>
            @else
                <div class="rep-daily-chart">
                    @foreach($dailyTrend['days'] as $day)
                        @php
                            $dayTip = '<strong>' . e($day['full_date']) . '</strong>'
                                . '<br>Omzet: Rp ' . number_format($day['revenue'], 0, ',', '.')
                                . '<br>Transaksi: ' . $day['orders'] . 'x • Galon: ' . $day['gallons'];
                        @endphp
                        <div class="rep-daily-col"
                             onmouseenter="showRepTooltip(event, '{{ $dayTip }}')"
                             onmousemove="moveRepTooltip(event)"
                             onmouseleave="hideRepTooltip()">
                            <div class="rep-daily-bar {{ $day['revenue'] <= 0 ? 'is-empty' : '' }}"
                                 style="height: {{ max(3, $day['pct']) }}%;"></div>
                        </div>
                    @endforeach
                </div>
                <div class="rep-daily-labels">
                    @foreach($dailyTrend['days'] as $idx => $day)
                        <div class="rep-daily-lbl">
                            {{ ($idx === 0 || $idx === count($dailyTrend['days']) - 1 || $idx % 3 === 0) ? $day['short'] : '' }}
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif

    {{-- Grafik Batang Berkelompok: Pemasukan dan pengeluaran per bulan --}}
    <div class="rep-card">
        <h2 class="rep-card-title">Pemasukan dan pengeluaran per bulan</h2>

        @if(! empty($gapMessage))
            <div class="rep-gap-banner">
                <strong>Catatan data kosong:</strong>
                <span>{{ $gapMessage }}</span>
            </div>
        @endif

        <div class="rep-bar-wrap">
            <div class="rep-bar-scroll">
                <div class="rep-bar-inner">
                    <div class="rep-bar-area">
                        <div class="rep-bar-grid">
                            @foreach($yearlyMoneyScale['ticks'] as $tick)
                                <div class="rep-grid-line">
                                    <span class="rep-grid-label">{{ $tick['label'] }}</span>
                                </div>
                            @endforeach
                        </div>

                        <div class="rep-bar-columns">
                            @foreach($monthlyReport as $m)
                                @php
                                    $tooltipHtml = '<strong>' . e($m['full_label'] . ' ' . $selectedYear) . '</strong>'
                                        . '<br><span style="color:#1d6fe8;">■</span> Pemasukan: Rp ' . number_format($m['income'], 0, ',', '.')
                                        . (($m['piutang'] ?? 0) > 0 ? ('<br><span style="color:#f59e0b;">■</span> Piutang: Rp ' . number_format($m['piutang'], 0, ',', '.')) : '')
                                        . '<br><span style="color:#f96b27;">■</span> Pengeluaran: Rp ' . number_format($m['expense'], 0, ',', '.')
                                        . '<br><span style="color:#6366f1;">■</span> Laba Real: Rp ' . number_format($m['profit'], 0, ',', '.')
                                        . (($m['piutang'] ?? 0) > 0 ? ('<br><span style="color:#10b981;">■</span> Laba stlh Piutang: Rp ' . number_format($m['profit_after_receivable'], 0, ',', '.')) : '');
                                @endphp
                                <div class="rep-bar-col"
                                     onmouseenter="showRepTooltip(event, '{{ $tooltipHtml }}')"
                                     onmousemove="moveRepTooltip(event)"
                                     onmouseleave="hideRepTooltip()"
                                     onclick="window.location='{{ route('admin.reports.index', ['tab' => 'monthly', 'year' => $selectedYear, 'period' => 'custom', 'date_from' => $m['start_date'], 'date_to' => $m['end_date']]) }}'">
                                    <div class="rep-bar-pair">
                                        <div class="rep-bar-stick income" style="height: {{ max(0, min(100, $m['income_pct'])) }}%;"></div>
                                        <div class="rep-bar-stick expense" style="height: {{ max(0, min(100, $m['expense_pct'])) }}%;"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="rep-month-labels">
                        @foreach($monthlyReport as $m)
                            <div class="rep-month-label">{{ $m['short_label'] }}</div>
                        @endforeach
                    </div>

                    <div class="rep-real-row" style="margin-top:6px;">
                        <span class="rep-real-axis income">Masuk</span>
                        <div class="rep-real-grid">
                            @foreach($monthlyReport as $m)
                                <div class="rep-real-val income {{ $m['income'] > 0 ? '' : 'is-zero' }}"
                                     title="Pemasukan {{ $m['full_label'] }}: Rp {{ number_format($m['income'], 0, ',', '.') }}">
                                    {{ $m['income'] > 0 ? number_format($m['income'], 0, ',', '.') : '-' }}
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="rep-real-row">
                        <span class="rep-real-axis expense">Keluar</span>
                        <div class="rep-real-grid">
                            @foreach($monthlyReport as $m)
                                <div class="rep-real-val expense {{ $m['expense'] > 0 ? '' : 'is-zero' }}"
                                     title="Pengeluaran {{ $m['full_label'] }}: Rp {{ number_format($m['expense'], 0, ',', '.') }}">
                                    {{ $m['expense'] > 0 ? number_format($m['expense'], 0, ',', '.') : '-' }}
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <div class="rep-legend">
                <span class="rep-legend-item">
                    <span class="rep-legend-square" style="background:#1d6fe8;"></span>
                    <span>Pemasukan</span>
                </span>
                <span class="rep-legend-item">
                    <span class="rep-legend-square" style="background:#f96b27;"></span>
                    <span>Pengeluaran</span>
                </span>
            </div>
        </div>
    </div>

    {{-- Grid Analitik 2x2 --}}
    <div class="rep-grid-2col">
        {{-- Kartu 1: Laba bersih per bulan (Grafik Batang Untung / Defisit + Angka Real) --}}
        <div class="rep-card">
            @php
                $totalYearlyProfitVal = (int) collect($monthlyReport)->sum('profit');
                $profitsArr = array_map(fn ($row) => (int) ($row['profit'] ?? 0), $monthlyReport);
                $maxPosProfit = max(0, ! empty($profitsArr) ? max($profitsArr) : 0);
                $maxNegProfit = max(0, ! empty($profitsArr) ? abs(min(0, min($profitsArr))) : 0);
                $hasNegativeProfit = $maxNegProfit > 0;

                if ($hasNegativeProfit) {
                    $totalSpan = max(1, $maxPosProfit + $maxNegProfit);
                    $posZonePct = min(72, max(28, (int) round(($maxPosProfit / $totalSpan) * 100)));
                    $negZonePct = 100 - $posZonePct;
                } else {
                    $posZonePct = 100;
                    $negZonePct = 0;
                }
            @endphp
            <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:10px;flex-wrap:wrap;">
                <h2 class="rep-card-title" style="margin:0;">Laba bersih per bulan</h2>
                <span style="font-size:11.5px;font-weight:700;padding:3px 9px;border-radius:999px;{{ $totalYearlyProfitVal >= 0 ? 'color:#15803d;background:#dcfce7;border:1px solid #bbf7d0;' : 'color:#b91c1c;background:#fee2e2;border:1px solid #fecaca;' }}">
                    Total: {{ $totalYearlyProfitVal < 0 ? '-Rp ' . number_format(abs($totalYearlyProfitVal), 0, ',', '.') : 'Rp ' . number_format($totalYearlyProfitVal, 0, ',', '.') }}
                </span>
            </div>

            <div class="rep-profit-scroll" style="flex:1;">
                <div class="rep-profit-inner">
                    <div class="rep-profit-plot" role="img" aria-label="Grafik batang laba bersih per bulan" style="{{ $hasNegativeProfit ? 'border-bottom:none;' : '' }}">
                        <div class="rep-profit-zone pos" style="height:{{ $posZonePct }}%;">
                            @foreach($monthlyReport as $m)
                                @php
                                    $pVal = (int) ($m['profit'] ?? 0);
                                    $posHeightPct = ($pVal > 0 && $maxPosProfit > 0)
                                        ? min(92, max(6, round(($pVal / $maxPosProfit) * 92, 1)))
                                        : 0;
                                    $pTooltip = '<strong>' . e($m['full_label'] . ' ' . $selectedYear) . '</strong>'
                                        . '<br><span style="color:#1d6fe8;">■</span> Pemasukan: Rp ' . number_format($m['income'], 0, ',', '.')
                                        . '<br><span style="color:#f96b27;">■</span> Pengeluaran: Rp ' . number_format($m['expense'], 0, ',', '.')
                                        . '<br><strong>Laba bersih: ' . ($pVal < 0 ? '-Rp ' . number_format(abs($pVal), 0, ',', '.') : 'Rp ' . number_format($pVal, 0, ',', '.')) . '</strong>';
                                @endphp
                                <div class="rep-profit-col"
                                     onmouseenter="showRepTooltip(event, '{{ $pTooltip }}')"
                                     onmousemove="moveRepTooltip(event)"
                                     onmouseleave="hideRepTooltip()"
                                     onclick="window.location='{{ route('admin.reports.index', ['tab' => 'monthly', 'year' => $selectedYear, 'period' => 'custom', 'date_from' => $m['start_date'], 'date_to' => $m['end_date']]) }}'">
                                    @if($posHeightPct > 0)
                                        <div class="rep-profit-stick pos" style="height:{{ $posHeightPct }}%;"></div>
                                    @endif
                                </div>
                            @endforeach
                        </div>

                        @if($hasNegativeProfit)
                            <div class="rep-profit-zone neg" style="height:{{ $negZonePct }}%;">
                                @foreach($monthlyReport as $m)
                                    @php
                                        $pVal = (int) ($m['profit'] ?? 0);
                                        $negHeightPct = ($pVal < 0 && $maxNegProfit > 0)
                                            ? min(92, max(6, round((abs($pVal) / $maxNegProfit) * 92, 1)))
                                            : 0;
                                        $pTooltip = '<strong>' . e($m['full_label'] . ' ' . $selectedYear) . '</strong>'
                                            . '<br><span style="color:#1d6fe8;">■</span> Pemasukan: Rp ' . number_format($m['income'], 0, ',', '.')
                                            . '<br><span style="color:#f96b27;">■</span> Pengeluaran: Rp ' . number_format($m['expense'], 0, ',', '.')
                                            . '<br><strong>Laba bersih: ' . ($pVal < 0 ? '-Rp ' . number_format(abs($pVal), 0, ',', '.') : 'Rp ' . number_format($pVal, 0, ',', '.')) . '</strong>';
                                    @endphp
                                    <div class="rep-profit-col"
                                         onmouseenter="showRepTooltip(event, '{{ $pTooltip }}')"
                                         onmousemove="moveRepTooltip(event)"
                                         onmouseleave="hideRepTooltip()"
                                         onclick="window.location='{{ route('admin.reports.index', ['tab' => 'monthly', 'year' => $selectedYear, 'period' => 'custom', 'date_from' => $m['start_date'], 'date_to' => $m['end_date']]) }}'">
                                        @if($negHeightPct > 0)
                                            <div class="rep-profit-stick neg" style="height:{{ $negHeightPct }}%;"></div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="rep-profit-labels-grid">
                        @foreach($monthlyReport as $m)
                            <div class="rep-profit-month-lbl">{{ $m['short_label'] }}</div>
                        @endforeach
                    </div>

                    <div class="rep-profit-labels-grid" style="padding-top:4px;">
                        @foreach($monthlyReport as $m)
                            @php
                                $pVal = (int) ($m['profit'] ?? 0);
                            @endphp
                            <div class="rep-profit-real-val {{ $pVal > 0 ? 'pos' : ($pVal < 0 ? 'neg' : 'zero') }}"
                                 title="Laba bersih {{ $m['full_label'] }}: {{ $pVal < 0 ? '-Rp ' . number_format(abs($pVal), 0, ',', '.') : 'Rp ' . number_format($pVal, 0, ',', '.') }}">
                                @if($pVal > 0)
                                    +{{ number_format($pVal, 0, ',', '.') }}
                                @elseif($pVal < 0)
                                    -{{ number_format(abs($pVal), 0, ',', '.') }}
                                @else
                                    -
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="rep-legend">
                <span class="rep-legend-item">
                    <span class="rep-legend-square" style="background:#10b981;"></span>
                    <span>Untung (+)</span>
                </span>
                <span class="rep-legend-item">
                    <span class="rep-legend-square" style="background:#e11d48;"></span>
                    <span>Defisit (-)</span>
                </span>
            </div>
        </div>

        {{-- Kartu 2: Komposisi pengeluaran (Donut Chart) --}}
        <div class="rep-card">
            <h2 class="rep-card-title">Komposisi pengeluaran</h2>

            <div style="flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:4px 0;">
                @if(empty($expenseComposition) || $yearlyExpenses <= 0)
                    <svg viewBox="0 0 150 150" width="144" height="144" role="img" aria-label="Komposisi pengeluaran kosong">
                        <circle cx="75" cy="75" r="52" fill="none" stroke="#eef2f6" stroke-width="24"></circle>
                    </svg>
                    <p style="font-size:12px;color:#94a3b8;margin:10px 0 0 0;">Belum ada pengeluaran pada tahun {{ $selectedYear }}.</p>
                @else
                    <svg viewBox="0 0 150 150" width="150" height="150" role="img" aria-label="Grafik komposisi pengeluaran">
                        <circle cx="75" cy="75" r="52" fill="none" stroke="#f1f5f9" stroke-width="24"></circle>
                        @foreach($expenseComposition as $slice)
                            <circle class="donut-slice"
                                    cx="75"
                                    cy="75"
                                    r="52"
                                    fill="none"
                                    stroke="{{ $slice['color'] }}"
                                    stroke-width="24"
                                    stroke-dasharray="{{ $slice['dash_array'] }}"
                                    stroke-dashoffset="{{ $slice['dash_offset'] }}"
                                    transform="rotate(-90 75 75)"
                                    onmouseenter="showRepTooltip(event, '<strong>{{ e($slice['label']) }}</strong><br>Rp {{ number_format($slice['amount'], 0, ',', '.') }} ({{ $slice['pct'] }}%)')"
                                    onmousemove="moveRepTooltip(event)"
                                    onmouseleave="hideRepTooltip()"></circle>
                        @endforeach
                    </svg>

                    <div class="rep-legend" style="margin-top:14px;gap:8px 14px;">
                        @foreach($expenseComposition as $slice)
                            <span class="rep-legend-item" title="Rp {{ number_format($slice['amount'], 0, ',', '.') }} ({{ $slice['pct'] }}%)">
                                <span class="rep-legend-square" style="background:{{ $slice['color'] }};"></span>
                                <span>{{ $slice['label'] }}</span>
                            </span>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        {{-- Kartu 3: Pemasukan per produk --}}
        <div class="rep-card">
            <h2 class="rep-card-title">Pemasukan per produk</h2>
            <div class="rep-progress-list">
                @foreach($productBreakdown as $prod)
                    <div class="rep-progress-row">
                        <div class="rep-progress-head">
                            <span class="rep-progress-name">{{ $prod['label'] }}</span>
                            <span class="rep-progress-meta">{{ $prod['compact'] }} ({{ $prod['pct'] }}%)</span>
                        </div>
                        <div class="rep-progress-track">
                            <div class="rep-progress-fill" style="width:{{ max(0, min(100, $prod['pct'])) }}%;background:{{ $prod['color'] }};"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Kartu 4: Metode pembayaran --}}
        <div class="rep-card">
            <h2 class="rep-card-title">Metode pembayaran</h2>
            <div class="rep-progress-list">
                @foreach($paymentMethodShares as $pm)
                    <div class="rep-progress-row">
                        <div class="rep-progress-head">
                            <span class="rep-progress-name">{{ $pm['label'] }}</span>
                            <span class="rep-progress-meta">{{ $pm['pct'] }}%</span>
                        </div>
                        <div class="rep-progress-track">
                            <div class="rep-progress-fill" style="width:{{ max(0, min(100, $pm['pct'])) }}%;background:{{ $pm['color'] }};"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Tabel Rekap Per Bulan --}}
    <div class="rep-card">
        <h2 class="rep-card-title">Rekap per bulan</h2>
        <div class="rekap-table-wrap rekap-monthly-wrap">
            <table class="rekap-table rekap-monthly-table">
                <thead>
                    <tr>
                        <th>Bulan</th>
                        <th class="num">Pemasukan</th>
                        <th class="num">Piutang</th>
                        <th class="num">Pengeluaran</th>
                        <th class="num">Laba Real</th>
                        <th class="num">Laba Setelah Piutang Dibayar</th>
                        <th class="num">Galon</th>
                        <th class="num">Pelanggan baru</th>
                        <th style="text-align:right;width:82px;"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($monthlyReport as $m)
                        @php
                            $isSelectedRow = $selectedMonth && (int) $selectedMonth === (int) $m['month'];
                        @endphp
                        <tr class="rekap-data-row" style="{{ $isSelectedRow ? 'background:#eff6ff;font-weight:600;' : '' }}">
                            <td style="font-weight:500;">
                                {{ $m['full_label'] }}
                                @if($isSelectedRow)
                                    <span style="font-size:10px;background:#2563eb;color:#ffffff;padding:1px 6px;border-radius:4px;margin-left:5px;font-weight:700;">Dipilih</span>
                                @endif
                            </td>
                            <td class="num">Rp {{ number_format($m['income'], 0, ',', '.') }}</td>
                            <td class="num" style="{{ ($m['piutang'] ?? 0) > 0 ? 'color:#b45309;font-weight:600;' : '' }}">Rp {{ number_format($m['piutang'] ?? 0, 0, ',', '.') }}</td>
                            <td class="num">Rp {{ number_format($m['expense'], 0, ',', '.') }}</td>
                            <td class="num" style="{{ $m['profit'] < 0 ? 'color:#dc2626;' : '' }}">Rp {{ number_format($m['profit'], 0, ',', '.') }}</td>
                            <td class="num" style="{{ ($m['profit_after_receivable'] ?? 0) < 0 ? 'color:#dc2626;' : 'color:#16a34a;' }};font-weight:600;">Rp {{ number_format($m['profit_after_receivable'] ?? 0, 0, ',', '.') }}</td>
                            <td class="num">{{ number_format($m['gallons'], 0, ',', '.') }}</td>
                            <td class="num">{{ number_format($m['new_customers'], 0, ',', '.') }}</td>
                            <td style="text-align:right;">
                                <a href="{{ route('admin.reports.index', ['tab' => 'yearly', 'year' => $selectedYear, 'month' => $m['month']]) }}"
                                   class="rekap-lihat-btn rekap-action-desktop" style="{{ $isSelectedRow ? 'background:#2563eb;color:#ffffff;border-color:#2563eb;' : '' }}">
                                    {{ $isSelectedRow ? 'Aktif' : 'Lihat' }}
                                </a>

                                <button type="button"
                                        class="rekap-mob-toggle-btn"
                                        onclick="toggleRekapMobDetail({{ $m['month'] }}, this)"
                                        aria-expanded="false"
                                        aria-label="Lihat detail rekap {{ $m['full_label'] }}"
                                        title="Lihat detail">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <polyline points="6 9 12 15 18 9"></polyline>
                                    </svg>
                                </button>
                            </td>
                        </tr>

                        <tr id="rekapMobDetail-{{ $m['month'] }}" class="rekap-mobile-detail-row">
                            <td colspan="9" class="rekap-mobile-detail-cell">
                                <div class="rekap-mob-detail-grid">
                                    <div>
                                        <div class="rekap-mob-detail-lbl">Piutang</div>
                                        <div class="rekap-mob-detail-val" style="{{ ($m['piutang'] ?? 0) > 0 ? 'color:#b45309;' : '' }}">Rp {{ number_format($m['piutang'] ?? 0, 0, ',', '.') }}</div>
                                    </div>
                                    <div>
                                        <div class="rekap-mob-detail-lbl">Pengeluaran</div>
                                        <div class="rekap-mob-detail-val">Rp {{ number_format($m['expense'], 0, ',', '.') }}</div>
                                    </div>
                                    <div>
                                        <div class="rekap-mob-detail-lbl">Laba Setelah Piutang</div>
                                        <div class="rekap-mob-detail-val" style="{{ ($m['profit_after_receivable'] ?? 0) < 0 ? 'color:#dc2626;' : 'color:#16a34a;' }}">Rp {{ number_format($m['profit_after_receivable'] ?? 0, 0, ',', '.') }}</div>
                                    </div>
                                    <div>
                                        <div class="rekap-mob-detail-lbl">Pelanggan Baru</div>
                                        <div class="rekap-mob-detail-val">{{ number_format($m['new_customers'], 0, ',', '.') }}</div>
                                    </div>
                                </div>
                                <div style="display:flex;justify-content:flex-end;padding-top:8px;border-top:1px dashed #cbd5e1;">
                                    <a href="{{ route('admin.reports.index', ['tab' => 'yearly', 'year' => $selectedYear, 'month' => $m['month']]) }}"
                                       class="rekap-lihat-btn" style="{{ $isSelectedRow ? 'background:#2563eb;color:#ffffff;border-color:#2563eb;' : '' }}">
                                        {{ $isSelectedRow ? 'Bulan Aktif' : 'Lihat Bulan Ini' }}
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Rincian Pemasukan Mitra Agen --}}
    @if(! empty($agentSummaryList))
        <div class="rep-card">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:14px;">
                <div>
                    <h2 class="rep-card-title" style="margin-bottom:2px;">Pemasukan &amp; Kontribusi Agen ({{ $kpiScopeLabel ?? ('Tahun ' . $selectedYear) }})</h2>
                    <p class="rep-subtitle" style="margin:0;">Rincian total pemasukan, galon terjual, dan jumlah pesanan per mitra agen.</p>
                </div>
                <a href="{{ route('admin.agents.index', ['tab' => 'pesanan']) }}" class="rekap-lihat-btn">
                    Lihat Semua Pesanan Agen
                </a>
            </div>

            <div class="rekap-table-wrap">
                <table class="rekap-table">
                    <thead>
                        <tr>
                            <th>Nama Mitra Agen</th>
                            <th class="num">Pesanan</th>
                            <th class="num">Galon Terjual</th>
                            <th class="num">Total Pemasukan</th>
                            <th style="text-align:right;">Kontribusi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $totalAllAgentRev = max(1, $agentRevenueTotal ?? 1);
                        @endphp
                        @foreach($agentSummaryList as $aSum)
                            @php
                                $aPct = round(($aSum['total'] / $totalAllAgentRev) * 100, 1);
                            @endphp
                            <tr>
                                <td style="font-weight:600;color:#0f172a;">
                                    {{ $aSum['name'] }}
                                </td>
                                <td class="num">{{ number_format($aSum['orders'], 0, ',', '.') }} pesanan</td>
                                <td class="num">{{ number_format($aSum['gallons'], 0, ',', '.') }} galon</td>
                                <td class="num" style="font-weight:700;color:#0284c7;">
                                    Rp {{ number_format($aSum['total'], 0, ',', '.') }}
                                </td>
                                <td style="text-align:right;">
                                    <span class="rep-badge-soft blue">{{ $aPct }}%</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- Kartu Aksi Operasional Ringkas (Cetak PDF & Pengeluaran) --}}
    <div class="rep-footer-note">
        <div>
            <div style="font-size:13.5px;font-weight:700;color:#0f172a;">Laporan Penjualan &amp; Keuangan TOYA+</div>
            <div style="font-size:12px;color:#64748b;margin-top:2px;">
                Akses detail transaksi per periode, bukti pengeluaran operasional, dan versi cetak PDF manajerial.
            </div>
        </div>
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <a href="{{ route('admin.finance.print-report', $printParams) }}" target="_blank" class="rep-action-btn">
                Cetak / Unduh PDF
            </a>
            <a href="{{ route('admin.reports.index', ['tab' => 'monthly', 'year' => $selectedYear]) }}" class="rep-action-btn primary">
                {{ $isManagerReadOnly ? 'Lihat Detail Bulanan & Pengeluaran' : 'Input / Lihat Pengeluaran' }}
            </a>
        </div>
    </div>

@elseif($activeTab === 'products')
    {{-- ===================================================================== --}}
    {{-- TAB 3: PRODUK & PROFITABILITAS                                        --}}
    {{-- ===================================================================== --}}
    @php
        $prodScopeLabel = $selectedMonth ? ($monthOptions[$selectedMonth] ?? '') . ' ' . $selectedYear : 'Tahun ' . $selectedYear;
    @endphp

    <div class="rep-kpi-grid-4">
        <div class="rep-kpi-card">
            <div class="rep-kpi-label">Omzet produk ({{ $prodScopeLabel }})</div>
            <div class="rep-kpi-value">Rp {{ number_format($productKpis['revenue'] ?? 0, 0, ',', '.') }}</div>
            <div class="rep-kpi-note">{{ number_format($productKpis['qty'], 0, ',', '.') }} unit terjual</div>
        </div>
        <div class="rep-kpi-card">
            <div class="rep-kpi-label">Total modal (HPP)</div>
            <div class="rep-kpi-value" style="color:#475569;">Rp {{ number_format($productKpis['cost'] ?? 0, 0, ',', '.') }}</div>
            <div class="rep-kpi-note">Berdasarkan harga beli barang</div>
        </div>
        <div class="rep-kpi-card">
            <div class="rep-kpi-label">Laba kotor barang</div>
            <div class="rep-kpi-value" style="color:#6366f1;">Rp {{ number_format($productKpis['profit'] ?? 0, 0, ',', '.') }}</div>
            <div class="rep-kpi-note">Selisih harga jual &amp; modal barang</div>
        </div>
        <div class="rep-kpi-card">
            <div class="rep-kpi-label">Margin rata-rata produk</div>
            <div class="rep-kpi-value">{{ number_format($productKpis['margin_pct'], 1, ',', '.') }}%</div>
            <div class="rep-kpi-note">Keuntungan per Rp omzet</div>
        </div>
    </div>

    <div class="rep-grid-2col">
        {{-- Stacked Bar Chart: Modal vs Profit per Bulan --}}
        <div class="rep-card">
            <h2 class="rep-card-title">Modal vs profit per bulan ({{ $selectedYear }})</h2>

            <div class="rep-bar-wrap">
                <div class="rep-bar-area">
                    <div class="rep-bar-grid">
                        @foreach($modalProfitScale['ticks'] as $tick)
                            <div class="rep-grid-line">
                                <span class="rep-grid-label">{{ $tick['label'] }}</span>
                            </div>
                        @endforeach
                    </div>

                    <div class="rep-bar-columns">
                        @foreach($monthlyModalProfit as $mp)
                            @php
                                $mpTooltip = '<strong>' . e($mp['full_label'] . ' ' . $selectedYear) . '</strong>'
                                    . '<br>Omzet: Rp ' . number_format($mp['revenue'], 0, ',', '.')
                                    . '<br><span style="color:#cbd5e1;">■</span> Modal (HPP): Rp ' . number_format($mp['cost'], 0, ',', '.')
                                    . '<br><span style="color:#6366f1;">■</span> Profit: Rp ' . number_format($mp['profit'], 0, ',', '.')
                                    . '<br>Margin: ' . number_format($mp['margin_pct'], 1, ',', '.') . '%';
                            @endphp
                            <div class="rep-bar-col"
                                 onmouseenter="showRepTooltip(event, '{{ $mpTooltip }}')"
                                 onmousemove="moveRepTooltip(event)"
                                 onmouseleave="hideRepTooltip()">
                                <div class="rep-stacked-stick">
                                    @if($mp['profit_pct'] > 0)
                                        <div class="rep-stack-seg profit" style="height: {{ $mp['profit_pct'] }}%;"></div>
                                    @endif
                                    @if($mp['cost_pct'] > 0)
                                        <div class="rep-stack-seg cost" style="height: {{ $mp['cost_pct'] }}%;"></div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="rep-month-labels">
                    @foreach($monthlyModalProfit as $mp)
                        <div class="rep-month-label">{{ $mp['short_label'] }}</div>
                    @endforeach
                </div>

                <div class="rep-legend">
                    <span class="rep-legend-item">
                        <span class="rep-legend-square" style="background:#6366f1;"></span>
                        <span>Keuntungan (Profit)</span>
                    </span>
                    <span class="rep-legend-item">
                        <span class="rep-legend-square" style="background:#94a3b8;"></span>
                        <span>Modal (HPP)</span>
                    </span>
                </div>
            </div>
        </div>

        {{-- Bar Horizontal Kontribusi Omzet per Produk --}}
        <div class="rep-card">
            <h2 class="rep-card-title">Kontribusi omzet per barang ({{ $prodScopeLabel }})</h2>
            <div class="rep-progress-list">
                @foreach($productRows as $pr)
                    <div class="rep-progress-row">
                        <div class="rep-progress-head">
                            <span class="rep-progress-name">
                                <strong style="color:#0b2545;">{{ $pr['code'] }}</strong> • {{ $pr['name'] }}
                            </span>
                            <span class="rep-progress-meta">
                                {{ $pr['compact_revenue'] }} ({{ number_format($pr['qty'], 0, ',', '.') }} {{ $pr['unit'] }} • {{ number_format($pr['revenue_pct'], 1, ',', '.') }}%)
                            </span>
                        </div>
                        <div class="rep-progress-track">
                            <div class="rep-progress-fill" style="width:{{ $pr['bar_pct'] }}%;background:{{ $pr['badge_tone'] === 'amber' ? '#f59e0b' : '#3b82f6' }};"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Tabel Evaluasi Profit & Margin per Barang --}}
    <div class="rep-card">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:14px;">
            <h2 class="rep-card-title" style="margin-bottom:0;">Evaluasi margin &amp; keuntungan per barang</h2>
            <a href="{{ route('admin.products-stock.index') }}" class="rekap-lihat-btn">Kelola Data Barang</a>
        </div>
        <div class="rekap-table-wrap">
            <table class="rekap-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Barang</th>
                        <th>Satuan</th>
                        <th class="num">Qty Terjual</th>
                        <th class="num">Omzet</th>
                        <th class="num">Total Modal</th>
                        <th class="num">Keuntungan</th>
                        <th class="num">Margin</th>
                        <th>Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($productRows as $pr)
                        <tr>
                            <td style="font-weight:700;color:#0b2545;">{{ $pr['code'] }}</td>
                            <td>{{ $pr['name'] }}</td>
                            <td>{{ $pr['unit'] }}</td>
                            <td class="num">{{ number_format($pr['qty'], 0, ',', '.') }}</td>
                            <td class="num" style="font-weight:600;">Rp {{ number_format($pr['revenue'], 0, ',', '.') }}</td>
                            <td class="num">Rp {{ number_format($pr['cost'], 0, ',', '.') }}</td>
                            <td class="num" style="font-weight:700;color:#6366f1;">Rp {{ number_format($pr['profit'], 0, ',', '.') }}</td>
                            <td class="num">{{ number_format($pr['margin_pct'], 1, ',', '.') }}%</td>
                            <td><span class="rep-badge-soft {{ $pr['badge_tone'] }}">{{ $pr['badge_label'] }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

@elseif($activeTab === 'customers')
    {{-- ===================================================================== --}}
    {{-- TAB 4: ANALISIS PELANGGAN                                             --}}
    {{-- ===================================================================== --}}
    @php
        $custScopeLabel = $selectedMonth ? ($monthOptions[$selectedMonth] ?? '') . ' ' . $selectedYear : 'Tahun ' . $selectedYear;
    @endphp

    {{-- Segmentasi Customer (4 Kartu) --}}
    <div class="rep-kpi-grid-4">
        @foreach($customerSegments as $seg)
            <div class="rep-kpi-card">
                <div class="rep-kpi-label">{{ $seg['label'] }} ({{ $custScopeLabel }})</div>
                <div class="rep-kpi-value">{{ number_format($seg['count'], 0, ',', '.') }}</div>
                <div class="rep-kpi-note">{{ $seg['desc'] }}</div>
            </div>
        @endforeach
    </div>

    <div class="rep-grid-2col">
        {{-- Top 10 Customer + Insight Konsentrasi Omzet --}}
        <div class="rep-card">
            <h2 class="rep-card-title">Top 10 customer ({{ $custScopeLabel }})</h2>

            @if($totalActiveCustomersInScope > 0)
                <div class="rep-insight-box">
                    <strong>Ringkasan konsentrasi:</strong>
                    3 customer teratas menyumbang <strong>{{ number_format($top3SharePct, 1, ',', '.') }}%</strong> dari total omzet;
                    <strong>{{ $paretoCount }} customer</strong> ({{ number_format($paretoCustomerSharePct, 1, ',', '.') }}% dari {{ $totalActiveCustomersInScope }} customer aktif) menghasilkan sekitar <strong>80% omzet</strong>.
                </div>

                <div class="rep-progress-list">
                    @foreach($topCustomers as $tc)
                        <div class="rep-progress-row">
                            <div class="rep-progress-head">
                                <span class="rep-progress-name">
                                    {{ $tc['name'] }}
                                    @if($tc['customer_code'] !== '')
                                        <span style="color:#64748b;font-weight:400;">({{ $tc['customer_code'] }})</span>
                                    @endif
                                </span>
                                <span class="rep-progress-meta">
                                    {{ $tc['compact'] }} ({{ $tc['orders'] }}x • {{ $tc['gallons'] }} galon • {{ number_format($tc['share_pct'], 1, ',', '.') }}%)
                                </span>
                            </div>
                            <div class="rep-progress-track">
                                <div class="rep-progress-fill" style="width:{{ $tc['bar_pct'] }}%;background:#3b82f6;"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <p style="font-size:13px;color:#64748b;margin:0;">Belum ada data transaksi pelanggan pada periode ini.</p>
            @endif
        </div>

        {{-- Pelanggan Baru vs Pelanggan Lama per Bulan --}}
        <div class="rep-card">
            <h2 class="rep-card-title">Pelanggan baru vs pelanggan lama per bulan ({{ $selectedYear }})</h2>

            <div class="rep-bar-wrap">
                <div class="rep-bar-area" style="height:175px;">
                    <div class="rep-bar-columns" style="padding:0 4px;">
                        @foreach($monthlyNewVsRepeat as $mr)
                            @php
                                $mrTooltip = '<strong>' . e($mr['full_label'] . ' ' . $selectedYear) . '</strong>'
                                    . '<br><span style="color:#3b82f6;">■</span> Pelanggan baru: ' . $mr['new_customers']
                                    . '<br><span style="color:#6366f1;">■</span> Pelanggan lama: ' . $mr['repeat_customers'];
                            @endphp
                            <div class="rep-bar-col"
                                 onmouseenter="showRepTooltip(event, '{{ $mrTooltip }}')"
                                 onmousemove="moveRepTooltip(event)"
                                 onmouseleave="hideRepTooltip()">
                                <div class="rep-bar-pair">
                                    <div class="rep-bar-stick" style="background:#3b82f6;height: {{ $mr['new_pct'] }}%;"></div>
                                    <div class="rep-bar-stick" style="background:#6366f1;height: {{ $mr['repeat_pct'] }}%;"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="rep-month-labels">
                    @foreach($monthlyNewVsRepeat as $mr)
                        <div class="rep-month-label">{{ $mr['short_label'] }}</div>
                    @endforeach
                </div>

                <div class="rep-legend">
                    <span class="rep-legend-item">
                        <span class="rep-legend-square" style="background:#3b82f6;"></span>
                        <span>Pelanggan baru</span>
                    </span>
                    <span class="rep-legend-item">
                        <span class="rep-legend-square" style="background:#6366f1;"></span>
                        <span>Pelanggan lama (repeat)</span>
                    </span>
                </div>
            </div>
        </div>
    </div>

    {{-- Daftar Customer Langganan Perlu Follow-Up --}}
    <div class="rep-card">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:14px;">
            <div>
                <h2 class="rep-card-title" style="margin-bottom:2px;">Customer rutin yang lama tidak order (Perlu follow-up)</h2>
                <p class="rep-subtitle" style="margin:0;">Pelanggan yang pernah pesan minimal 3 kali namun belum pesan lagi lebih dari 30 hari.</p>
            </div>
            <a href="{{ route('admin.customers.index', ['segment' => 'follow_up']) }}" class="rekap-lihat-btn">Buka Halaman Pelanggan</a>
        </div>

        @if(empty($followUpCustomers))
            <div style="padding:18px;text-align:center;color:#64748b;font-size:13px;">
                Belum ada pelanggan rutin yang melewati batas 30 hari tanpa pesanan.
            </div>
        @else
            <div class="rekap-table-wrap">
                <table class="rekap-table">
                    <thead>
                        <tr>
                            <th>Pelanggan</th>
                            <th class="num">Total Order</th>
                            <th class="num">Total Belanja</th>
                            <th>Order Terakhir</th>
                            <th class="num">Jeda</th>
                            <th style="text-align:right;">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($followUpCustomers as $fc)
                            <tr>
                                <td>
                                    <div style="font-weight:600;color:#0f172a;">{{ $fc['name'] }}</div>
                                    <div style="font-size:11.5px;color:#64748b;">
                                        {{ $fc['customer_code'] !== '' ? $fc['customer_code'] . ' • ' : '' }}{{ $fc['phone'] }}
                                    </div>
                                </td>
                                <td class="num">{{ number_format($fc['total_orders'], 0, ',', '.') }}x</td>
                                <td class="num">{{ $fc['compact_spent'] }}</td>
                                <td>{{ $fc['last_order_label'] }}</td>
                                <td class="num"><span class="rep-badge-soft amber">{{ $fc['days_ago'] }} hari</span></td>
                                <td style="text-align:right;">
                                    <div style="display:inline-flex;align-items:center;gap:6px;">
                                        @if($fc['id'])
                                            <a href="{{ route('admin.customers.index', ['history_customer' => $fc['id']]) }}"
                                               class="rekap-lihat-btn"
                                               style="display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;padding:0;border-radius:6px;"
                                               title="Lihat Riwayat Pelanggan"
                                               aria-label="Riwayat">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <circle cx="12" cy="12" r="10"></circle>
                                                    <polyline points="12 6 12 12 16 14"></polyline>
                                                </svg>
                                                <span class="sr-only">Riwayat</span>
                                            </a>
                                        @endif
                                        @if($fc['whatsapp_url'])
                                            <a href="{{ $fc['whatsapp_url'] }}"
                                               target="_blank"
                                               rel="noopener"
                                               class="rep-wa-btn"
                                               style="display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;padding:0;border-radius:6px;"
                                               title="Chat WhatsApp"
                                               aria-label="Chat WhatsApp">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                                    <path d="M12.04 2c-5.46 0-9.91 4.45-9.91 9.91 0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.816 9.816 0 0 0 12.04 2zm.01 1.67c4.54 0 8.24 3.7 8.24 8.24 0 2.2-.86 4.28-2.42 5.84-1.56 1.56-3.64 2.42-5.84 2.42-1.44 0-2.86-.38-4.12-1.13l-.3-.18-3.06.8.82-2.98-.19-.31a8.18 8.18 0 0 1-1.25-4.46c0-4.54 3.7-8.24 8.24-8.24zm-3.61 4.15c-.2 0-.44.07-.67.33-.23.26-.88.86-.88 2.1s.9 2.44 1.02 2.61c.13.16 1.74 2.76 4.28 3.79.61.24 1.08.39 1.45.51.61.2 1.17.17 1.61.1.49-.07 1.52-.62 1.73-1.22.21-.6.21-1.12.15-1.22-.06-.11-.23-.17-.48-.3s-1.52-.75-1.75-.84c-.24-.08-.41-.13-.58.13-.17.26-.67.84-.82 1.01-.15.17-.3.19-.55.07-.25-.13-1.07-.39-2.03-1.25-.75-.67-1.26-1.5-1.41-1.75-.15-.26-.02-.39.11-.52.11-.11.25-.3.38-.44.13-.15.17-.26.25-.43.08-.17.04-.33-.02-.46-.06-.13-.58-1.41-.8-1.93-.21-.51-.43-.44-.59-.45l-.5-.01z"/>
                                                </svg>
                                                <span class="sr-only">Chat WA</span>
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

@elseif($activeTab === 'monthly')
    {{-- ===================================================================== --}}
    {{-- TAB 2: LAPORAN BULANAN / DETAIL PERIODE & PENGELUARAN                 --}}
    {{-- ===================================================================== --}}

    {{-- Header Sederhana Laporan Periode / Bulanan --}}
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;flex-wrap:wrap;gap:10px;">
        <div>
            <div style="font-size:16px;font-weight:700;color:#0f172a;">Periode: {{ $periodFromLabel }} – {{ $periodToLabel }}</div>
            <div style="font-size:12px;color:#64748b;margin-top:2px;">Rincian transaksi penjualan, pembayaran masuk, dan pengeluaran operasional.</div>
        </div>
        <div style="display:flex;align-items:center;gap:8px;">
            <a href="{{ route('admin.finance.print-report', $printParams) }}" target="_blank" class="rep-action-btn" style="height:34px;padding:0 14px;font-size:12px;">
                Cetak / Unduh PDF
            </a>
        </div>
    </div>

    {{-- 6 KPI Ringkasan Keuangan Periode (Termasuk Pemasukan Lain) --}}
    <div class="rep-kpi-grid-6">
        <a href="#rekap-transaksi" class="rep-kpi-card" title="Klik untuk scroll ke tabel rekap transaksi">
            <div class="rep-kpi-label">Total Nilai Penjualan</div>
            <div class="rep-kpi-value">Rp {{ number_format($totalSalesValue, 0, ',', '.') }}</div>
            <div class="rep-kpi-note">{{ number_format($totalValidOrders, 0, ',', '.') }} pesanan sah ({{ number_format($cancelledOrdersCount, 0, ',', '.') }} batal)</div>
        </a>

        <a href="#rekap-transaksi" class="rep-kpi-card" title="Klik untuk scroll ke tabel rekap transaksi">
            <div class="rep-kpi-label">Pembayaran Diterima (Lunas)</div>
            <div class="rep-kpi-value" style="color:#2563eb;">Rp {{ number_format($realizedRevenue, 0, ',', '.') }}</div>
            <div class="rep-kpi-note">Termasuk penjualan &amp; pemasukan lain</div>
        </a>

        <a href="{{ route('admin.expenses.index', ['tab' => 'pemasukan', 'year' => $selectedYear, 'month' => $selectedMonth ?? 'all']) }}"
           class="rep-kpi-card"
           style="border-left:3px solid #10b981;"
           title="Klik untuk masuk ke data pemasukan lain non-galon">
            <div class="rep-kpi-label">Pemasukan Lain</div>
            <div class="rep-kpi-value" style="color:#059669;">Rp {{ number_format($totalOtherIncome, 0, ',', '.') }}</div>
            <div class="rep-kpi-note">{{ $otherIncomes->count() }} transaksi non-galon</div>
        </a>

        <a href="{{ route('admin.orders.index', ['payment_status' => 'belum_lunas']) }}"
           class="rep-kpi-card"
           style="border-left:3px solid {{ $unrealizedSalesValue > 0 ? '#ef4444' : '#cbd5e1' }};"
           title="Klik untuk melihat daftar pesanan yang belum lunas (piutang)">
            <div class="rep-kpi-label">Total Piutang</div>
            <div class="rep-kpi-value" style="color:{{ $unrealizedSalesValue > 0 ? '#b91c1c' : '#0f172a' }};">Rp {{ number_format($unrealizedSalesValue, 0, ',', '.') }}</div>
            <div class="rep-kpi-note">Total piutang: Rp {{ number_format($unrealizedSalesValue, 0, ',', '.') }} ({{ $receivableOrders->count() }} pesanan)</div>
        </a>

        <a href="{{ route('admin.expenses.index', ['tab' => 'pengeluaran', 'year' => $selectedYear, 'month' => $selectedMonth ?? 'all']) }}"
           class="rep-kpi-card"
           title="Klik untuk masuk ke data pengeluaran operasional">
            <div class="rep-kpi-label">Total Pengeluaran Operasional</div>
            <div class="rep-kpi-value" style="color:#f43f5e;">Rp {{ number_format($totalExpenses, 0, ',', '.') }}</div>
            <div class="rep-kpi-note">{{ $expenses->count() }} catatan pengeluaran pada periode ini</div>
        </a>

        <a href="#rekap-transaksi" class="rep-kpi-card" title="Klik untuk melihat rekap detail kas">
            <div class="rep-kpi-label">Laba / Rugi Bersih (Cashflow)</div>
            <div class="rep-kpi-value" style="color:{{ $netProfitCash >= 0 ? '#0f172a' : '#dc2626' }};">
                Rp {{ number_format($netProfitCash, 0, ',', '.') }}
            </div>
            <div class="rep-kpi-note">Selisih pembayaran diterima dikurangi pengeluaran</div>
        </a>
    </div>

    {{-- Tren Omzet Harian (khusus filter periode/bulan) --}}
    <div class="rep-card">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:8px;">
            <h2 class="rep-card-title" style="margin-bottom:0;">Tren omzet harian</h2>
            @if(! empty($dailyTrend['has_data']))
                <span style="font-size:12px;color:#475569;">
                    Puncak harian: <strong style="color:#2563eb;">{{ $dailyTrend['peak_label'] }}</strong>
                </span>
            @endif
        </div>

        @if(empty($dailyTrend['has_data']))
            <p style="font-size:12.5px;color:#94a3b8;margin:4px 0 0;">Belum ada transaksi pada rentang tanggal yang dipilih.</p>
        @else
            <div class="rep-daily-chart">
                @foreach($dailyTrend['days'] as $day)
                    @php
                        $dayTip = '<strong>' . e($day['full_date']) . '</strong>'
                            . '<br>Omzet: Rp ' . number_format($day['revenue'], 0, ',', '.')
                            . '<br>Transaksi: ' . $day['orders'] . 'x • Galon: ' . $day['gallons'];
                    @endphp
                    <div class="rep-daily-col"
                         onmouseenter="showRepTooltip(event, '{{ $dayTip }}')"
                         onmousemove="moveRepTooltip(event)"
                         onmouseleave="hideRepTooltip()">
                        <div class="rep-daily-bar {{ $day['revenue'] <= 0 ? 'is-empty' : '' }}"
                             style="height: {{ max(3, $day['pct']) }}%;"></div>
                    </div>
                @endforeach
            </div>
            <div class="rep-daily-labels">
                @foreach($dailyTrend['days'] as $idx => $day)
                    <div class="rep-daily-lbl">
                        {{ ($idx === 0 || $idx === count($dailyTrend['days']) - 1 || $idx % 3 === 0) ? $day['short'] : '' }}
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Ringkasan Volume Galon & Stok --}}
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;margin-bottom:16px;">
        <div class="rep-kpi-card">
            <div class="rep-kpi-label">Volume Galon Terjual</div>
            <div class="rep-kpi-value" style="font-size:18px;">
                {{ number_format($qtyIsiUlangSold + $qtyGalonBaruSold, 0, ',', '.') }} Galon
            </div>
            <div class="rep-kpi-note">Isi Ulang: {{ $qtyIsiUlangSold }} | Beli Kemasan: {{ $qtyGalonBaruSold }}</div>
        </div>
        <div class="rep-kpi-card">
            <div class="rep-kpi-label">Total Ongkos Kirim</div>
            <div class="rep-kpi-value" style="font-size:18px;">Rp {{ number_format($totalShippingCost, 0, ',', '.') }}</div>
            <div class="rep-kpi-note">Selesai: {{ $completedOrdersCount }} dari {{ $totalValidOrders }} pesanan sah</div>
        </div>
        <div class="rep-kpi-card">
            <div class="rep-kpi-label">Posisi Stok Galon Saat Ini</div>
            <div class="rep-kpi-value" style="font-size:18px;">{{ number_format((int) ($stockSummary['water_ready'] ?? 0), 0, ',', '.') }} Siap Jual</div>
            <div class="rep-kpi-note">
                Kosong: {{ (int) ($stockSummary['empty_gallons'] ?? 0) }} | Dipinjam: {{ (int) ($stockSummary['loaned'] ?? 0) }}
            </div>
        </div>
    </div>

    {{-- Jalur Pemesanan & Rincian Metode Pembayaran --}}
    <div class="rep-grid-2col">
        <div class="rep-card">
            <h2 class="rep-card-title">Rekap Penjualan Berdasarkan Jalur Pemesanan</h2>
            <div class="rekap-table-wrap">
                <table class="rekap-table">
                    <thead>
                        <tr>
                            <th>Jalur</th>
                            <th class="num">Order</th>
                            <th class="num">Galon</th>
                            <th class="num">Total Nilai</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($salesBySource as $srcKey => $srcData)
                            <tr>
                                <td style="font-weight:500;">{{ $srcData['label'] ?? '-' }}</td>
                                <td class="num">{{ number_format((int) ($srcData['orders'] ?? 0), 0, ',', '.') }}</td>
                                <td class="num">{{ number_format((int) ($srcData['gallons'] ?? 0), 0, ',', '.') }}</td>
                                <td class="num">Rp {{ number_format((int) ($srcData['total'] ?? 0), 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="rep-card">
            <h2 class="rep-card-title">Rincian Pembayaran &amp; Piutang</h2>
            <div class="rekap-table-wrap">
                <table class="rekap-table">
                    <thead>
                        <tr>
                            <th>Metode</th>
                            <th class="num">Lunas</th>
                            <th class="num">Piutang</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td style="font-weight:500;">COD / Tunai / Piutang</td>
                            <td class="num" style="color:#2563eb;font-weight:600;">Rp {{ number_format((int) ($paymentBreakdown['cod_lunas'] ?? 0), 0, ',', '.') }}</td>
                            <td class="num" style="color:#d97706;">Rp {{ number_format((int) ($paymentBreakdown['cod_belum'] ?? 0), 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td style="font-weight:500;">Transfer Bank</td>
                            <td class="num" style="color:#2563eb;font-weight:600;">Rp {{ number_format((int) ($paymentBreakdown['transfer_lunas'] ?? 0), 0, ',', '.') }}</td>
                            <td class="num" style="color:#d97706;">Rp {{ number_format((int) ($paymentBreakdown['transfer_belum'] ?? 0), 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td style="font-weight:500;">QRIS</td>
                            <td class="num" style="color:#2563eb;font-weight:600;">Rp {{ number_format((int) ($paymentBreakdown['qris_lunas'] ?? 0), 0, ',', '.') }}</td>
                            <td class="num" style="color:#d97706;">Rp {{ number_format((int) ($paymentBreakdown['qris_belum'] ?? 0), 0, ',', '.') }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            @if($receivableOrders->isNotEmpty())
                <div style="margin-top:14px;padding-top:12px;border-top:1px solid #eef2f6;">
                    <div style="font-size:12px;font-weight:600;color:#b45309;margin-bottom:8px;">
                        Daftar Piutang ({{ $receivableOrders->count() }} pesanan)
                    </div>
                    <div style="display:flex;flex-direction:column;gap:6px;">
                        @foreach($receivableOrders->take(5) as $rec)
                            <div style="display:flex;align-items:center;justify-content:space-between;font-size:12px;color:#334155;">
                                <span>
                                    <a href="{{ route('admin.orders.show', $rec) }}" style="color:#2563eb;font-weight:600;text-decoration:none;">
                                        {{ $rec->order_number }}
                                    </a>
                                    — {{ $rec->customer_name }}
                                </span>
                                <span style="font-variant-numeric:tabular-nums;font-weight:600;">
                                    Rp {{ number_format($rec->remainingReceivable(), 0, ',', '.') }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- Pengeluaran Operasional & Bukti Nota/Kuitansi --}}
    <div class="rep-card" id="pengeluaran-operasional">
        <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;margin-bottom:14px;">
            <div>
                <h2 class="rep-card-title" style="margin:0;">Pencatatan Pengeluaran Operasional &amp; Bukti Nota/Kuitansi</h2>
                <p style="font-size:12px;color:#64748b;margin:3px 0 0 0;">
                    Total pengeluaran pada periode terpilih: <strong style="color:#0f172a;">Rp {{ number_format($totalExpenses, 0, ',', '.') }}</strong>
                </p>
            </div>
        </div>

        @if($expenses->isEmpty())
            <div style="padding:18px 8px;text-align:center;font-size:13px;color:#64748b;">
                Belum ada pengeluaran tercatat pada periode ini.
            </div>
        @else
            <div class="rekap-table-wrap">
                <table class="rekap-table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Kategori</th>
                            <th>Keterangan</th>
                            <th>Bukti</th>
                            <th class="num">Nominal</th>
                            @if(! $isManagerReadOnly)
                                <th style="text-align:right;">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($expenses as $exp)
                            <tr>
                                <td>{{ optional($exp->expense_date)->format('d/m/Y') ?? '-' }}</td>
                                <td>
                                    <span style="display:inline-block;padding:2px 8px;border-radius:999px;background:#f1f5f9;color:#334155;font-size:11.5px;font-weight:600;">
                                        {{ \App\Models\Expense::CATEGORIES[$exp->category] ?? $exp->category }}
                                    </span>
                                </td>
                                <td style="white-space:normal;max-width:260px;">
                                    {{ $exp->description }}
                                    @if($exp->is_imported)
                                        <span style="display:inline-flex;align-items:center;gap:3px;background:#eff6ff;color:#1d4ed8;font-size:10px;font-weight:600;padding:1px 6px;border-radius:4px;border:1px solid #bfdbfe;margin-left:4px;" title="Diimpor dari file spreadsheet">
                                            Diimpor
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    @if($exp->receipt_path)
                                        <a href="{{ asset(ltrim($exp->receipt_path, '/')) }}" target="_blank" style="color:#2563eb;font-size:12px;font-weight:600;text-decoration:none;">
                                            Lihat Bukti
                                        </a>
                                    @else
                                        <span style="color:#94a3b8;font-size:12px;">-</span>
                                    @endif
                                </td>
                                <td class="num" style="font-weight:600;">Rp {{ number_format((int) $exp->amount, 0, ',', '.') }}</td>
                                @if(! $isManagerReadOnly)
                                    <td style="text-align:right;">
                                        <form method="POST" action="{{ route('admin.finance.expenses.delete', $exp) }}"
                                              onsubmit="return confirm('Hapus catatan pengeluaran ini?');" style="display:inline;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rekap-lihat-btn" style="color:#dc2626;border-color:#fecaca;">
                                                Hapus
                                            </button>
                                        </form>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- Pemasukan Lain Non-Galon --}}
    @if(isset($otherIncomes) && $otherIncomes->isNotEmpty())
        <div class="rep-card" id="pemasukan-lain">
            <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;margin-bottom:14px;">
                <div>
                    <h2 class="rep-card-title" style="margin:0;">Pencatatan Pemasukan Lain (Non-Galon)</h2>
                    <p style="font-size:12px;color:#64748b;margin:3px 0 0 0;">
                        Total pemasukan lain periode ini: <strong style="color:#059669;">Rp {{ number_format($totalOtherIncome, 0, ',', '.') }}</strong>
                    </p>
                </div>
                @if(! $isManagerReadOnly)
                    <a href="{{ route('admin.expenses.index', ['tab' => 'pemasukan']) }}" class="rep-action-btn" style="height:34px;font-size:12px;text-decoration:none;display:inline-flex;align-items:center;">
                        Kelola di Pemasukan &amp; Pengeluaran &rarr;
                    </a>
                @endif
            </div>

            <div class="rekap-table-wrap">
                <table class="rekap-table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Kategori</th>
                            <th>Keterangan</th>
                            <th>Metode</th>
                            <th class="num">Nominal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($otherIncomes as $inc)
                            <tr>
                                <td>{{ optional($inc->income_date)->format('d/m/Y') }}</td>
                                <td>
                                    <span style="display:inline-block;padding:2px 8px;border-radius:6px;background:#ecfdf5;color:#047857;font-size:11.5px;font-weight:600;">
                                        {{ $inc->categoryLabel() }}
                                    </span>
                                </td>
                                <td>{{ $inc->description }}</td>
                                <td>{{ $inc->paymentMethodLabel() }}</td>
                                <td class="num" style="font-weight:700;color:#059669;">
                                    +Rp {{ number_format($inc->amount, 0, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- Tabel Rekap Transaksi Penjualan --}}
    <div class="rep-card" id="rekap-transaksi" style="margin-bottom:0;">
        <h2 class="rep-card-title">Tabel Rekap Transaksi Penjualan ({{ $totalOrdersAll }} Pesanan)</h2>

        @if($transactions->isEmpty())
            <div style="padding:18px 8px;text-align:center;font-size:13px;color:#64748b;">
                Tidak ada transaksi pada periode yang dipilih.
            </div>
        @else
            <div class="rekap-table-wrap">
                <table class="rekap-table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Nomor Order</th>
                            <th>Pelanggan</th>
                            <th>Pesanan</th>
                            <th>Pembayaran</th>
                            <th>Status</th>
                            <th class="num">Total</th>
                            <th style="text-align:right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($transactions as $trx)
                            <tr>
                                <td>{{ optional($trx->created_at)->format('d/m/Y H:i') }}</td>
                                <td style="font-weight:600;">
                                    {{ $trx->order_number }}
                                    <div style="font-size:11px;color:#64748b;font-weight:400;">{{ $trx->orderSourceLabel() }}</div>
                                </td>
                                <td>{{ $trx->customer_name }}</td>
                                <td style="white-space:normal;">{{ $trx->productSummaryText() }}</td>
                                <td>
                                    <span style="font-weight:500;">{{ $trx->paymentMethodLabel() }}</span>
                                    <div style="font-size:11px;color:{{ $trx->payment_status === 'lunas' ? '#2563eb' : '#d97706' }};">
                                        {{ $trx->paymentStatusLabel() }}
                                    </div>
                                </td>
                                <td>{{ $trx->statusLabel() }}</td>
                                <td class="num" style="font-weight:600;{{ $trx->status === 'dibatalkan' ? 'text-decoration:line-through;color:#94a3b8;' : '' }}">
                                    Rp {{ number_format((int) $trx->total, 0, ',', '.') }}
                                </td>
                                <td style="text-align:right;">
                                    <a href="{{ route('admin.orders.show', $trx) }}" class="rekap-lihat-btn">Detail</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($transactions->hasPages())
                <div style="margin-top:14px;padding-top:12px;border-top:1px solid #eef2f6;">
                    {{ $transactions->links() }}
                </div>
            @endif
        @endif
    </div>
@elseif($activeTab === 'target')
    {{-- ===================================================================== --}}
    {{-- TAB 5: ANALISIS BULANAN, TARGET GALON & KEPUTUSAN                     --}}
    {{-- ===================================================================== --}}
    @php
        $ta = $targetAnalysis ?? [];
        $taPeriod = $ta['period_label'] ?? (($monthOptions[$selectedMonth] ?? '') . ' ' . $selectedYear);
        $taActualGal = (int) ($ta['actual_gallons'] ?? 0);
        $taBepGal = (int) ($ta['bep_gallons'] ?? 0);
        $taBepDay = (int) ($ta['bep_per_day'] ?? 0);
        $taTargetGal = (int) ($ta['target_gallons'] ?? 0);
        $taTargetDay = (float) ($ta['target_per_day'] ?? 0);
        $taProfitTarget = (int) ($ta['profit_target'] ?? 3000000);
        $taNetProfit = (int) ($ta['actual_net_profit'] ?? 0);
        $taProgress = (int) ($ta['progress_pct'] ?? 0);
        $taGap = (int) ($ta['gallon_gap'] ?? 0);
        $taSurplus = (int) ($ta['gallon_surplus'] ?? 0);
        $taGrowth = $ta['gallon_growth_pct'] ?? null;
        $taIsAboveBep = $taActualGal >= $taBepGal;
        $taIsTargetMet = $taGap <= 0 && $taActualGal > 0;
    @endphp

    {{-- 4 Kartu KPI Utama (Sederhana & Langsung Paham) --}}
    <div class="rep-kpi-grid-4">
        <div class="rep-kpi-card">
            <div class="rep-kpi-label">Galon Terjual ({{ $taPeriod }})</div>
            <div class="rep-kpi-value" style="color:#0f172a;">
                {{ number_format($taActualGal, 0, ',', '.') }}
                <span style="font-size:13px;font-weight:500;color:#64748b;">galon</span>
            </div>
            <div class="rep-kpi-note">
                @if($taGrowth !== null)
                    <span style="font-weight:700;color:{{ $taGrowth >= 0 ? '#16a34a' : '#dc2626' }};">
                        {{ $taGrowth >= 0 ? '+' : '' }}{{ number_format($taGrowth, 1, ',', '.') }}%
                    </span>
                    vs {{ $ta['prev_period_label'] ?? 'bulan lalu' }} ({{ number_format((int) ($ta['prev_gallons'] ?? 0), 0, ',', '.') }} galon)
                @else
                    {{ number_format((int) ($ta['actual_orders'] ?? 0), 0, ',', '.') }} pesanan tercatat
                @endif
            </div>
        </div>

        <div class="rep-kpi-card">
            <div class="rep-kpi-label">Minimal Balik Modal (BEP)</div>
            <div class="rep-kpi-value" style="color:#0284c7;">
                {{ number_format($taBepGal, 0, ',', '.') }}
                <span style="font-size:13px;font-weight:500;color:#64748b;">galon</span>
            </div>
            <div class="rep-kpi-note">
                ~{{ $taBepDay }} galon/hari &middot;
                <span style="font-weight:700;color:{{ $taIsAboveBep ? '#16a34a' : '#d97706' }};">
                    {{ $taIsAboveBep ? 'Sudah Impas' : 'Belum Impas' }}
                </span>
            </div>
        </div>

        <div class="rep-kpi-card">
            <div class="rep-kpi-label">Target Galon Untuk Laba</div>
            <div class="rep-kpi-value" style="color:#1d6fe8;">
                {{ number_format($taTargetGal, 0, ',', '.') }}
                <span style="font-size:13px;font-weight:500;color:#64748b;">galon</span>
            </div>
            <div class="rep-kpi-note">
                ~{{ number_format($taTargetDay, 1, ',', '.') }} galon/hari (Target Rp {{ number_format($taProfitTarget, 0, ',', '.') }})
            </div>
        </div>

        <div class="rep-kpi-card">
            <div class="rep-kpi-label">Laba Bersih Aktual</div>
            <div class="rep-kpi-value" style="color:{{ $taNetProfit >= 0 ? '#16a34a' : '#dc2626' }};">
                Rp {{ number_format($taNetProfit, 0, ',', '.') }}
            </div>
            <div class="rep-kpi-note">
                Omzet Rp {{ number_format((int) ($ta['actual_omzet'] ?? 0), 0, ',', '.') }} &minus; Biaya Rp {{ number_format((int) ($ta['total_expenses'] ?? 0), 0, ',', '.') }}
            </div>
        </div>
    </div>

    {{-- Progress Target & Pengaturan Target Laba --}}
    <div class="rep-card" style="margin-bottom:18px;">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:12px;">
            <div>
                <h2 class="rep-card-title" style="margin:0;">Pencapaian Target Penjualan — {{ $taPeriod }}</h2>
                <div style="font-size:12.5px;color:#64748b;margin-top:3px;">
                    @if($taIsTargetMet)
                        <strong style="color:#16a34a;">Target tercapai (+{{ number_format($taSurplus, 0, ',', '.') }} galon di atas target).</strong>
                    @else
                        Kurang <strong style="color:#d97706;">{{ number_format($taGap, 0, ',', '.') }} galon</strong> lagi untuk mencapai target laba Rp {{ number_format($taProfitTarget, 0, ',', '.') }}.
                        @if(! empty($ta['is_current_month']) && ($ta['needed_per_remaining_day'] ?? 0) > 0)
                            Butuh rata-rata <strong>{{ $ta['needed_per_remaining_day'] }} galon/hari</strong> di sisa {{ $ta['remaining_days'] }} hari.
                        @endif
                    @endif
                </div>
            </div>

            @if(! $isManagerReadOnly)
                <form action="{{ route('admin.reports.save-target') }}" method="POST" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin:0;">
                    @csrf
                    <input type="hidden" name="year" value="{{ $ta['year'] ?? $selectedYear }}">
                    <input type="hidden" name="month" value="{{ $ta['month'] ?? $selectedMonth }}">
                    <label for="monthlyProfitTargetInput" style="font-size:12px;font-weight:600;color:#475569;white-space:nowrap;">Target Laba / Bulan:</label>
                    <div style="display:flex;align-items:center;border:1px solid #cbd5e1;border-radius:8px;background:#ffffff;overflow:hidden;">
                        <span style="padding:0 8px;font-size:12px;font-weight:600;color:#64748b;background:#f8fafc;border-right:1px solid #e2e8f0;line-height:34px;">Rp</span>
                        <input type="text"
                               id="monthlyProfitTargetInput"
                               name="monthly_profit_target"
                               value="{{ number_format($taProfitTarget, 0, ',', '.') }}"
                               oninput="formatRupiahInput(this)"
                               style="width:120px;height:34px;border:none;padding:0 10px;font-size:13px;font-weight:700;color:#0f172a;outline:none;">
                    </div>
                    <button type="submit" style="height:36px;padding:0 14px;background:#1d6fe8;color:#ffffff;border:none;border-radius:8px;font-size:12.5px;font-weight:600;cursor:pointer;">
                        Simpan Target
                    </button>
                </form>
            @endif
        </div>

        <div style="display:flex;align-items:center;gap:12px;">
            <div style="flex:1;height:12px;background:#e2e8f0;border-radius:999px;overflow:hidden;">
                <div style="width:{{ $taProgress }}%;height:100%;background:{{ $taIsTargetMet ? '#16a34a' : '#1d6fe8' }};border-radius:999px;transition:width 0.3s ease;"></div>
            </div>
            <div style="font-size:14px;font-weight:800;color:{{ $taIsTargetMet ? '#16a34a' : '#1d6fe8' }};min-width:48px;text-align:right;">
                {{ $taProgress }}%
            </div>
        </div>
        <div style="display:flex;justify-content:space-between;font-size:11.5px;color:#64748b;margin-top:6px;">
            <span>0 galon</span>
            <span>BEP: {{ number_format($taBepGal, 0, ',', '.') }} galon</span>
            <span>Target: {{ number_format($taTargetGal, 0, ',', '.') }} galon</span>
        </div>
    </div>

    {{-- 2 Kolom: Rincian Hitungan Per Galon + Rekomendasi Keputusan --}}
    <div class="rep-grid-2col">
        {{-- Kiri: Dasar Hitungan (Sederhana & Transparan) --}}
        <div class="rep-card">
            <h2 class="rep-card-title" style="margin-bottom:12px;">Dasar Hitungan Margin per Galon</h2>
            <table style="width:100%;border-collapse:collapse;font-size:13px;">
                <tbody>
                    <tr style="border-bottom:1px solid #f1f5f9;">
                        <td style="padding:10px 0;color:#475569;">Harga jual rata-rata / galon</td>
                        <td style="padding:10px 0;text-align:right;font-weight:700;color:#0f172a;">Rp {{ number_format((int) ($ta['avg_price_per_gallon'] ?? 0), 0, ',', '.') }}</td>
                    </tr>
                    <tr style="border-bottom:1px solid #f1f5f9;">
                        <td style="padding:10px 0;color:#475569;">Biaya air tangki / galon</td>
                        <td style="padding:10px 0;text-align:right;font-weight:600;color:#dc2626;">&minus; Rp {{ number_format((int) ($ta['water_cost_per_gallon'] ?? 0), 0, ',', '.') }}</td>
                    </tr>
                    <tr style="border-bottom:1px solid #f1f5f9;">
                        <td style="padding:10px 0;color:#475569;">Upah pengantar / galon</td>
                        <td style="padding:10px 0;text-align:right;font-weight:600;color:#dc2626;">&minus; Rp {{ number_format((int) ($ta['courier_wage_per_gallon'] ?? 1000), 0, ',', '.') }}</td>
                    </tr>
                    <tr style="border-bottom:1px solid #e2e8f0;background:#f8fafc;">
                        <td style="padding:11px 8px;font-weight:700;color:#0f172a;">Untung bersih / galon (Margin)</td>
                        <td style="padding:11px 8px;text-align:right;font-weight:800;color:#16a34a;font-size:14px;">Rp {{ number_format((int) ($ta['margin_per_gallon'] ?? 0), 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td style="padding:10px 0;color:#475569;">Biaya operasional tetap ({{ $taPeriod }})</td>
                        <td style="padding:10px 0;text-align:right;font-weight:700;color:#0f172a;">Rp {{ number_format((int) ($ta['fixed_op_expenses'] ?? 0), 0, ',', '.') }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        {{-- Kanan: Rekomendasi Keputusan Otomatis --}}
        <div class="rep-card">
            <h2 class="rep-card-title" style="margin-bottom:12px;">Rekomendasi Keputusan ({{ $taPeriod }})</h2>
            <div style="display:flex;flex-direction:column;gap:10px;">
                @foreach(($ta['recommendations'] ?? []) as $rec)
                    @php
                        $toneStyle = match ($rec['tone'] ?? 'neutral') {
                            'success' => ['bg' => '#f0fdf4', 'border' => '#bbf7d0', 'title' => '#166534'],
                            'warning' => ['bg' => '#fffbeb', 'border' => '#fde68a', 'title' => '#92400e'],
                            'danger' => ['bg' => '#fef2f2', 'border' => '#fecaca', 'title' => '#991b1b'],
                            'info' => ['bg' => '#eff6ff', 'border' => '#bfdbfe', 'title' => '#1e40af'],
                            default => ['bg' => '#f8fafc', 'border' => '#e2e8f0', 'title' => '#0f172a'],
                        };
                    @endphp
                    <div style="background:{{ $toneStyle['bg'] }};border:1px solid {{ $toneStyle['border'] }};border-radius:10px;padding:11px 14px;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
                        <div style="flex:1;min-width:200px;">
                            <div style="font-size:13px;font-weight:700;color:{{ $toneStyle['title'] }};margin-bottom:2px;">
                                {{ $rec['title'] }}
                            </div>
                            <div style="font-size:12px;color:#334155;line-height:1.45;">
                                {{ $rec['text'] }}
                            </div>
                        </div>
                        @if(! empty($rec['action_url']))
                            <a href="{{ $rec['action_url'] }}"
                               style="font-size:12px;font-weight:600;color:{{ $toneStyle['title'] }};background:#ffffff;border:1px solid {{ $toneStyle['border'] }};padding:5px 10px;border-radius:7px;text-decoration:none;white-space:nowrap;">
                                {{ $rec['action_label'] ?? 'Lihat' }} &rarr;
                            </a>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endif

<script>
    function formatRupiahInput(el) {
        if (!el) return;
        let raw = el.value.replace(/[^\d]/g, '');
        if (!raw) {
            el.value = '';
            return;
        }
        el.value = new Intl.NumberFormat('id-ID').format(raw);
    }

    const repTooltip = document.getElementById('repChartTooltip');

    function showRepTooltip(e, html) {
        if (!repTooltip) return;
        repTooltip.innerHTML = html;
        repTooltip.style.display = 'block';
        moveRepTooltip(e);
    }

    function moveRepTooltip(e) {
        if (!repTooltip) return;
        let left = e.clientX + 14;
        let top = e.clientY + 14;
        if (left + 220 > window.innerWidth) {
            left = e.clientX - 210;
        }
        if (top + 100 > window.innerHeight) {
            top = e.clientY - 90;
        }
        repTooltip.style.left = left + 'px';
        repTooltip.style.top = top + 'px';
    }

    function hideRepTooltip() {
        if (repTooltip) {
            repTooltip.style.display = 'none';
        }
    }

    function toggleExpenseForm() {
        const box = document.getElementById('expenseFormBox');
        if (!box) return;
        box.style.display = box.style.display === 'none' || box.style.display === '' ? 'block' : 'none';
    }

    @if(request('section') === 'pengeluaran')
    window.addEventListener('load', function () {
        const el = document.getElementById('pengeluaran-operasional');
        if (el) el.scrollIntoView({ behavior: 'smooth' });
    });
    @endif

    function openIncomeModal() {
        const modal = document.getElementById('incomeInputModal');
        if (modal) modal.style.display = 'flex';
    }

    function closeIncomeModal() {
        const modal = document.getElementById('incomeInputModal');
        if (modal) modal.style.display = 'none';
    }

    function openExpenseModal() {
        const modal = document.getElementById('expenseInputModal');
        if (modal) modal.style.display = 'flex';
    }

    function closeExpenseModal() {
        const modal = document.getElementById('expenseInputModal');
        if (modal) modal.style.display = 'none';
    }

    function openExportReportModal() {
        const modal = document.getElementById('exportReportModal');
        if (modal) modal.style.display = 'flex';
    }

    function closeExportReportModal() {
        const modal = document.getElementById('exportReportModal');
        if (modal) modal.style.display = 'none';
    }

    function clearReportDatesAndSubmit(form) {
        if (!form) return;
        form.querySelectorAll('.rep-top-date-inp').forEach(function(el) { el.value = ''; });
        form.submit();
    }

    function syncReportExportScope(scope) {
        const monthWrap = document.getElementById('exportMonthWrap');
        const yearWrap = document.getElementById('exportYearWrap');
        if (scope === 'month') {
            if (monthWrap) monthWrap.style.display = 'block';
            if (yearWrap) yearWrap.style.display = 'block';
        } else if (scope === 'year') {
            if (monthWrap) monthWrap.style.display = 'none';
            if (yearWrap) yearWrap.style.display = 'block';
        } else {
            // all
            if (monthWrap) monthWrap.style.display = 'none';
            if (yearWrap) yearWrap.style.display = 'none';
        }
    }
    function toggleRepCustomCat(selectEl, wrapId, inputId) {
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
</script>

{{-- MODAL EKSPOR DATA (SEMUA DATA, BULAN TERTENTU, ATAU TAHUN) --}}
<div id="exportReportModal" class="modal-backdrop" style="display:none;" onclick="if(event.target === this) closeExportReportModal()">
    <div class="modal-card" style="max-width:480px;padding:22px;background:#ffffff;border-radius:14px;box-shadow:0 10px 30px rgba(0,0,0,0.15);width:100%;box-sizing:border-box;">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;">
            <h3 style="font-size:16px;font-weight:700;color:#0f172a;margin:0;">Ekspor Laporan &amp; Data Transaksi</h3>
            <button type="button" onclick="closeExportReportModal()" style="border:none;background:none;font-size:22px;color:#94a3b8;cursor:pointer;line-height:1;">&times;</button>
        </div>

        <form method="GET" action="{{ route('admin.reports.export') }}" data-no-loading="true">
            <div class="rep-field-group" style="margin-bottom:12px;">
                <label class="rep-field-label">Pilihan Periode Ekspor</label>
                <select name="scope" class="rep-input" onchange="syncReportExportScope(this.value)">
                    <option value="all">Semua Data (Keseluruhan Riwayat Transaksi)</option>
                    <option value="month" {{ $selectedMonth ? 'selected' : '' }}>Per Bulan...</option>
                    <option value="year" {{ ! $selectedMonth ? 'selected' : '' }}>Per Tahun (Tahun {{ $selectedYear }})</option>
                </select>
            </div>

            <div id="exportMonthWrap" class="rep-field-group" style="margin-bottom:12px;display:{{ $selectedMonth ? 'block' : 'none' }};">
                <label class="rep-field-label">Pilih Bulan</label>
                <select name="month" class="rep-input">
                    @foreach($monthOptions as $mKey => $mName)
                        <option value="{{ $mKey }}" {{ (int) ($selectedMonth ?? now()->month) === (int) $mKey ? 'selected' : '' }}>
                            {{ $mName }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div id="exportYearWrap" class="rep-field-group" style="margin-bottom:12px;display:block;">
                <label class="rep-field-label">Pilih Tahun</label>
                <select name="year" class="rep-input">
                    <option value="all">Semua Tahun (Keseluruhan)</option>
                    @foreach($availableYears as $yr)
                        <option value="{{ $yr }}" {{ (int) $selectedYear === (int) $yr ? 'selected' : '' }}>
                            Tahun {{ $yr }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="rep-field-group" style="margin-bottom:12px;">
                <label class="rep-field-label">Jenis Data</label>
                <select name="export_type" class="rep-input">
                    <option value="cashflow">Pemasukan dan Pengeluaran (Arus Kas &amp; Pivot)</option>
                    <option value="sales">Transaksi Penjualan Saja</option>
                    <option value="expenses">Pengeluaran Operasional Saja</option>
                </select>
            </div>

            <div class="rep-field-group" style="margin-bottom:18px;">
                <label class="rep-field-label">Format File</label>
                <select name="format" class="rep-input">
                    <option value="xlsx">Excel (.xlsx — Data &amp; Laporan Pivot Otomatis)</option>
                    <option value="csv">Spreadsheet (.csv — Kompatibel Excel)</option>
                </select>
            </div>

            <div style="display:flex;justify-content:flex-end;gap:10px;">
                <button type="button" class="rep-action-btn" onclick="closeExportReportModal()">Batal</button>
                <button type="submit" class="rep-action-btn primary" style="background:#2563eb;color:#fff;border-color:#2563eb;font-weight:700;">
                    Unduh File
                </button>
            </div>
        </form>
    </div>
</div>
<script>
    function toggleRekapMobDetail(monthNum, btn) {
        const detailRow = document.getElementById('rekapMobDetail-' + monthNum);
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
