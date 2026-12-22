@extends('admin.layout')

@section('title', 'Staff & Pengantar')

@section('content')
@php
    $isManagerReadOnly = auth()->user() && method_exists(auth()->user(), 'isManager') && auth()->user()->isManager();
    $activeTab = $activeTab ?? 'tim';
    $tabParams = ['q' => request('q'), 'status' => request('status'), 'role' => request('role')];
@endphp

<style>
    /* Styling Halaman Staff / Pengantar Bersih & Minimalis Selaras TOYA+ */
    .courier-header {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 16px;
    }
    .courier-heading {
        font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
        font-size: 22px;
        font-weight: 700;
        color: #0f172a;
        letter-spacing: -0.4px;
        line-height: 1.25;
        margin: 0;
    }
    .courier-subtitle {
        font-size: 13px;
        color: #64748b;
        margin-top: 4px;
    }
    .courier-header-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }
    .btn-action-primary {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        height: 38px;
        padding: 0 16px;
        background: #1d6fe8;
        color: #ffffff;
        border: 1px solid #1d6fe8;
        border-radius: 8px;
        font-family: inherit;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        box-shadow: 0 1px 2px rgba(29, 111, 232, 0.2);
        transition: background 0.15s ease;
        white-space: nowrap;
    }
    .btn-action-primary:hover {
        background: #1558c0;
        color: #ffffff;
    }
    .btn-action-outline {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        height: 38px;
        padding: 0 14px;
        background: #ffffff;
        color: #334155;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-family: inherit;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        transition: all 0.15s ease;
        white-space: nowrap;
    }
    .btn-action-outline:hover {
        background: #f8fafc;
        border-color: #94a3b8;
        color: #0f172a;
    }

    /* 4 KPI Cards */
    .courier-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 14px;
        margin-bottom: 16px;
    }
    .courier-kpi-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 16px 20px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.02);
    }
    .courier-kpi-label {
        font-size: 12px;
        font-weight: 500;
        color: #64748b;
        margin-bottom: 6px;
    }
    .courier-kpi-val {
        font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
        font-size: 22px;
        font-weight: 700;
        color: #0f172a;
        letter-spacing: -0.35px;
        line-height: 1.2;
    }

    /* Tabs + Inline Period Toolbar */
    .courier-toolbar-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 12px;
    }
    .courier-tabs-row {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
    }
    .courier-period-inline {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
    }
    .courier-period-inline select {
        height: 36px;
        padding: 0 26px 0 10px;
        border: 1px solid #e2e8f0;
        border-radius: 9px;
        background: #ffffff;
        font-family: inherit;
        font-size: 12.5px;
        font-weight: 500;
        color: #1e293b;
        cursor: pointer;
    }
    .courier-period-inline select:focus,
    .courier-date-input:focus {
        outline: none;
        border-color: #1d6fe8;
    }
    /* Panel Cari Tanggal & Rekap Mingguan */
    .courier-insight-panel {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 12px 16px;
        margin-bottom: 14px;
        display: flex;
        flex-direction: column;
        gap: 12px;
    }
    .courier-date-search-form {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
    }
    .courier-date-fields {
        display: flex;
        align-items: flex-end;
        gap: 8px;
        flex-wrap: wrap;
        flex: 1 1 auto;
    }
    .courier-date-field {
        display: flex;
        flex-direction: column;
        gap: 3px;
    }
    .courier-date-field label {
        font-size: 11px;
        font-weight: 600;
        color: #64748b;
    }
    .courier-date-input {
        height: 36px;
        padding: 0 10px;
        border: 1px solid #cbd5e1;
        border-radius: 9px;
        background: #f8fafc;
        font-family: inherit;
        font-size: 12.5px;
        font-weight: 500;
        color: #0f172a;
    }
    .courier-date-actions {
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .courier-date-btn {
        height: 36px;
        padding: 0 14px;
        border-radius: 9px;
        border: 1px solid #1d6fe8;
        background: #1d6fe8;
        color: #ffffff;
        font-family: inherit;
        font-size: 12.5px;
        font-weight: 600;
        cursor: pointer;
        white-space: nowrap;
    }
    .courier-date-btn:hover {
        background: #1d4ed8;
    }
    .courier-date-reset {
        display: inline-flex;
        align-items: center;
        height: 36px;
        padding: 0 12px;
        border-radius: 9px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #475569;
        font-size: 12.5px;
        font-weight: 600;
        text-decoration: none;
        white-space: nowrap;
    }
    .courier-date-reset:hover {
        background: #f8fafc;
        color: #0f172a;
    }
    .courier-date-active-banner {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
        padding: 10px 14px;
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        border-radius: 10px;
        font-size: 12.5px;
        color: #1e3a8a;
    }
    .courier-weekly-section {
        border-top: 1px solid #eef2f6;
        padding-top: 10px;
    }
    .courier-weekly-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        flex-wrap: wrap;
        margin-bottom: 8px;
    }
    .courier-weekly-title {
        font-size: 12px;
        font-weight: 700;
        color: #334155;
    }
    .courier-weekly-hint {
        font-size: 11px;
        color: #64748b;
    }
    .courier-weekly-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(125px, 1fr));
        gap: 8px;
    }
    .courier-week-card {
        display: flex;
        flex-direction: column;
        gap: 2px;
        padding: 8px 11px;
        border-radius: 10px;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        text-decoration: none;
        transition: all 0.15s ease;
    }
    .courier-week-card:hover {
        border-color: #93c5fd;
        background: #eff6ff;
    }
    .courier-week-card.active {
        border-color: #1d6fe8;
        background: #eff6ff;
        box-shadow: 0 0 0 1px rgba(29, 111, 232, 0.15);
    }
    .courier-week-card-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
        font-size: 11px;
        font-weight: 600;
        color: #64748b;
    }
    .courier-week-card.active .courier-week-card-top {
        color: #1d6fe8;
    }
    .courier-week-card-val {
        font-size: 14px;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.25;
    }
    .courier-week-card.active .courier-week-card-val {
        color: #1d4ed8;
    }
    .courier-week-card-sub {
        font-size: 10.5px;
        color: #64748b;
    }
    .courier-inline-weeks {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(92px, 1fr));
        gap: 4px;
        margin-top: 6px;
    }
    .courier-inline-week-tag {
        display: inline-flex;
        align-items: center;
        justify-content: space-between;
        padding: 2px 7px;
        border-radius: 6px;
        font-size: 10.5px;
        background: #f8fafc;
        color: #64748b;
        border: 1px solid #e2e8f0;
        white-space: nowrap;
    }
    .courier-inline-week-tag.active {
        background: #eff6ff;
        border-color: #93c5fd;
        color: #1d4ed8;
        font-weight: 700;
    }
    .courier-inline-week-tag.has-qty {
        background: #f0fdf4;
        border-color: #bbf7d0;
        color: #15803d;
        font-weight: 600;
    }
    .courier-tab-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 16px;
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
    .courier-tab-pill:hover {
        background: #f8fafc;
        color: #0f172a;
        border-color: #cbd5e1;
    }
    .courier-tab-pill.active {
        background: #eff6ff;
        border-color: #60a5fa;
        color: #1d6fe8;
        font-weight: 600;
    }
    .courier-tab-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 1px 7px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        background: #e2e8f0;
        color: #334155;
    }
    .courier-tab-pill.active .courier-tab-badge {
        background: #1d6fe8;
        color: #ffffff;
    }

    /* Card & Table */
    .courier-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.02);
        overflow: hidden;
        margin-bottom: 20px;
    }
    .courier-filter-bar {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 14px 18px;
        border-bottom: 1px solid #f1f5f9;
        flex-wrap: wrap;
        background: #fafbfc;
    }
    .courier-input {
        height: 38px;
        padding: 0 12px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        background: #ffffff;
        font-family: inherit;
        font-size: 13px;
        color: #0f172a;
        outline: none;
    }
    .courier-input:focus {
        border-color: #1d6fe8;
        box-shadow: 0 0 0 3px rgba(29, 111, 232, 0.1);
    }
    table.courier-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
    }
    table.courier-table thead th {
        text-align: left;
        padding: 12px 16px;
        background: #ffffff;
        border-bottom: 1px solid #eef2f6;
        font-size: 12px;
        font-weight: 600;
        color: #64748b;
        white-space: nowrap;
    }
    table.courier-table tbody td {
        padding: 14px 16px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
        color: #334155;
    }
    table.courier-table tbody tr:last-child td {
        border-bottom: none;
    }
    table.courier-table tbody tr:hover td {
        background: #f8fafc;
    }

    /* Badges & Action Buttons */
    .status-badge-active {
        display: inline-flex;
        align-items: center;
        padding: 2px 8px;
        border-radius: 999px;
        background: #dcfce7;
        color: #15803d;
        font-size: 11.5px;
        font-weight: 600;
    }
    .status-badge-inactive {
        display: inline-flex;
        align-items: center;
        padding: 2px 8px;
        border-radius: 999px;
        background: #f1f5f9;
        color: #64748b;
        font-size: 11.5px;
        font-weight: 600;
    }
    .role-badge {
        display: inline-flex;
        align-items: center;
        padding: 2px 8px;
        border-radius: 6px;
        background: #eff6ff;
        color: #1d4ed8;
        font-size: 11.5px;
        font-weight: 600;
    }
    .btn-table-action {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 5px 11px;
        border-radius: 6px;
        font-family: inherit;
        font-size: 12px;
        font-weight: 600;
        text-decoration: none;
        cursor: pointer;
        transition: all 0.14s ease;
        white-space: nowrap;
        border: 1px solid transparent;
    }
    .btn-table-edit {
        background: #ffffff;
        color: #334155;
        border-color: #cbd5e1;
    }
    .btn-table-edit:hover {
        background: #f8fafc;
        border-color: #94a3b8;
    }
    .btn-table-delete {
        background: #ffffff;
        color: #dc2626;
        border-color: #fca5a5;
    }
    .btn-table-delete:hover {
        background: #fef2f2;
        border-color: #f87171;
    }
    .btn-table-success {
        background: #dcfce7;
        color: #15803d;
        border-color: #86efac;
    }
    .btn-table-success:hover {
        background: #bbf7d0;
    }
    .btn-table-blue {
        background: #eff6ff;
        color: #1d4ed8;
        border-color: #bfdbfe;
    }
    .btn-table-blue:hover {
        background: #dbeafe;
    }

    /* Modal Form Styling */
    .courier-modal-backdrop {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.45);
        backdrop-filter: blur(2px);
        z-index: 120;
        align-items: center;
        justify-content: center;
        padding: 16px;
    }
    .courier-modal-backdrop.open {
        display: flex;
    }
    .courier-modal-box {
        background: #ffffff;
        border-radius: 14px;
        width: 100%;
        max-width: 520px;
        box-shadow: 0 20px 25px -5px rgba(15, 23, 42, 0.1), 0 8px 10px -6px rgba(15, 23, 42, 0.05);
        overflow: hidden;
    }
    .courier-modal-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 16px 20px;
        border-bottom: 1px solid #eef2f6;
    }
    .courier-modal-title {
        font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
        font-size: 16px;
        font-weight: 700;
        color: #0f172a;
        margin: 0;
    }
    .courier-modal-close {
        border: none;
        background: transparent;
        font-size: 20px;
        color: #94a3b8;
        cursor: pointer;
        padding: 4px;
        line-height: 1;
    }
    .courier-modal-close:hover {
        color: #0f172a;
    }
    .courier-modal-body {
        padding: 20px;
        max-height: calc(85vh - 120px);
        overflow-y: auto;
    }
    .courier-form-group {
        margin-bottom: 14px;
    }
    .courier-form-label {
        display: block;
        font-size: 12.5px;
        font-weight: 600;
        color: #334155;
        margin-bottom: 6px;
    }

    .courier-period-sticky {
        position: sticky;
        top: 0;
        z-index: 35;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 14px;
        padding: 10px 14px;
        background: rgba(255, 255, 255, 0.96);
        backdrop-filter: blur(6px);
        -webkit-backdrop-filter: blur(6px);
        border: 1px solid #e2e8f0;
        border-radius: 12px;
    }
    .courier-mob-toggle-btn,
    .courier-mobile-detail-row {
        display: none;
    }
    @media (max-width: 900px) {
        .courier-kpi-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }
    @media (max-width: 768px) {
        .courier-kpi-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
            gap: 8px;
        }
        .courier-kpi-card {
            padding: 10px 12px;
        }
        .courier-kpi-val {
            font-size: 16px;
        }
        .courier-header-actions {
            width: 100%;
            gap: 6px;
        }
        .courier-header-actions > * {
            font-size: 11.5px;
            padding: 6px 10px;
            height: 34px;
        }
        .courier-toolbar-row {
            gap: 8px;
        }
        .courier-period-inline {
            width: 100%;
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 6px;
        }
        .courier-period-inline select {
            width: 100%;
            min-width: 0;
            font-size: 12px;
            padding: 0 20px 0 8px;
        }
        .courier-insight-panel {
            padding: 10px 12px;
        }
        .courier-date-fields {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            width: 100%;
            gap: 8px;
        }
        .courier-date-input {
            width: 100%;
            min-width: 0;
            font-size: 12px;
        }
        .courier-date-actions {
            width: 100%;
        }
        .courier-date-btn {
            flex: 1;
        }
        .courier-weekly-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        table.courier-table-tim .courier-inline-weeks {
            display: none;
        }
        .courier-filter-bar {
            display: grid !important;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
            padding: 10px 12px;
        }
        .courier-filter-bar input[name="q"] {
            grid-column: 1 / -1;
            min-width: 0 !important;
            width: 100%;
        }
        .courier-filter-bar select {
            min-width: 0 !important;
            width: 100%;
            font-size: 12px;
        }
        .courier-tabs-row {
            gap: 6px;
        }
        .courier-tab-pill {
            padding: 6px 10px;
            font-size: 11.5px;
        }

        /* Tabel 1-Baris Ringkas + Expand Detail (v) di Mobile (≤768px); di laptop (>768px) tetap penuh */
        .courier-card .table-responsive {
            overflow-x: visible !important;
        }
        table.courier-table {
            width: 100% !important;
            table-layout: fixed;
        }
        table.courier-table thead th {
            padding: 8px 4px !important;
            font-size: 10.5px;
            width: auto !important;
            min-width: 0 !important;
            white-space: normal !important;
        }
        table.courier-table tbody tr.courier-data-row > td {
            padding: 9px 4px !important;
            font-size: 11.5px !important;
            width: auto !important;
            min-width: 0 !important;
            white-space: normal !important;
            word-break: break-word;
            vertical-align: middle;
        }

        /* Tab 1: Tim Staff (6 col -> tampil No, Pengantar, Galon Diantar, v) */
        table.courier-table-tim thead th:nth-child(3),
        table.courier-table-tim thead th:nth-child(4),
        table.courier-table-tim tbody tr.courier-data-row > td:nth-child(3),
        table.courier-table-tim tbody tr.courier-data-row > td:nth-child(4) {
            display: none !important;
        }
        table.courier-table-tim thead th:nth-child(6) { font-size: 0 !important; text-align: center !important; }
        table.courier-table-tim thead th:nth-child(1),
        table.courier-table-tim tbody tr.courier-data-row > td:nth-child(1) { width: 8% !important; text-align: center !important; }
        table.courier-table-tim thead th:nth-child(2),
        table.courier-table-tim tbody tr.courier-data-row > td:nth-child(2) { width: 34% !important; }
        table.courier-table-tim thead th:nth-child(5),
        table.courier-table-tim tbody tr.courier-data-row > td:nth-child(5) { width: 46% !important; }
        table.courier-table-tim thead th:nth-child(6),
        table.courier-table-tim tbody tr.courier-data-row > td:nth-child(6) { width: 12% !important; text-align: center !important; }

        /* Tab 2: Antrean Tugas (7 col -> tampil Pelanggan, Pesanan, Tagihan, Status, v) */
        table.courier-table-tugas thead th:nth-child(1),
        table.courier-table-tugas thead th:nth-child(6),
        table.courier-table-tugas tbody tr.courier-data-row > td:nth-child(1),
        table.courier-table-tugas tbody tr.courier-data-row > td:nth-child(6) {
            display: none !important;
        }
        table.courier-table-tugas thead th:nth-child(7) { font-size: 0 !important; text-align: center !important; }
        table.courier-table-tugas thead th:nth-child(2),
        table.courier-table-tugas tbody tr.courier-data-row > td:nth-child(2) { width: 32% !important; }
        table.courier-table-tugas thead th:nth-child(3),
        table.courier-table-tugas tbody tr.courier-data-row > td:nth-child(3) { width: 18% !important; }
        table.courier-table-tugas thead th:nth-child(4),
        table.courier-table-tugas tbody tr.courier-data-row > td:nth-child(4) { width: 22% !important; }
        table.courier-table-tugas thead th:nth-child(5),
        table.courier-table-tugas tbody tr.courier-data-row > td:nth-child(5) { width: 17% !important; }
        table.courier-table-tugas thead th:nth-child(7),
        table.courier-table-tugas tbody tr.courier-data-row > td:nth-child(7) { width: 11% !important; text-align: center !important; }

        /* Tab 4: Rekap COD (9 col -> tampil Nama, Galon, COD, Upah, v) */
        table.courier-table-rekap thead th:nth-child(2),
        table.courier-table-rekap thead th:nth-child(3),
        table.courier-table-rekap thead th:nth-child(4),
        table.courier-table-rekap thead th:nth-child(6),
        table.courier-table-rekap tbody tr.courier-data-row > td:nth-child(2),
        table.courier-table-rekap tbody tr.courier-data-row > td:nth-child(3),
        table.courier-table-rekap tbody tr.courier-data-row > td:nth-child(4),
        table.courier-table-rekap tbody tr.courier-data-row > td:nth-child(6) {
            display: none !important;
        }
        table.courier-table-rekap thead th:nth-child(9) { font-size: 0 !important; text-align: center !important; }
        table.courier-table-rekap thead th:nth-child(1),
        table.courier-table-rekap tbody tr.courier-data-row > td:nth-child(1) { width: 23% !important; }
        table.courier-table-rekap thead th:nth-child(5),
        table.courier-table-rekap tbody tr.courier-data-row > td:nth-child(5) { width: 20% !important; }
        table.courier-table-rekap thead th:nth-child(7),
        table.courier-table-rekap tbody tr.courier-data-row > td:nth-child(7) { width: 24% !important; font-size: 11.5px !important; }
        table.courier-table-rekap thead th:nth-child(8),
        table.courier-table-rekap tbody tr.courier-data-row > td:nth-child(8) { width: 22% !important; }
        table.courier-table-rekap thead th:nth-child(9),
        table.courier-table-rekap tbody tr.courier-data-row > td:nth-child(9) { width: 11% !important; text-align: center !important; }

        .courier-actions-desktop {
            display: none !important;
        }
        .courier-mob-toggle-btn {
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
        .courier-mob-toggle-btn svg {
            transition: transform 0.2s ease;
        }
        .courier-mob-toggle-btn.is-open {
            background: #eff6ff;
            border-color: #93c5fd;
            color: #1d6fe8;
        }
        .courier-mob-toggle-btn.is-open svg {
            transform: rotate(180deg);
        }
        .courier-mobile-detail-row.is-open {
            display: table-row !important;
        }
        .courier-mobile-detail-cell {
            background: #f8fafc;
            padding: 10px 12px !important;
            border-bottom: 1px solid #e2e8f0;
        }
        .courier-mob-detail-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px 12px;
            margin-bottom: 10px;
            font-size: 11.5px;
        }
        .courier-mob-detail-lbl {
            font-size: 10px;
            font-weight: 600;
            color: #64748b;
            margin-bottom: 2px;
        }
        .courier-mob-detail-val {
            font-weight: 600;
            color: #0f172a;
            word-break: break-word;
        }
        .courier-mob-detail-actions {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
            padding-top: 8px;
            border-top: 1px dashed #cbd5e1;
        }
    }
</style>

{{-- Header Halaman --}}
<div class="courier-header">
    <div>
        <h1 class="courier-heading">Pengantar</h1>
        <p class="courier-subtitle">Kelola tim pengantar, antrean antar, upah, dan rekap COD.</p>
    </div>

    <div class="courier-header-actions">
        @if(auth()->user()?->isAdmin())
            <a href="{{ route('admin.settings.index', ['tab' => 'akun']) }}" class="btn-action-outline" title="Lihat dan kelola akun login di Pengaturan > Akun Pengguna">
                <span>Kelola Akun</span>
            </a>
        @endif
        <a href="{{ route('admin.couriers.mobile') }}" class="btn-action-outline" target="_blank" title="Buka Mode Pengantaran HP untuk Kurir" style="color:#0284c7;border-color:#bae6fd;background:#f0f9ff;">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="5" y="2" width="14" height="20" rx="2" ry="2"></rect>
                <line x1="12" y1="18" x2="12.01" y2="18"></line>
            </svg>
            <span>Mode HP Kurir</span>
        </a>

        @if(! $isManagerReadOnly)
            <button type="button" class="btn-action-primary" onclick="openCreateCourierModal()">
                + Tambah Pengantar
            </button>
        @endif
    </div>
</div>

@php
    $selectedWeek = $selectedWeek ?? 0;
    $hasCustomDateRange = $hasCustomDateRange ?? false;
    $dateFrom = $dateFrom ?? '';
    $dateTo = $dateTo ?? '';
    $dateRangeLabel = $dateRangeLabel ?? '';
    $overallWeeklyBreakdown = $overallWeeklyBreakdown ?? [];
    $weekDateRanges = $weekDateRanges ?? [
        1 => ['label' => 'Minggu 1 (Tgl 1–7)', 'short' => 'M1', 'range' => 'Tgl 1–7', 'compact' => '1–7'],
        2 => ['label' => 'Minggu 2 (Tgl 8–14)', 'short' => 'M2', 'range' => 'Tgl 8–14', 'compact' => '8–14'],
        3 => ['label' => 'Minggu 3 (Tgl 15–21)', 'short' => 'M3', 'range' => 'Tgl 15–21', 'compact' => '15–21'],
        4 => ['label' => 'Minggu 4 (Tgl 22–Akhir)', 'short' => 'M4', 'range' => 'Tgl 22–Akhir', 'compact' => '22–Akhir'],
    ];
    $periodHeadingLabel = $hasCustomDateRange
        ? ($dateRangeLabel ?: 'Rentang Tanggal')
        : ($selectedMonth === 0
            ? 'Semua Bulan — Tahun '.$selectedYear
            : ($selectedWeek > 0
                ? ($weekDateRanges[$selectedWeek]['label'] ?? ('Minggu '.$selectedWeek)).' — '.($monthOptions[$selectedMonth] ?? $selectedMonth).' '.$selectedYear
                : ($monthOptions[$selectedMonth] ?? $selectedMonth).' '.$selectedYear));
    $baseDateParams = $hasCustomDateRange
        ? array_filter(['date_from' => $dateFrom, 'date_to' => $dateTo], fn ($v): bool => $v !== '')
        : [];
@endphp

{{-- 4 Kartu Ringkasan --}}
<div class="courier-kpi-grid">
    <div class="courier-kpi-card">
        <div class="courier-kpi-label">Pengantar Aktif</div>
        <div class="courier-kpi-val">{{ $activeStaffCount }} <span style="font-size:13px;font-weight:500;color:#64748b;">/ {{ $totalStaffCount }} orang</span></div>
    </div>

    <div class="courier-kpi-card">
        <div class="courier-kpi-label">Antrean Antar</div>
        <div class="courier-kpi-val" style="color: {{ $unassignedDeliveriesCount > 0 ? '#ea580c' : '#0f172a' }};">
            {{ $unassignedDeliveriesCount }}
            <span style="font-size:13px;font-weight:500;color:#64748b;">pesanan</span>
        </div>
        @if($inProgressDeliveriesCount > 0)
            <div style="font-size:11.5px;color:#0284c7;margin-top:3px;">{{ $inProgressDeliveriesCount }} sedang diantar</div>
        @endif
    </div>

    <div class="courier-kpi-card">
        <div class="courier-kpi-label">Mingguan</div>
        <div class="courier-kpi-val" style="color:#0284c7;">
            {{ number_format($weekDeliveredGallons ?? 0, 0, ',', '.') }}
            <span style="font-size:13px;font-weight:500;color:#64748b;">galon</span>
        </div>
        <div style="font-size:11.5px;color:#64748b;margin-top:3px;">{{ $weekKpiSubtitle ?? 'Minggu berjalan' }}</div>
    </div>

    <div class="courier-kpi-card">
        <div class="courier-kpi-label">{{ $hasCustomDateRange ? 'Rentang Tanggal' : ($selectedMonth === 0 ? 'Tahunan' : 'Bulanan') }}</div>
        <div class="courier-kpi-val" style="color:#16a34a;">
            {{ number_format($monthDeliveredGallons, 0, ',', '.') }}
            <span style="font-size:13px;font-weight:500;color:#64748b;">galon</span>
        </div>
        <div style="font-size:11.5px;color:#64748b;margin-top:3px;">
            {{ $hasCustomDateRange ? ($dateRangeLabel ?: 'Tanggal dipilih') : ($selectedMonth === 0 ? 'Tahun '.$selectedYear : ($monthOptions[$selectedMonth] ?? 'Bulan ini').' '.$selectedYear) }}
        </div>
    </div>
</div>

{{-- Tab Navigasi + Filter Periode Ringkas (1 Baris) --}}
<div class="courier-toolbar-row">
    <div class="courier-tabs-row">
        <a href="{{ route('admin.couriers.index', array_merge(['tab' => 'tim', 'month' => $selectedMonth, 'year' => $selectedYear, 'week' => $selectedWeek], $baseDateParams)) }}"
           class="courier-tab-pill {{ $activeTab === 'tim' ? 'active' : '' }}">
            <span>Tim Pengantar</span>
            <span class="courier-tab-badge">{{ $totalStaffCount }}</span>
        </a>

        <a href="{{ route('admin.couriers.index', array_merge(['tab' => 'tugas', 'month' => $selectedMonth, 'year' => $selectedYear], $baseDateParams)) }}"
           class="courier-tab-pill {{ $activeTab === 'tugas' ? 'active' : '' }}">
            <span>Antrean</span>
            @if($unassignedDeliveriesCount > 0)
                <span class="courier-tab-badge" style="background:#ea580c;color:#ffffff;">{{ $unassignedDeliveriesCount }}</span>
            @else
                <span class="courier-tab-badge">{{ $activeDeliveryOrders->count() }}</span>
            @endif
        </a>

        <a href="{{ route('admin.couriers.index', array_merge(['tab' => 'upah', 'month' => $selectedMonth, 'year' => $selectedYear, 'week' => $selectedWeek], $baseDateParams)) }}"
           class="courier-tab-pill {{ $activeTab === 'upah' ? 'active' : '' }}">
            <span>Upah</span>
        </a>

        <a href="{{ route('admin.couriers.index', array_merge(['tab' => 'rekap', 'month' => $selectedMonth, 'year' => $selectedYear, 'week' => $selectedWeek], $baseDateParams)) }}"
           class="courier-tab-pill {{ $activeTab === 'rekap' ? 'active' : '' }}">
            <span>Rekap &amp; COD</span>
        </a>
    </div>

    <form action="{{ route('admin.couriers.index') }}" method="GET" class="courier-period-inline">
        <input type="hidden" name="tab" value="{{ $activeTab }}">
        @if(request('q'))<input type="hidden" name="q" value="{{ request('q') }}">@endif
        @if(request('role'))<input type="hidden" name="role" value="{{ request('role') }}">@endif
        @if(request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
        @if(request('queue'))<input type="hidden" name="queue" value="{{ request('queue') }}">@endif
        @if(request('courier'))<input type="hidden" name="courier" value="{{ request('courier') }}">@endif

        <select name="month" onchange="this.form.submit()" title="Pilih bulan">
            <option value="0" {{ $selectedMonth === 0 ? 'selected' : '' }}>Semua Bulan</option>
            @foreach($monthOptions as $mNum => $mName)
                <option value="{{ $mNum }}" {{ $selectedMonth === (int) $mNum ? 'selected' : '' }}>{{ $mName }}</option>
            @endforeach
        </select>

        <select name="year" onchange="this.form.submit()" title="Pilih tahun">
            @foreach($availableYears as $yNum)
                <option value="{{ $yNum }}" {{ $selectedYear === (int) $yNum ? 'selected' : '' }}>{{ $yNum }}</option>
            @endforeach
        </select>

        @if($selectedMonth > 0 && ! $hasCustomDateRange)
            <select name="week" onchange="this.form.submit()" title="Pilih minggu">
                <option value="0" {{ $selectedWeek === 0 ? 'selected' : '' }}>Semua Minggu</option>
                @foreach($weekDateRanges as $wNum => $wInfo)
                    <option value="{{ $wNum }}" {{ $selectedWeek === (int) $wNum ? 'selected' : '' }}>{{ $wInfo['label'] }}</option>
                @endforeach
            </select>
        @endif
    </form>
</div>

{{-- Panel Cari Tanggal & Ringkasan Kirim per Minggu --}}
@if($activeTab !== 'tugas')
<div class="courier-insight-panel">
    <form action="{{ route('admin.couriers.index') }}" method="GET" class="courier-date-search-form">
        <input type="hidden" name="tab" value="{{ $activeTab }}">
        @if(request('q'))<input type="hidden" name="q" value="{{ request('q') }}">@endif
        @if(request('role'))<input type="hidden" name="role" value="{{ request('role') }}">@endif
        @if(request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
        @if(request('queue'))<input type="hidden" name="queue" value="{{ request('queue') }}">@endif
        @if(request('courier'))<input type="hidden" name="courier" value="{{ request('courier') }}">@endif

        <div class="courier-date-fields">
            <div class="courier-date-field">
                <label for="courierDateFrom">Dari Tanggal</label>
                <input id="courierDateFrom" type="date" name="date_from" value="{{ $dateFrom }}" class="courier-date-input">
            </div>
            <div class="courier-date-field">
                <label for="courierDateTo">Sampai Tanggal</label>
                <input id="courierDateTo" type="date" name="date_to" value="{{ $dateTo }}" class="courier-date-input">
            </div>
        </div>
        <div class="courier-date-actions">
            <button type="submit" class="courier-date-btn">Cari Tanggal</button>
            @if($hasCustomDateRange)
                <a href="{{ route('admin.couriers.index', ['tab' => $activeTab, 'month' => $selectedMonth, 'year' => $selectedYear]) }}" class="courier-date-reset">Reset</a>
            @endif
        </div>
    </form>

    @if($hasCustomDateRange)
        <div class="courier-date-active-banner">
            <span>Menampilkan pengantaran pada tanggal <strong>{{ $dateRangeLabel }}</strong></span>
            <span>Total diantar: <strong>{{ number_format($monthDeliveredGallons, 0, ',', '.') }} galon</strong></span>
        </div>
    @elseif($selectedMonth > 0)
        <div class="courier-weekly-section">
            <div class="courier-weekly-header">
                <span class="courier-weekly-title">Rekap Kirim per Minggu &mdash; {{ $monthOptions[$selectedMonth] ?? '' }} {{ $selectedYear }}</span>
                <span class="courier-weekly-hint">Klik kartu minggu untuk memfilter</span>
            </div>
            <div class="courier-weekly-grid">
                @foreach($weekDateRanges as $wNum => $wInfo)
                    @php
                        $oWeekGal = $overallWeeklyBreakdown[$wNum]['gallons'] ?? 0;
                        $oWeekOrd = $overallWeeklyBreakdown[$wNum]['orders'] ?? 0;
                        $isActWeek = $selectedWeek === (int) $wNum;
                        $wFilterUrl = route('admin.couriers.index', [
                            'tab' => $activeTab,
                            'month' => $selectedMonth,
                            'year' => $selectedYear,
                            'week' => $isActWeek ? 0 : $wNum,
                        ]);
                    @endphp
                    <a href="{{ $wFilterUrl }}" class="courier-week-card {{ $isActWeek ? 'active' : '' }}" title="{{ $wInfo['label'] }}">
                        <div class="courier-week-card-top">
                            <span>Minggu {{ $wNum }}</span>
                            <span>{{ $wInfo['range'] }}</span>
                        </div>
                        <div class="courier-week-card-val">{{ number_format($oWeekGal, 0, ',', '.') }} galon</div>
                        <div class="courier-week-card-sub">{{ number_format($oWeekOrd, 0, ',', '.') }} pesanan</div>
                    </a>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endif

{{-- TAB 1: DAFTAR TIM STAFF & PENGANTAR --}}
@if($activeTab === 'tim')
    <div class="courier-card">
        <form action="{{ route('admin.couriers.index') }}" method="GET" class="courier-filter-bar">
            <input type="hidden" name="tab" value="tim">
            <input type="hidden" name="month" value="{{ $selectedMonth }}">
            <input type="hidden" name="year" value="{{ $selectedYear }}">
            @if($selectedWeek > 0)<input type="hidden" name="week" value="{{ $selectedWeek }}">@endif
            @if($hasCustomDateRange)
                @if($dateFrom)<input type="hidden" name="date_from" value="{{ $dateFrom }}">@endif
                @if($dateTo)<input type="hidden" name="date_to" value="{{ $dateTo }}">@endif
            @endif

            <input type="text"
                   name="q"
                   value="{{ request('q') }}"
                   class="courier-input"
                   placeholder="Cari nama atau wilayah..."
                   style="flex:1;min-width:200px;">

            <select name="role" class="courier-input" onchange="this.form.submit()">
                <option value="">Semua Peran</option>
                @foreach($roleOptions as $rKey => $rVal)
                    <option value="{{ $rKey }}" {{ request('role') === $rKey ? 'selected' : '' }}>{{ $rVal }}</option>
                @endforeach
            </select>

            <select name="status" class="courier-input" onchange="this.form.submit()">
                <option value="">Semua Status</option>
                <option value="aktif" {{ request('status') === 'aktif' ? 'selected' : '' }}>Aktif</option>
                <option value="nonaktif" {{ request('status') === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
            </select>

            @if(request('q') || request('role') || request('status'))
                <a href="{{ route('admin.couriers.index', ['tab' => 'tim', 'month' => $selectedMonth, 'year' => $selectedYear]) }}" class="btn-table-action btn-table-edit" style="height:38px;padding:0 12px;color:#64748b;">
                    Reset
                </a>
            @endif
        </form>

        <div class="table-responsive">
            <table class="courier-table courier-table-tim">
                <thead>
                    <tr>
                        <th style="width:44px;">No</th>
                        <th>Pengantar</th>
                        <th>Wilayah &amp; Peran</th>
                        <th>Hari Ini</th>
                        <th>Diantar ({{ $periodHeadingLabel }})</th>
                        <th style="text-align:right;">Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($couriers as $idx => $c)
                        @php
                            $cKey = mb_strtolower(trim((string) $c->name));
                            $stats = $courierStatsMap[$cKey] ?? [
                                'active_orders' => 0,
                                'completed_orders' => 0,
                                'completed_gallons' => 0,
                                'week_gallons' => 0,
                                'month_gallons' => 0,
                                'today_orders' => 0,
                                'today_cod_amount' => 0,
                            ];
                        @endphp
                        <tr class="courier-data-row">
                            <td style="color:#94a3b8;">{{ $idx + 1 }}</td>
                            <td>
                                @php
                                    $linkedAccount = ($courierAccountsMap ?? collect())->get(mb_strtolower(trim((string) $c->name)));
                                @endphp
                                <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                                    <span style="font-weight:700;color:#0f172a;font-size:13.5px;">{{ $c->name }}</span>
                                    @if($c->is_active)
                                        <span class="status-badge-active" style="font-size:10.5px;padding:1px 6px;">Aktif</span>
                                    @else
                                        <span class="status-badge-inactive" style="font-size:10.5px;padding:1px 6px;">Nonaktif</span>
                                    @endif
                                </div>
                                @if($c->phone)
                                    <div style="font-size:11.5px;color:#64748b;margin-top:2px;">{{ $c->displayPhone() }}</div>
                                @endif
                                @if($linkedAccount)
                                    <div style="font-size:11px;color:#0284c7;margin-top:2px;">
                                        @if(auth()->user()?->isAdmin())
                                            <a href="{{ route('admin.settings.index', ['tab' => 'akun']) }}" style="color:#0284c7;text-decoration:underline;" title="Lihat akun ini di Pengaturan > Akun Pengguna">Akun: {{ $linkedAccount->email }}</a>
                                        @else
                                            Akun: {{ $linkedAccount->email }}
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td>
                                <div style="font-weight:600;font-size:12.5px;color:#0f172a;">
                                    {{ $c->assigned_area ?: 'Semua Wilayah' }}
                                </div>
                                <div style="font-size:11.5px;color:#64748b;margin-top:2px;">
                                    {{ $c->role_title }}@if($c->vehicle_info) &middot; {{ $c->vehicle_info }}@endif
                                </div>
                            </td>
                            <td>
                                <div style="font-size:12.5px;color:#0f172a;"><strong>{{ $stats['today_orders'] }}</strong> pesanan</div>
                                @if($stats['active_orders'] > 0)
                                    <div style="font-size:11.5px;color:#0284c7;font-weight:600;margin-top:2px;">{{ $stats['active_orders'] }} diantar</div>
                                @endif
                                @if($stats['today_cod_amount'] > 0)
                                    <div style="font-size:11.5px;color:#b45309;font-weight:600;margin-top:2px;">COD Rp {{ number_format($stats['today_cod_amount'], 0, ',', '.') }}</div>
                                @endif
                            </td>
                            <td>
                                @php
                                    $dispGallons = ($hasCustomDateRange || $selectedWeek > 0) ? ($stats['period_gallons'] ?? 0) : ($stats['month_gallons'] ?? 0);
                                    $dispOrders = ($hasCustomDateRange || $selectedWeek > 0) ? ($stats['period_orders'] ?? 0) : ($stats['month_orders'] ?? 0);
                                    $cWeekly = $stats['weekly_breakdown'] ?? [];
                                @endphp
                                <div style="font-size:14px;font-weight:700;color:#16a34a;line-height:1.25;">
                                    {{ number_format($dispGallons, 0, ',', '.') }} <span style="font-size:12px;font-weight:500;color:#475569;">galon</span>
                                </div>
                                <div style="font-size:11.5px;color:#64748b;margin-top:2px;">
                                    {{ number_format($dispOrders, 0, ',', '.') }} pesanan
                                </div>
                                @if($selectedMonth > 0 && ! $hasCustomDateRange)
                                    <div class="courier-inline-weeks">
                                        @foreach($weekDateRanges as $wNum => $wInfo)
                                            @php $wQty = (int) ($cWeekly[$wNum]['gallons'] ?? 0); @endphp
                                            <span class="courier-inline-week-tag {{ $selectedWeek === (int) $wNum ? 'active' : ($wQty > 0 ? 'has-qty' : '') }}" title="{{ $wInfo['label'] }}">
                                                {{ $wInfo['short'] }} ({{ $wInfo['compact'] ?? $wInfo['range'] }}): {{ number_format($wQty, 0, ',', '.') }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td style="text-align:right;">
                                <div class="courier-actions-desktop" style="display:inline-flex;align-items:center;gap:6px;justify-content:flex-end;">
                                    @if(! $isManagerReadOnly)
                                        {{-- 1. Pensil (Ubah) --}}
                                        <button type="button"
                                                class="btn-table-action btn-table-edit"
                                                style="width:32px;height:32px;padding:0;display:inline-flex;align-items:center;justify-content:center;border-radius:8px;"
                                                data-id="{{ $c->id }}"
                                                data-name="{{ $c->name }}"
                                                data-role="{{ $c->role_title }}"
                                                data-phone="{{ $c->phone }}"
                                                data-vehicle="{{ $c->vehicle_info }}"
                                                data-area="{{ $c->assigned_area }}"
                                                data-notes="{{ $c->notes }}"
                                                data-active="{{ $c->is_active ? '1' : '0' }}"
                                                onclick="openEditCourierModal(this)"
                                                title="Ubah Staff / Pengantar"
                                                aria-label="Ubah">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                            </svg>
                                            <span class="sr-only">Ubah</span>
                                        </button>
                                    @endif

                                    {{-- 2. WA (WhatsApp) --}}
                                    @if($c->phone)
                                        <a href="{{ $c->whatsappUrl('Halo '.$c->name.', info koordinasi depot TOYA+:') }}"
                                           target="_blank"
                                           rel="noopener noreferrer"
                                           class="btn-table-action btn-table-success"
                                           style="width:32px;height:32px;padding:0;display:inline-flex;align-items:center;justify-content:center;border-radius:8px;border-color:#86efac;color:#16a34a;background:#ffffff;"
                                           title="Chat WhatsApp {{ $c->name }}"
                                           aria-label="WhatsApp">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor">
                                                <path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91C2.13 13.66 2.59 15.36 3.45 16.86L2.05 22L7.3 20.62C8.75 21.41 10.38 21.83 12.04 21.83C17.5 21.83 21.95 17.38 21.95 11.92C21.95 9.27 20.92 6.78 19.05 4.91C17.18 3.04 14.69 2 12.04 2M12.05 3.67C14.25 3.67 16.31 4.53 17.87 6.09C19.42 7.65 20.28 9.72 20.28 11.92C20.28 16.46 16.58 20.15 12.04 20.15C10.56 20.15 9.11 19.76 7.85 19L7.55 18.83L4.43 19.65L5.26 16.61L5.06 16.29C4.24 15 3.8 13.47 3.8 11.91C3.81 7.37 7.5 3.67 12.05 3.67M9.53 7.34C9.36 7.34 9.09 7.4 8.87 7.65C8.65 7.89 8.02 8.48 8.02 9.71C8.02 10.94 8.91 12.12 9.04 12.3C9.17 12.47 10.8 15.08 13.35 16.07C15.47 16.89 15.9 16.73 16.36 16.69C16.82 16.64 17.85 16.07 18.06 15.47C18.28 14.88 18.28 14.37 18.21 14.26C18.15 14.16 17.98 14.1 17.72 13.97C17.47 13.85 16.22 13.23 15.99 13.15C15.75 13.06 15.58 13.02 15.41 13.27C15.24 13.53 14.76 14.1 14.61 14.27C14.46 14.44 14.31 14.46 14.06 14.34C13.81 14.21 12.99 13.94 12.02 13.08C11.27 12.41 10.76 11.58 10.61 11.33C10.46 11.08 10.6 10.94 10.72 10.82C10.84 10.7 10.98 10.51 11.11 10.36C11.24 10.22 11.28 10.11 11.37 9.94C11.45 9.78 11.41 9.63 11.35 9.5C11.28 9.38 10.77 8.12 10.56 7.61C10.35 7.1 10.14 7.18 9.98 7.17C9.84 7.16 9.68 7.34 9.53 7.34Z"/>
                                            </svg>
                                            <span class="sr-only">WhatsApp</span>
                                        </a>
                                    @endif

                                    @if(! $isManagerReadOnly)
                                        <a href="{{ route('admin.couriers.mobile', ['courier' => $c->name]) }}"
                                           target="_blank"
                                           rel="noopener noreferrer"
                                           class="btn-table-action"
                                           style="height:32px;padding:0 8px;display:inline-flex;align-items:center;gap:4px;border-radius:8px;border:1px solid #bae6fd;color:#0284c7;background:#f0f9ff;font-size:11.5px;font-weight:700;text-decoration:none;"
                                           title="Buka Mode HP Kurir untuk {{ $c->name }}">
                                            <span>Mode HP</span>
                                        </a>

                                        <a href="{{ route('admin.couriers.whatsapp-manifest', ['courier' => $c->name, 'date' => now()->toDateString()]) }}"
                                           target="_blank"
                                           rel="noopener noreferrer"
                                           class="btn-table-action"
                                           style="height:32px;padding:0 8px;display:inline-flex;align-items:center;gap:4px;border-radius:8px;border:1px solid #86efac;color:#166534;background:#f0fdf4;font-size:11.5px;font-weight:700;text-decoration:none;"
                                           title="Kirim Daftar Antaran Hari Ini ke WA {{ $c->name }}">
                                            <span>List WA</span>
                                        </a>

                                        {{-- 3. Tong Sampah (Hapus) --}}
                                        <form id="deleteCourierForm-{{ $c->id }}" action="{{ route('admin.couriers.destroy', $c) }}" method="POST" style="margin:0;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button"
                                                    class="btn-table-action btn-table-delete"
                                                    style="width:32px;height:32px;padding:0;display:inline-flex;align-items:center;justify-content:center;border-radius:8px;border-color:#fca5a5;color:#dc2626;background:#ffffff;"
                                                    onclick="openConfirmModal(document.getElementById('deleteCourierForm-{{ $c->id }}'), 'Hapus Pengantar {{ addslashes($c->name) }}?', 'Data pengantar ini akan dihapus dari daftar tim TOYA+.')"
                                                    title="Hapus Staff / Pengantar"
                                                    aria-label="Hapus">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                    <polyline points="3 6 5 6 21 6"></polyline>
                                                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                                    <line x1="10" y1="11" x2="10" y2="17"></line>
                                                    <line x1="14" y1="11" x2="14" y2="17"></line>
                                                </svg>
                                                <span class="sr-only">Hapus</span>
                                            </button>
                                        </form>
                                    @endif
                                </div>

                                {{-- Tombol Panah Expand Detail (hanya tampil di Mobile ≤768px) --}}
                                <button type="button"
                                        class="courier-mob-toggle-btn"
                                        onclick="toggleCourierMobDetail('courierTimMobDetail-{{ $c->id }}', this)"
                                        aria-expanded="false"
                                        aria-label="Lihat detail pengantar"
                                        title="Lihat detail">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <polyline points="6 9 12 15 18 9"></polyline>
                                    </svg>
                                </button>
                            </td>
                        </tr>

                        {{-- Baris Expand Detail Khusus Mobile (≤768px) --}}
                        <tr id="courierTimMobDetail-{{ $c->id }}" class="courier-mobile-detail-row">
                            <td colspan="6" class="courier-mobile-detail-cell">
                                <div class="courier-mob-detail-grid">
                                    <div>
                                        <div class="courier-mob-detail-lbl">Peran &amp; Wilayah</div>
                                        <div class="courier-mob-detail-val">{{ $c->role_title }} &middot; {{ $c->assigned_area ?: 'Semua Wilayah' }}</div>
                                        @if($c->vehicle_info)
                                            <div style="font-size:11px;color:#64748b;margin-top:2px;">{{ $c->vehicle_info }}</div>
                                        @endif
                                    </div>
                                    <div>
                                        <div class="courier-mob-detail-lbl">Beban Hari Ini</div>
                                        <div class="courier-mob-detail-val">{{ $stats['today_orders'] }} pesanan</div>
                                        @if($stats['today_cod_amount'] > 0)
                                            <div style="font-size:11px;color:#b45309;font-weight:600;">COD: Rp {{ number_format($stats['today_cod_amount'], 0, ',', '.') }}</div>
                                        @endif
                                    </div>
                                    @if($selectedMonth > 0 && ! $hasCustomDateRange)
                                        <div style="grid-column:1 / -1;">
                                            <div class="courier-mob-detail-lbl">Kirim per Minggu ({{ $monthOptions[$selectedMonth] ?? '' }})</div>
                                            <div class="courier-inline-weeks">
                                                @foreach($weekDateRanges as $wNum => $wInfo)
                                                    @php $wQty = (int) (($stats['weekly_breakdown'] ?? [])[$wNum]['gallons'] ?? 0); @endphp
                                                    <span class="courier-inline-week-tag {{ $selectedWeek === (int) $wNum ? 'active' : ($wQty > 0 ? 'has-qty' : '') }}">
                                                        {{ $wInfo['short'] }} ({{ $wInfo['compact'] ?? $wInfo['range'] }}): {{ number_format($wQty, 0, ',', '.') }} gln
                                                    </span>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif
                                    @if($c->notes)
                                        <div style="grid-column:1 / -1;">
                                            <div class="courier-mob-detail-lbl">Catatan</div>
                                            <div class="courier-mob-detail-val" style="font-weight:500;color:#475569;">{{ $c->notes }}</div>
                                        </div>
                                    @endif
                                    @if($linkedAccount)
                                        <div style="grid-column:1 / -1;">
                                            <div class="courier-mob-detail-lbl">Akun Login</div>
                                            <div class="courier-mob-detail-val" style="color:#0284c7;">{{ $linkedAccount->email }}</div>
                                        </div>
                                    @endif
                                </div>
                                <div class="courier-mob-detail-actions">
                                    @if(! $isManagerReadOnly)
                                        <button type="button"
                                                class="btn-table-action btn-table-edit"
                                                data-id="{{ $c->id }}"
                                                data-name="{{ $c->name }}"
                                                data-role="{{ $c->role_title }}"
                                                data-phone="{{ $c->phone }}"
                                                data-vehicle="{{ $c->vehicle_info }}"
                                                data-area="{{ $c->assigned_area }}"
                                                data-notes="{{ $c->notes }}"
                                                data-active="{{ $c->is_active ? '1' : '0' }}"
                                                onclick="openEditCourierModal(this)">
                                            Ubah
                                        </button>
                                    @endif
                                    @if($c->phone)
                                        <a href="{{ $c->whatsappUrl('Halo '.$c->name.', info koordinasi depot TOYA+:') }}"
                                           target="_blank"
                                           rel="noopener noreferrer"
                                           class="btn-table-action btn-table-success">
                                            Chat WA
                                        </a>
                                    @endif
                                    @if(! $isManagerReadOnly)
                                        <a href="{{ route('admin.couriers.mobile', ['courier' => $c->name]) }}"
                                           target="_blank"
                                           rel="noopener noreferrer"
                                           class="btn-table-action"
                                           style="border-color:#bae6fd;color:#0284c7;background:#f0f9ff;">
                                            Mode HP
                                        </a>
                                        <a href="{{ route('admin.couriers.whatsapp-manifest', ['courier' => $c->name, 'date' => now()->toDateString()]) }}"
                                           target="_blank"
                                           rel="noopener noreferrer"
                                           class="btn-table-action btn-table-success">
                                            List WA
                                        </a>
                                        <button type="button"
                                                class="btn-table-action btn-table-delete"
                                                onclick="openConfirmModal(document.getElementById('deleteCourierForm-{{ $c->id }}'), 'Hapus Pengantar {{ addslashes($c->name) }}?', 'Data pengantar ini akan dihapus dari daftar tim TOYA+.')">
                                            Hapus
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align:center;padding:32px 16px;color:#64748b;">
                                Belum ada data staff / pengantar yang cocok dengan filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endif

{{-- TAB 2: ANTREAN TUGAS PENGANTARAN --}}
@if($activeTab === 'tugas')
    <div class="courier-card">
        <form action="{{ route('admin.couriers.index') }}" method="GET" class="courier-filter-bar">
            <input type="hidden" name="tab" value="tugas">

            <select name="queue" class="courier-input" onchange="this.form.submit()">
                <option value="all" {{ $queueFilter === 'all' ? 'selected' : '' }}>Semua Antrean ({{ $activeDeliveryOrders->count() }})</option>
                <option value="unassigned" {{ $queueFilter === 'unassigned' ? 'selected' : '' }}>Belum Ada Pengantar ({{ $unassignedDeliveriesCount }})</option>
                <option value="assigned" {{ $queueFilter === 'assigned' ? 'selected' : '' }}>Sudah Ditugaskan ({{ $inProgressDeliveriesCount }})</option>
            </select>

            <select name="courier" class="courier-input" onchange="this.form.submit()">
                <option value="">Semua Pengantar</option>
                @foreach($activeCourierOptions as $cOpt)
                    <option value="{{ $cOpt }}" {{ $courierFilter === $cOpt ? 'selected' : '' }}>{{ $cOpt }}</option>
                @endforeach
            </select>

            @if(! $isManagerReadOnly)
                @php
                    $defaultWaCourier = $courierFilter ?: ($activeCourierOptions[0] ?? 'Kurir');
                @endphp
                <a href="{{ route('admin.couriers.whatsapp-manifest', ['courier' => $defaultWaCourier, 'date' => now()->toDateString(), 'scope' => 'pending']) }}" target="_blank" class="btn-action-outline" style="height:36px;color:#166534;border-color:#86efac;background:#f0fdf4;font-weight:600;text-decoration:none;" title="Kirim daftar antaran aktif hari ini langsung ke WhatsApp kurir">
                    Kirim WA ({{ $defaultWaCourier }})
                </a>
            @endif
        </form>

        <div class="table-responsive">
            <table class="courier-table courier-table-tugas">
                <thead>
                    <tr>
                        <th>No. Pesanan &amp; Waktu</th>
                        <th>Pelanggan &amp; Alamat</th>
                        <th>Pesanan</th>
                        <th>Tagihan &amp; Metode</th>
                        <th>Status</th>
                        <th>Kurir Pengantar</th>
                        <th style="text-align:right;">Tindakan Cepat</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($activeDeliveryOrders as $order)
                        @php
                            $cName = trim((string) $order->courier_name);
                            $isUnassigned = ($cName === '' || $cName === 'Belum ditentukan');
                            $payShortLabel = match ($order->payment_method) {
                                'cod' => 'COD',
                                'tunai' => 'Tunai',
                                'transfer' => 'Transfer BCA',
                                'qris' => 'QRIS',
                                'piutang' => 'Piutang',
                                default => strtoupper((string) $order->payment_method),
                            };
                            $hasValidOrderCustName = ! empty($order->customer_name) && ! preg_match('/^CU-\d+$/i', trim((string) $order->customer_name));
                            $resolvedCustomerName = $hasValidOrderCustName ? $order->customer_name : ($order->customer?->name ?: $order->customer_name);
                        @endphp
                        <tr class="courier-data-row">
                            <td>
                                <a href="{{ route('admin.orders.show', $order) }}" style="font-weight:700;color:#1d6fe8;text-decoration:none;">
                                    {{ $order->order_number }}
                                </a>
                                <div style="font-size:11.5px;color:#64748b;margin-top:2px;">
                                    {{ $order->created_at ? $order->created_at->format('d/m/Y H:i') : '-' }}
                                </div>
                            </td>
                            <td>
                                <div style="font-weight:700;color:#0f172a;">{{ $resolvedCustomerName }}</div>
                                <div style="font-size:12px;color:#475569;margin-top:2px;">
                                    <strong>{{ $order->service_area ?: 'Area Belum Terisi' }}</strong> · {{ $order->address }}
                                </div>
                                @if($order->landmark)
                                    <div style="font-size:11px;color:#0284c7;margin-top:2px;">Patokan: {{ $order->landmark }}</div>
                                @endif
                                @if($order->customer_phone && $order->customer_phone !== '6280000000000')
                                    <div style="margin-top:3px;">
                                        <a href="https://wa.me/{{ preg_replace('/^0/', '62', preg_replace('/[^\d]/', '', $order->customer_phone)) }}?text={{ rawurlencode('Halo '.$resolvedCustomerName.', pesanan air galon TOYA+ Anda ('.$order->order_number.') sedang dipersiapkan untuk diantar.') }}"
                                           target="_blank"
                                           class="btn-table-action btn-table-success"
                                           style="padding:1px 6px;font-size:10px;">
                                            Chat WhatsApp: {{ $order->customer_phone }}
                                        </a>
                                    </div>
                                @endif
                            </td>
                            <td>
                                <div style="font-weight:700;color:#0f172a;">{{ $order->quantity }} Galon</div>
                                <div style="font-size:11px;color:#64748b;">
                                    @if($order->qty_isi_ulang > 0) Isi: {{ $order->qty_isi_ulang }} @endif
                                    @if($order->qty_galon_baru > 0) Kemasan: {{ $order->qty_galon_baru }} @endif
                                </div>
                            </td>
                            <td>
                                <div style="font-weight:700;color:#0f172a;">Rp {{ number_format($order->total, 0, ',', '.') }}</div>
                                <div style="font-size:11.5px;color:{{ in_array($order->payment_method, ['cod', 'tunai'], true) ? '#b45309' : '#1d4ed8' }};font-weight:600;">
                                    {{ $payShortLabel }} · {{ $order->payment_status === 'lunas' ? 'LUNAS' : 'TAGIH PEMBELI' }}
                                </div>
                            </td>
                            <td>
                                @include('admin.partials.status-badge', ['status' => $order->status])
                            </td>
                            <td>
                                @if(! $isManagerReadOnly)
                                    <form action="{{ route('admin.couriers.assign') }}" method="POST" style="margin:0;display:flex;align-items:center;gap:6px;">
                                        @csrf
                                        <input type="hidden" name="order_id" value="{{ $order->id }}">
                                        <select name="courier_name" class="courier-input" style="height:32px;font-size:12px;padding:0 8px;min-width:130px;" onchange="this.form.submit()">
                                            <option value="">-- Pilih Kurir --</option>
                                            @foreach($activeCourierOptions as $cOpt)
                                                <option value="{{ $cOpt }}" {{ $order->courier_name === $cOpt ? 'selected' : '' }}>{{ $cOpt }}</option>
                                            @endforeach
                                        </select>
                                    </form>
                                @else
                                    <span style="font-weight:600;color:#0f172a;">{{ $order->courier_name ?: 'Belum ditentukan' }}</span>
                                @endif
                            </td>
                            <td style="text-align:right;">
                                <div class="courier-actions-desktop" style="display:inline-flex;align-items:center;gap:6px;justify-content:flex-end;">
                                    @if(! $isManagerReadOnly)
                                        @if($order->status !== 'dikirim')
                                            <form action="{{ route('admin.couriers.assign') }}" method="POST" style="margin:0;">
                                                @csrf
                                                <input type="hidden" name="order_id" value="{{ $order->id }}">
                                                <input type="hidden" name="courier_name" value="{{ $order->courier_name ?: ($activeCourierOptions[0] ?? 'Dedi') }}">
                                                <input type="hidden" name="next_status" value="dikirim">
                                                <button type="submit" class="btn-table-action btn-table-blue" title="Tandai galon sedang dibawa kurir">
                                                    Kirim Sekarang
                                                </button>
                                            </form>
                                        @endif

                                        <form action="{{ route('admin.couriers.complete', $order) }}" method="POST" style="margin:0;">
                                            @csrf
                                            <button type="submit" class="btn-table-action btn-table-success" title="Galon sudah sampai di pelanggan">
                                                Selesai Antar
                                            </button>
                                        </form>
                                    @endif

                                    <a href="{{ route('admin.orders.show', $order) }}"
                                       class="btn-table-action btn-table-edit"
                                       style="display:inline-flex;align-items:center;justify-content:center;width:30px;height:30px;padding:0;"
                                       title="Lihat Detail Pesanan"
                                       aria-label="Detail">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                            <polyline points="14 2 14 8 20 8"></polyline>
                                            <line x1="16" y1="13" x2="8" y2="13"></line>
                                            <line x1="16" y1="17" x2="8" y2="17"></line>
                                            <polyline points="10 9 9 9 8 9"></polyline>
                                        </svg>
                                        <span class="sr-only">Detail</span>
                                    </a>
                                </div>

                                <button type="button"
                                        class="courier-mob-toggle-btn"
                                        onclick="toggleCourierMobDetail('courierTugasMobDetail-{{ $order->id }}', this)"
                                        aria-expanded="false"
                                        aria-label="Lihat detail tugas"
                                        title="Lihat detail">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <polyline points="6 9 12 15 18 9"></polyline>
                                    </svg>
                                </button>
                            </td>
                        </tr>

                        <tr id="courierTugasMobDetail-{{ $order->id }}" class="courier-mobile-detail-row">
                            <td colspan="7" class="courier-mobile-detail-cell">
                                <div class="courier-mob-detail-grid">
                                    <div>
                                        <div class="courier-mob-detail-lbl">No. Pesanan</div>
                                        <div class="courier-mob-detail-val">{{ $order->order_number }}</div>
                                    </div>
                                    <div>
                                        <div class="courier-mob-detail-lbl">Kurir Pengantar</div>
                                        <div class="courier-mob-detail-val">{{ $order->courier_name ?: 'Belum ditentukan' }}</div>
                                    </div>
                                </div>
                                <div class="courier-mob-detail-actions">
                                    @if(! $isManagerReadOnly)
                                        @if($order->status !== 'dikirim')
                                            <form action="{{ route('admin.couriers.assign') }}" method="POST" style="margin:0;">
                                                @csrf
                                                <input type="hidden" name="order_id" value="{{ $order->id }}">
                                                <input type="hidden" name="courier_name" value="{{ $order->courier_name ?: ($activeCourierOptions[0] ?? 'Dedi') }}">
                                                <input type="hidden" name="next_status" value="dikirim">
                                                <button type="submit" class="btn-table-action btn-table-blue">Kirim Sekarang</button>
                                            </form>
                                        @endif
                                        <form action="{{ route('admin.couriers.complete', $order) }}" method="POST" style="margin:0;">
                                            @csrf
                                            <button type="submit" class="btn-table-action btn-table-success">Selesai Antar</button>
                                        </form>
                                    @endif
                                    <a href="{{ route('admin.orders.show', $order) }}" class="btn-table-action btn-table-edit">Detail</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align:center;padding:28px 16px;color:#64748b;font-size:13px;">
                                Belum ada antrean pesanan antar saat ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endif

{{-- TAB 3: KINERJA & UPAH PENGANTAR --}}
@if($activeTab === 'upah')
    <div class="courier-card">
        <div class="courier-filter-bar" style="justify-content:space-between;">
            <div>
                <div style="font-size:15px;font-weight:700;color:#0f172a;">
                    Kinerja &amp; Upah Pengantar — {{ $periodHeadingLabel }}
                </div>
                <div style="font-size:12px;color:#64748b;margin-top:2px;">
                    Tarif: <strong>Rp {{ number_format($wageRate, 0, ',', '.') }}/galon</strong> &middot;
                    Harian: <strong>Rp {{ number_format($dailyAllowanceRate ?? 10000, 0, ',', '.') }}/hari</strong> &middot;
                    Fee Pelanggan Baru: <strong>Rp {{ number_format($newCustomerFeeRate ?? 2000, 0, ',', '.') }}</strong>
                </div>
            </div>
        </div>

        <div style="padding:18px 20px;display:flex;flex-direction:column;gap:14px;">
            @forelse($allCouriers as $courier)
                @php
                    $ckey = mb_strtolower(trim($courier->name));
                    $cstat = $courierStatsMap[$ckey] ?? [];
                    $tGal = $cstat['today_gallons'] ?? 0;
                    $mGal = $cstat['month_gallons'] ?? 0;
                    $mOrd = $cstat['month_orders'] ?? 0;
                    $mDays = $cstat['month_working_days'] ?? 0;
                    $mNewCust = $cstat['month_new_customers'] ?? 0;
                    $pGal = $cstat['period_gallons'] ?? $mGal;
                    $pOrd = $cstat['period_orders'] ?? $mOrd;
                    $pDays = $cstat['period_working_days'] ?? $mDays;
                    $pNewCust = $cstat['period_new_customers'] ?? $mNewCust;
                    $pGalWage = $cstat['period_gallon_wage'] ?? ($pGal * $wageRate);
                    $pDayWage = $cstat['period_daily_wage'] ?? ($pDays * ($dailyAllowanceRate ?? 10000));
                    $pNewCustFee = $cstat['period_new_customer_fee'] ?? ($pNewCust * ($newCustomerFeeRate ?? 2000));
                    $pWage = $cstat['period_wage'] ?? ($pGalWage + $pDayWage + $pNewCustFee);
                    $allTimeGal = $cstat['completed_gallons'] ?? 0;
                    $weeklyBreakdown = $cstat['weekly_breakdown'] ?? [];
                    $inProg = $cstat['in_progress_orders'] ?? 0;
                    $savedPay = $savedPayrolls[$ckey] ?? null;
                    $displayWage = ($selectedWeek === 0 && ! $hasCustomDateRange && $savedPay) ? $savedPay->net_wage : $pWage;
                @endphp

                <div style="border:1px solid #e2e8f0;border-radius:12px;background:#ffffff;padding:18px 20px;">
                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:20px;align-items:start;">
                        {{-- Kolom Kiri: Identitas & Kinerja Galon --}}
                        <div>
                            <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:10px;">
                                <div>
                                    <div style="font-size:17px;font-weight:700;color:#0f172a;">{{ $courier->name }}</div>
                                    <div style="font-size:12px;color:#64748b;margin-top:1px;">
                                        Total keseluruhan: <strong style="color:#334155;">{{ number_format($allTimeGal, 0, ',', '.') }} galon</strong>
                                    </div>
                                </div>
                                <span style="font-size:11px;font-weight:600;padding:3px 9px;border-radius:999px;background:#f1f5f9;color:#475569;">
                                    {{ $courier->role_title }}
                                </span>
                            </div>

                            <div style="padding:12px 14px;background:#f8fafc;border:1px solid #eef2f6;border-radius:10px;margin-bottom:10px;">
                                <div style="font-size:11.5px;color:#64748b;margin-bottom:2px;">
                                    {{ $periodHeadingLabel }}
                                </div>
                                <div style="font-size:26px;font-weight:800;color:#0f172a;line-height:1.15;">
                                    {{ number_format($pGal, 0, ',', '.') }} <span style="font-size:13.5px;font-weight:600;color:#64748b;">galon</span>
                                </div>
                                <div style="font-size:12px;color:#64748b;margin-top:4px;">
                                    {{ number_format($pOrd, 0, ',', '.') }} pengantaran &middot; {{ $pDays }} hari kerja
                                    @if($tGal > 0)
                                        &middot; Hari ini: <strong style="color:#0284c7;">{{ $tGal }} galon</strong>
                                    @endif
                                    @if($inProg > 0)
                                        &middot; <strong style="color:#7c3aed;">{{ $inProg }} sedang diantar</strong>
                                    @endif
                                </div>
                            </div>

                            @if($selectedMonth > 0 && ! $hasCustomDateRange)
                                <div style="font-size:11px;font-weight:600;color:#64748b;margin-bottom:6px;">
                                    Rincian per minggu (klik untuk filter):
                                </div>
                                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(88px,1fr));gap:8px;">
                                    @foreach($weekDateRanges as $wNum => $wInfo)
                                        @php
                                            $wGal = $weeklyBreakdown[$wNum]['gallons'] ?? 0;
                                            $isActiveWeek = $selectedWeek === (int) $wNum;
                                            $weekToggleUrl = route('admin.couriers.index', [
                                                'tab' => 'upah',
                                                'month' => $selectedMonth,
                                                'year' => $selectedYear,
                                                'week' => $isActiveWeek ? 0 : $wNum,
                                            ]);
                                        @endphp
                                        <a href="{{ $weekToggleUrl }}"
                                           style="display:block;text-decoration:none;text-align:center;padding:8px 6px;border-radius:8px;border:1px solid {{ $isActiveWeek ? '#1d6fe8' : '#e2e8f0' }};background:{{ $isActiveWeek ? '#eff6ff' : '#ffffff' }};"
                                           title="{{ $wInfo['label'] }}: {{ number_format($wGal, 0, ',', '.') }} galon">
                                            <div style="font-size:11px;font-weight:600;color:{{ $isActiveWeek ? '#1d6fe8' : '#64748b' }};">{{ $wInfo['short'] }}</div>
                                            <div style="font-size:10px;color:#94a3b8;">{{ $wInfo['compact'] ?? $wInfo['range'] }}</div>
                                            <div style="font-size:15px;font-weight:800;color:{{ $isActiveWeek ? '#1d4ed8' : '#0f172a' }};margin-top:2px;">{{ number_format($wGal, 0, ',', '.') }}</div>
                                        </a>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        {{-- Kolom Kanan: Rincian Upah & Aksi Slip --}}
                        <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:16px 18px;display:flex;flex-direction:column;justify-content:space-between;height:100%;">
                            <div>
                                <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:12px;">
                                    <span style="font-size:13px;font-weight:700;color:#0f172a;">Rincian Upah</span>
                                    @if($savedPay && $selectedWeek === 0 && ! $hasCustomDateRange)
                                        <span style="font-size:11px;font-weight:700;color:#15803d;background:#ecfdf5;border:1px solid #bbf7d0;padding:2px 8px;border-radius:999px;">
                                            Slip Tersimpan
                                        </span>
                                    @endif
                                </div>

                                <div style="display:flex;flex-direction:column;gap:8px;font-size:13px;color:#334155;">
                                    <div style="display:flex;justify-content:space-between;gap:12px;">
                                        <span>Upah Galon ({{ number_format($pGal, 0, ',', '.') }} &times; Rp {{ number_format($wageRate, 0, ',', '.') }})</span>
                                        <strong style="color:#0f172a;">Rp {{ number_format($pGalWage, 0, ',', '.') }}</strong>
                                    </div>
                                    <div style="display:flex;justify-content:space-between;gap:12px;">
                                        <span>Uang Harian ({{ $pDays }} hari &times; Rp {{ number_format($dailyAllowanceRate ?? 10000, 0, ',', '.') }})</span>
                                        <strong style="color:#0f172a;">Rp {{ number_format($pDayWage, 0, ',', '.') }}</strong>
                                    </div>
                                    <div style="display:flex;justify-content:space-between;gap:12px;">
                                        <span>Fee Pelanggan Baru ({{ $pNewCust }} &times; Rp {{ number_format($newCustomerFeeRate ?? 2000, 0, ',', '.') }})</span>
                                        <strong style="color:#0f172a;">Rp {{ number_format($pNewCustFee, 0, ',', '.') }}</strong>
                                    </div>
                                    <div style="display:flex;justify-content:space-between;gap:12px;padding-top:10px;margin-top:4px;border-top:1px dashed #cbd5e1;font-size:15px;font-weight:800;color:#1d4ed8;">
                                        <span>{{ ($savedPay && $selectedWeek === 0 && ! $hasCustomDateRange) ? 'Upah Bersih (Slip)' : 'Total Upah' }}</span>
                                        <span>Rp {{ number_format($displayWage, 0, ',', '.') }}</span>
                                    </div>
                                </div>
                            </div>

                            <div style="display:flex;gap:8px;margin-top:16px;padding-top:12px;border-top:1px solid #e2e8f0;">
                                @if($selectedMonth > 0)
                                    <button type="button"
                                            class="btn-action-primary"
                                            style="flex:1;height:38px;font-size:12.5px;justify-content:center;"
                                            onclick="openPayrollModal('{{ addslashes($courier->name) }}', {{ $courier->id }}, {{ $mGal }}, {{ $mOrd }}, {{ $wageRate }}, {{ $savedPay ? json_encode($savedPay) : 'null' }}, {{ $mDays }}, {{ $mNewCust }})">
                                        {{ $savedPay ? 'Edit Slip Upah Bulanan' : 'Buat Slip Upah Bulanan' }}
                                    </button>
                                    @if($savedPay)
                                        <a href="{{ route('admin.couriers.payroll.slip', ['courier' => $courier->name, 'month' => $selectedMonth, 'year' => $selectedYear]) }}"
                                           target="_blank"
                                           class="btn-action-outline"
                                           style="height:38px;padding:0 14px;border-color:#16a34a;color:#15803d;background:#f0fdf4;font-size:12.5px;font-weight:700;"
                                           title="Cetak Langsung Slip Upah">
                                            Cetak Slip
                                        </a>
                                    @endif
                                @else
                                    <div style="font-size:12px;color:#64748b;">
                                        Pilih bulan tertentu untuk membuat atau mencetak slip upah bulanan.
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div style="text-align:center;padding:32px 16px;color:#64748b;">
                    Belum ada data pengantar.
                </div>
            @endforelse
        </div>
    </div>
@endif

{{-- TAB 4: REKAP PENGIRIMAN & UANG COD --}}
@if($activeTab === 'rekap')
    <div class="courier-card">
        <div style="padding:14px 18px;background:#f8fafc;border-bottom:1px solid #eef2f6;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;">
            <div style="font-size:14px;font-weight:700;color:#0f172a;">
                Rekap Antar &amp; Setoran COD — {{ $periodHeadingLabel }}
            </div>
        </div>

        <div class="table-responsive">
            <table class="courier-table courier-table-rekap">
                <thead>
                    <tr>
                        <th>Pengantar</th>
                        <th>Order</th>
                        <th>Selesai</th>
                        <th>Jalan</th>
                        <th>Galon</th>
                        <th>Total Order</th>
                        <th style="background:#fef3c7;color:#92400e;">Setoran COD</th>
                        <th style="background:#eff6ff;color:#1e40af;">Estimasi Upah</th>
                        <th style="text-align:right;">Slip</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recapByCourier as $rcp)
                        @php
                            $rcpKey = mb_strtolower(trim($rcp['courier_name']));
                            $rcpSaved = $savedPayrolls[$rcpKey] ?? null;
                            $courierObj = $allCouriers->firstWhere('name', $rcp['courier_name']);
                            $rcpStats = $courierStatsMap[$rcpKey] ?? [];
                            $rcpDays = $rcpStats['period_working_days'] ?? ($rcpStats['month_working_days'] ?? 0);
                            $rcpNewCust = $rcpStats['period_new_customers'] ?? ($rcpStats['month_new_customers'] ?? 0);
                            $rcpWage = ($selectedWeek === 0 && ! $hasCustomDateRange && $rcpSaved)
                                ? $rcpSaved->net_wage
                                : ($rcpStats['period_wage'] ?? ($rcp['total_gallons'] * $wageRate));
                        @endphp
                        <tr class="courier-data-row">
                            <td style="font-weight:700;color:#0f172a;font-size:13.5px;">
                                {{ $rcp['courier_name'] }}
                            </td>
                            <td><strong>{{ $rcp['total_orders'] }}</strong> pesanan</td>
                            <td><span style="color:#16a34a;font-weight:600;">{{ $rcp['completed_orders'] }}</span> selesai</td>
                            <td><span style="color:#0284c7;font-weight:600;">{{ $rcp['active_orders'] }}</span> berjalan</td>
                            <td style="font-weight:700;">{{ number_format($rcp['total_gallons'], 0, ',', '.') }} galon</td>
                            <td style="font-weight:600;">Rp {{ number_format($rcp['total_amount'], 0, ',', '.') }}</td>
                            <td style="background:#fffbeb;font-weight:800;color:#b45309;font-size:14px;">
                                Rp {{ number_format($rcp['cod_tunai_amount'], 0, ',', '.') }}
                            </td>
                            <td style="background:#f8fafc;font-weight:700;color:#1e40af;">
                                Rp {{ number_format($rcpWage, 0, ',', '.') }}
                                <div style="font-size:10px;color:#64748b;font-weight:500;">
                                    {{ $rcpDays }} hr &middot; {{ $rcpNewCust }} plg baru
                                </div>
                                @if($rcpSaved)
                                    <div style="font-size:10px;color:#16a34a;font-weight:600;">(Slip tersimpan)</div>
                                @endif
                            </td>
                            <td style="text-align:right;">
                                <div class="courier-actions-desktop">
                                    @if($selectedMonth > 0)
                                        <div style="display:inline-flex;gap:4px;align-items:center;">
                                            <button type="button"
                                                    class="btn-table-action btn-table-edit"
                                                    style="height:28px;padding:0 8px;font-size:11.5px;font-weight:700;"
                                                    onclick="openPayrollModal('{{ addslashes($rcp['courier_name']) }}', {{ $courierObj?->id ?? 'null' }}, {{ $rcp['total_gallons'] }}, {{ $rcp['completed_orders'] }}, {{ $wageRate }}, {{ $rcpSaved ? json_encode($rcpSaved) : 'null' }}, {{ $rcpDays }}, {{ $rcpNewCust }})">
                                                Atur Slip
                                            </button>
                                            @if($rcpSaved)
                                                <a href="{{ route('admin.couriers.payroll.slip', ['courier' => $rcp['courier_name'], 'month' => $selectedMonth, 'year' => $selectedYear]) }}"
                                                   target="_blank"
                                                   class="btn-table-action btn-table-blue"
                                                   style="height:28px;padding:0 8px;font-size:11.5px;font-weight:700;"
                                                   title="Cetak Slip">
                                                    Cetak
                                                </a>
                                            @endif
                                        </div>
                                    @else
                                        <span style="font-size:11.5px;color:#94a3b8;">Pilih bulan</span>
                                    @endif
                                </div>

                                <button type="button"
                                        class="courier-mob-toggle-btn"
                                        onclick="toggleCourierMobDetail('courierRekapMobDetail-{{ $loop->index }}', this)"
                                        aria-expanded="false"
                                        aria-label="Lihat detail rekap"
                                        title="Lihat detail">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <polyline points="6 9 12 15 18 9"></polyline>
                                    </svg>
                                </button>
                            </td>
                        </tr>

                        <tr id="courierRekapMobDetail-{{ $loop->index }}" class="courier-mobile-detail-row">
                            <td colspan="9" class="courier-mobile-detail-cell">
                                <div class="courier-mob-detail-grid">
                                    <div>
                                        <div class="courier-mob-detail-lbl">Total Pengantaran</div>
                                        <div class="courier-mob-detail-val">{{ $rcp['total_orders'] }} pesanan</div>
                                    </div>
                                    <div>
                                        <div class="courier-mob-detail-lbl">Selesai / Berjalan</div>
                                        <div class="courier-mob-detail-val">
                                            <span style="color:#16a34a;">{{ $rcp['completed_orders'] }} selesai</span> &middot;
                                            <span style="color:#0284c7;">{{ $rcp['active_orders'] }} jalan</span>
                                        </div>
                                    </div>
                                    <div>
                                        <div class="courier-mob-detail-lbl">Total Nilai Order</div>
                                        <div class="courier-mob-detail-val">Rp {{ number_format($rcp['total_amount'], 0, ',', '.') }}</div>
                                    </div>
                                    <div>
                                        <div class="courier-mob-detail-lbl">Hari Kerja &amp; Plg Baru</div>
                                        <div class="courier-mob-detail-val">{{ $rcpDays }} hari &middot; {{ $rcpNewCust }} plg baru</div>
                                    </div>
                                </div>
                                <div class="courier-mob-detail-actions">
                                    @if($selectedMonth > 0)
                                        <button type="button"
                                                class="btn-table-action btn-table-edit"
                                                onclick="openPayrollModal('{{ addslashes($rcp['courier_name']) }}', {{ $courierObj?->id ?? 'null' }}, {{ $rcp['total_gallons'] }}, {{ $rcp['completed_orders'] }}, {{ $wageRate }}, {{ $rcpSaved ? json_encode($rcpSaved) : 'null' }}, {{ $rcpDays }}, {{ $rcpNewCust }})">
                                            Atur Slip
                                        </button>
                                        @if($rcpSaved)
                                            <a href="{{ route('admin.couriers.payroll.slip', ['courier' => $rcp['courier_name'], 'month' => $selectedMonth, 'year' => $selectedYear]) }}"
                                               target="_blank"
                                               class="btn-table-action btn-table-blue">
                                                Cetak Slip
                                            </a>
                                        @endif
                                    @else
                                        <span style="font-size:11.5px;color:#64748b;">Pilih bulan tertentu untuk membuat slip upah.</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" style="text-align:center;padding:32px 16px;color:#64748b;">
                                Belum ada transaksi pengantaran pada periode {{ $periodHeadingLabel }}.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endif

{{-- MODAL TAMBAH STAFF / PENGANTAR --}}
@if(! $isManagerReadOnly)
<div class="courier-modal-backdrop" id="createCourierModal" onclick="if(event.target === this) closeCreateCourierModal()">
    <div class="courier-modal-box">
        <div class="courier-modal-header">
            <h3 class="courier-modal-title">Tambah Staff / Pengantar Baru</h3>
            <button type="button" class="courier-modal-close" onclick="closeCreateCourierModal()">&times;</button>
        </div>
        <form action="{{ route('admin.couriers.store') }}" method="POST">
            @csrf
            <div class="courier-modal-body">
                <div class="courier-form-group">
                    <label class="courier-form-label" for="newCourierName">Nama Lengkap *</label>
                    <input type="text" id="newCourierName" name="name" class="courier-input" style="width:100%;" required placeholder="Contoh: Dedi / Asep Kurnia">
                </div>

                <div class="courier-form-group">
                    <label class="courier-form-label" for="newCourierRole">Peran / Jabatan *</label>
                    <select id="newCourierRole" name="role_title" class="courier-input" style="width:100%;" required>
                        @foreach($roleOptions as $rKey => $rVal)
                            <option value="{{ $rKey }}">{{ $rVal }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="courier-form-group">
                    <label class="courier-form-label" for="newCourierPhone">Nomor WhatsApp / HP (Opsional)</label>
                    <input type="text" id="newCourierPhone" name="phone" class="courier-input" style="width:100%;" placeholder="Contoh: 0812-3456-7890">
                </div>

                <div class="courier-form-group">
                    <label class="courier-form-label" for="newCourierVehicle">Kendaraan Operasional (Opsional)</label>
                    <input type="text" id="newCourierVehicle" name="vehicle_info" class="courier-input" style="width:100%;" placeholder="Contoh: Motor Roda 2 / Motor Box Tossa">
                </div>

                <div class="courier-form-group">
                    <label class="courier-form-label" for="newCourierArea">Wilayah Antar Utama (Opsional)</label>
                    <input type="text" id="newCourierArea" name="assigned_area" class="courier-input" style="width:100%;" placeholder="Contoh: Dusun 1 / Sukamaju / Radius Depot">
                </div>

                <div class="courier-form-group">
                    <label class="courier-form-label" for="newCourierNotes">Catatan Tambahan (Opsional)</label>
                    <input type="text" id="newCourierNotes" name="notes" class="courier-input" style="width:100%;" placeholder="Contoh: Shift pagi / Pengantar rute timur">
                </div>

                <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:12px;">
                    <div style="font-size:12px;font-weight:700;color:#0f172a;margin-bottom:4px;">Akun Login Kurir / Staff (Otomatis Dibuat)</div>
                    <div style="font-size:11.5px;color:#64748b;line-height:1.45;margin-bottom:10px;">
                        Setiap kurir baru otomatis dibuatkan akun login supaya pesanan yang ditugaskan langsung masuk ke akun masing-masing. Kosongkan jika ingin memakai email &amp; password default (<strong>nama@toyaplus.id</strong> / <strong>staff123</strong>).
                    </div>
                    <div class="courier-form-group" style="margin-bottom:8px;">
                        <label class="courier-form-label" for="newCourierEmail">Email Login (Opsional)</label>
                        <input type="email" id="newCourierEmail" name="email" class="courier-input" style="width:100%;" placeholder="Otomatis: nama@toyaplus.id">
                    </div>
                    <div class="courier-form-group" style="margin-bottom:0;">
                        <label class="courier-form-label" for="newCourierPassword">Password Login (Opsional)</label>
                        <input type="text" id="newCourierPassword" name="password" class="courier-input" style="width:100%;" placeholder="Otomatis: staff123 (min. 6 karakter)">
                    </div>
                </div>
            </div>
            <div style="padding:14px 20px;background:#f8fafc;border-top:1px solid #eef2f6;display:flex;justify-content:flex-end;gap:8px;">
                <button type="button" class="btn-action-outline" onclick="closeCreateCourierModal()">Batal</button>
                <button type="submit" class="btn-action-primary">Simpan Staff / Pengantar</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL UBAH STAFF / PENGANTAR --}}
<div class="courier-modal-backdrop" id="editCourierModal" onclick="if(event.target === this) closeEditCourierModal()">
    <div class="courier-modal-box">
        <div class="courier-modal-header">
            <h3 class="courier-modal-title">Ubah Data Staff / Pengantar</h3>
            <button type="button" class="courier-modal-close" onclick="closeEditCourierModal()">&times;</button>
        </div>
        <form id="editCourierForm" action="" method="POST">
            @csrf
            @method('PUT')
            <div class="courier-modal-body">
                <div class="courier-form-group">
                    <label class="courier-form-label" for="editCourierName">Nama Lengkap *</label>
                    <input type="text" id="editCourierName" name="name" class="courier-input" style="width:100%;" required>
                </div>

                <div class="courier-form-group">
                    <label class="courier-form-label" for="editCourierRole">Peran / Jabatan *</label>
                    <select id="editCourierRole" name="role_title" class="courier-input" style="width:100%;" required>
                        @foreach($roleOptions as $rKey => $rVal)
                            <option value="{{ $rKey }}">{{ $rVal }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="courier-form-group">
                    <label class="courier-form-label" for="editCourierPhone">Nomor WhatsApp / HP</label>
                    <input type="text" id="editCourierPhone" name="phone" class="courier-input" style="width:100%;">
                </div>

                <div class="courier-form-group">
                    <label class="courier-form-label" for="editCourierVehicle">Kendaraan Operasional</label>
                    <input type="text" id="editCourierVehicle" name="vehicle_info" class="courier-input" style="width:100%;">
                </div>

                <div class="courier-form-group">
                    <label class="courier-form-label" for="editCourierArea">Wilayah Antar Utama</label>
                    <input type="text" id="editCourierArea" name="assigned_area" class="courier-input" style="width:100%;">
                </div>

                <div class="courier-form-group">
                    <label class="courier-form-label" for="editCourierNotes">Catatan Tambahan</label>
                    <input type="text" id="editCourierNotes" name="notes" class="courier-input" style="width:100%;">
                </div>

                <div class="courier-form-group" style="margin-bottom:0;">
                    <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-weight:600;color:#0f172a;">
                        <input type="checkbox" id="editCourierActive" name="is_active" value="1">
                        <span>Status Aktif (Tampil di pilihan penugasan &amp; form kasir)</span>
                    </label>
                </div>
            </div>
            <div style="padding:14px 20px;background:#f8fafc;border-top:1px solid #eef2f6;display:flex;justify-content:flex-end;gap:8px;">
                <button type="button" class="btn-action-outline" onclick="closeEditCourierModal()">Batal</button>
                <button type="submit" class="btn-action-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endif

{{-- MODAL PENGGAJIAN & SLIP UPAH PENGANTAR (SPESIFIK & MUDAH DIGUNAKAN) --}}
<div class="courier-modal-backdrop" id="payrollModal" onclick="if(event.target === this) closePayrollModal()">
    <div class="courier-modal-box" style="max-width:600px;">
        <div class="courier-modal-header">
            <div>
                <h3 class="courier-modal-title" id="payrollModalTitle">Penggajian Pengantar</h3>
                <div style="font-size:11.5px;color:#64748b;margin-top:2px;">
                    Periode: <strong>{{ $monthOptions[$selectedMonth] ?? $selectedMonth }} {{ $selectedYear }}</strong> &middot; <span id="payrollOrdersDisp">0 pengantaran</span>
                </div>
            </div>
            <button type="button" class="courier-modal-close" onclick="closePayrollModal()">&times;</button>
        </div>

        <form action="{{ route('admin.couriers.payroll.save') }}" method="POST" id="payrollForm">
            @csrf
            <input type="hidden" name="month" value="{{ $selectedMonth }}">
            <input type="hidden" name="year" value="{{ $selectedYear }}">
            <input type="hidden" name="courier_name" id="payrollCourierName">
            <input type="hidden" name="courier_id" id="payrollCourierId">
            <input type="hidden" name="total_orders" id="payrollOrdersInput">
            <input type="hidden" name="base_wage" id="payrollBaseWageInput">

            <div class="courier-modal-body" style="padding:16px 20px;max-height:72vh;overflow-y:auto;">
                {{-- 1. Rincian 3 Komponen Gaji Utama (Otomatis & Bisa Diedit) --}}
                <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:12px 14px;margin-bottom:14px;">
                    <div style="font-size:11.5px;font-weight:700;color:#475569;text-transform:uppercase;letter-spacing:0.3px;margin-bottom:10px;">
                        1. Komponen Upah Utama
                    </div>

                    <div style="display:flex;flex-direction:column;gap:8px;">
                        {{-- Upah Galon --}}
                        <div style="display:grid;grid-template-columns:1fr auto auto auto;gap:8px;align-items:center;">
                            <div>
                                <div style="font-size:12.5px;font-weight:600;color:#0f172a;">Upah Galon</div>
                                <div style="font-size:11px;color:#64748b;">Jumlah galon &times; tarif</div>
                            </div>
                            <input type="number" id="payrollGallonsInput" name="total_gallons" min="0" class="courier-input" style="width:72px;height:32px;font-size:12.5px;text-align:right;font-weight:700;" oninput="calculatePayrollTotal()" title="Jumlah Galon">
                            <input type="number" id="payrollRateInput" name="rate_per_gallon" min="0" step="100" class="courier-input" style="width:88px;height:32px;font-size:12.5px;text-align:right;" oninput="calculatePayrollTotal()" title="Tarif per Galon (Rp)">
                            <strong id="payrollBaseWageTxt" style="min-width:96px;text-align:right;font-size:13px;color:#0f172a;">Rp 0</strong>
                        </div>

                        {{-- Uang Harian --}}
                        <div style="display:grid;grid-template-columns:1fr auto auto auto;gap:8px;align-items:center;padding-top:8px;border-top:1px dashed #e2e8f0;">
                            <div>
                                <div style="font-size:12.5px;font-weight:600;color:#0f172a;">Uang Harian</div>
                                <div style="font-size:11px;color:#64748b;">Hari kerja &times; harian</div>
                            </div>
                            <input type="number" id="payrollDaysInput" name="working_days" min="0" max="31" class="courier-input" style="width:72px;height:32px;font-size:12.5px;text-align:right;font-weight:700;" oninput="calculatePayrollTotal()" title="Jumlah Hari Kerja">
                            <input type="number" id="payrollDailyRateInput" name="daily_rate" min="0" step="1000" class="courier-input" style="width:88px;height:32px;font-size:12.5px;text-align:right;" oninput="calculatePayrollTotal()" title="Tarif Harian (Rp)">
                            <strong id="payrollDailyWageTxt" style="min-width:96px;text-align:right;font-size:13px;color:#0f172a;">Rp 0</strong>
                        </div>

                        {{-- Fee Pelanggan Baru --}}
                        <div style="display:grid;grid-template-columns:1fr auto auto auto;gap:8px;align-items:center;padding-top:8px;border-top:1px dashed #e2e8f0;">
                            <div>
                                <div style="font-size:12.5px;font-weight:600;color:#0f172a;">Fee Pelanggan Baru</div>
                                <div style="font-size:11px;color:#64748b;">Pelanggan baru &times; fee</div>
                            </div>
                            <input type="number" id="payrollNewCustInput" name="new_customers" min="0" class="courier-input" style="width:72px;height:32px;font-size:12.5px;text-align:right;font-weight:700;" oninput="calculatePayrollTotal()" title="Jumlah Pelanggan Baru">
                            <input type="number" id="payrollNewCustRateInput" name="new_customer_rate" min="0" step="500" class="courier-input" style="width:88px;height:32px;font-size:12.5px;text-align:right;" oninput="calculatePayrollTotal()" title="Fee per Pelanggan Baru (Rp)">
                            <strong id="payrollNewCustFeeTxt" style="min-width:96px;text-align:right;font-size:13px;color:#0f172a;">Rp 0</strong>
                        </div>
                    </div>

                    <div style="display:flex;justify-content:space-between;align-items:center;padding-top:10px;margin-top:10px;border-top:1px solid #cbd5e1;">
                        <span style="font-size:12px;font-weight:700;color:#334155;">Subtotal Upah Utama</span>
                        <strong id="payrollMainSubtotalTxt" style="font-size:14px;color:#1e40af;">Rp 0</strong>
                    </div>
                </div>

                {{-- 2. Potongan Kasbon & Bonus Opsional --}}
                <div style="display:grid;grid-template-columns:1fr;gap:12px;margin-bottom:14px;">
                    {{-- Potongan Kasbon Cepat --}}
                    <div style="background:#fff5f5;border:1px solid #fecaca;border-radius:10px;padding:10px 14px;">
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;">
                            <div>
                                <label for="payrollKasbonInput" style="font-size:12.5px;font-weight:700;color:#991b1b;display:block;margin:0;">2. Potongan Kasbon (Rp)</label>
                                <span style="font-size:11px;color:#b91c1c;">Isi 0 jika tidak ada potongan kasbon bulan ini</span>
                            </div>
                            <input type="number" id="payrollKasbonInput" name="kasbon_deduction" min="0" step="1000" value="0" class="courier-input" style="width:135px;height:34px;font-size:13px;text-align:right;font-weight:700;border-color:#fca5a5;" oninput="calculatePayrollTotal()">
                        </div>

                        <div style="margin-top:8px;padding-top:8px;border-top:1px dashed #fecaca;">
                            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px;">
                                <span style="font-size:11.5px;font-weight:600;color:#991b1b;">Potongan lain (opsional)</span>
                                <button type="button" class="btn-table-action" style="height:24px;font-size:11px;padding:0 8px;background:#ffffff;color:#dc2626;border-color:#fca5a5;" onclick="addPayrollRow('deduction')">
                                    + Potongan lain
                                </button>
                            </div>
                            <div id="payrollDeductionsList" style="display:flex;flex-direction:column;gap:6px;"></div>
                        </div>
                    </div>

                    {{-- Bonus / Tambahan Lain --}}
                    <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;padding:10px 14px;">
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px;">
                            <span style="font-size:12px;font-weight:700;color:#166534;">3. Bonus / Tambahan Lain (Opsional)</span>
                            <button type="button" class="btn-table-action" style="height:24px;font-size:11px;padding:0 8px;background:#ffffff;color:#15803d;border-color:#86efac;" onclick="addPayrollRow('addition')">
                                + Tambah Bonus
                            </button>
                        </div>
                        <div id="payrollAdditionsList" style="display:flex;flex-direction:column;gap:6px;"></div>
                    </div>
                </div>

                {{-- Catatan & Opsi Catat ke Pengeluaran --}}
                <div class="courier-form-group" style="margin-bottom:10px;">
                    <label class="courier-form-label" for="payrollNotes">Catatan Slip (Opsional)</label>
                    <input type="text" id="payrollNotes" name="notes" class="courier-input" style="width:100%;font-size:12px;" placeholder="Misal: Dibayar tunai tanggal 30">
                </div>

                <label style="display:flex;align-items:center;gap:8px;font-size:12px;color:#334155;font-weight:600;margin-bottom:14px;cursor:pointer;">
                    <input type="checkbox" name="record_expense" value="1" id="payrollRecordExpense">
                    <span>Sekaligus catat ke menu Pengeluaran (Kategori: Gaji &amp; Upah Karyawan)</span>
                </label>

                {{-- Highlight Total Bersih --}}
                <div style="background:#eff6ff;border:1.5px solid #bfdbfe;border-radius:10px;padding:12px 16px;display:flex;justify-content:space-between;align-items:center;">
                    <div>
                        <div style="font-size:11.5px;font-weight:700;color:#1e40af;text-transform:uppercase;">TOTAL GAJI DITERIMA</div>
                        <div style="font-size:10.5px;color:#3b82f6;">Upah Utama + Bonus &minus; Potongan</div>
                    </div>
                    <div id="payrollNetWageTxt" style="font-size:20px;font-weight:800;color:#1d4ed8;">
                        Rp 0
                    </div>
                </div>
            </div>

            <div style="padding:14px 20px;background:#f8fafc;border-top:1px solid #eef2f6;display:flex;justify-content:space-between;align-items:center;">
                <button type="button" class="btn-action-outline" onclick="closePayrollModal()">Batal</button>
                <div style="display:flex;gap:8px;">
                    <button type="submit" class="btn-action-outline" style="border-color:#cbd5e1;color:#1e293b;background:#ffffff;">
                        Simpan Gaji
                    </button>
                    <button type="submit" name="print_redirect" value="1" class="btn-action-primary">
                        Simpan &amp; Cetak Slip
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
    function openCreateCourierModal() {
        const modal = document.getElementById('createCourierModal');
        if (modal) modal.classList.add('open');
    }

    function closeCreateCourierModal() {
        const modal = document.getElementById('createCourierModal');
        if (modal) modal.classList.remove('open');
    }

    function openEditCourierModal(btn) {
        const modal = document.getElementById('editCourierModal');
        const form = document.getElementById('editCourierForm');
        if (!modal || !form || !btn) return;

        const id = btn.getAttribute('data-id');
        form.action = "{{ url('admin/pengantar') }}/" + id;

        document.getElementById('editCourierName').value = btn.getAttribute('data-name') || '';
        document.getElementById('editCourierRole').value = btn.getAttribute('data-role') || 'Pengantar';
        document.getElementById('editCourierPhone').value = btn.getAttribute('data-phone') || '';
        document.getElementById('editCourierVehicle').value = btn.getAttribute('data-vehicle') || '';
        document.getElementById('editCourierArea').value = btn.getAttribute('data-area') || '';
        document.getElementById('editCourierNotes').value = btn.getAttribute('data-notes') || '';
        document.getElementById('editCourierActive').checked = btn.getAttribute('data-active') === '1';

        modal.classList.add('open');
    }

    function closeEditCourierModal() {
        const modal = document.getElementById('editCourierModal');
        if (modal) modal.classList.remove('open');
    }

    const defaultDailyAllowanceRate = {{ (int) ($dailyAllowanceRate ?? 10000) }};
    const defaultNewCustomerFeeRate = {{ (int) ($newCustomerFeeRate ?? 2000) }};

    function openPayrollModal(courierName, courierId, totalGallons, totalOrders, ratePerGallon, savedPayroll, workingDays = 0, newCustomers = 0) {
        const modal = document.getElementById('payrollModal');
        if (!modal) return;

        document.getElementById('payrollModalTitle').innerText = 'Penggajian: ' + courierName;
        document.getElementById('payrollCourierName').value = courierName;
        document.getElementById('payrollCourierId').value = courierId || '';
        document.getElementById('payrollOrdersInput').value = totalOrders || 0;
        document.getElementById('payrollOrdersDisp').innerText = (totalOrders || 0) + ' pengantaran selesai';
        document.getElementById('payrollGallonsInput').value = (savedPayroll && savedPayroll.total_gallons !== undefined) ? savedPayroll.total_gallons : (totalGallons || 0);
        document.getElementById('payrollRateInput').value = (savedPayroll && savedPayroll.rate_per_gallon !== undefined) ? savedPayroll.rate_per_gallon : (ratePerGallon || 1000);

        document.getElementById('payrollDaysInput').value = parseInt(workingDays || 0, 10);
        document.getElementById('payrollDailyRateInput').value = defaultDailyAllowanceRate;
        document.getElementById('payrollNewCustInput').value = parseInt(newCustomers || 0, 10);
        document.getElementById('payrollNewCustRateInput').value = defaultNewCustomerFeeRate;
        document.getElementById('payrollKasbonInput').value = 0;

        const recExp = document.getElementById('payrollRecordExpense');
        if (recExp) recExp.checked = false;

        document.getElementById('payrollNotes').value = (savedPayroll && savedPayroll.notes) ? savedPayroll.notes : '';

        // Pisahkan tambahan tersimpan (Uang Harian & Fee Pelanggan Baru masuk ke field spesifik, sisanya ke Bonus)
        const addList = document.getElementById('payrollAdditionsList');
        addList.innerHTML = '';
        if (savedPayroll && savedPayroll.additions && savedPayroll.additions.length > 0) {
            savedPayroll.additions.forEach(item => {
                const t = (item.title || '').toString();
                const tl = t.toLowerCase();
                if (tl.startsWith('uang harian')) {
                    const m = t.match(/(\d+)\s*hari/i);
                    if (m) document.getElementById('payrollDaysInput').value = parseInt(m[1], 10);
                } else if (tl.startsWith('fee pelanggan baru')) {
                    const m = t.match(/(\d+)\s*pelanggan/i);
                    if (m) document.getElementById('payrollNewCustInput').value = parseInt(m[1], 10);
                } else {
                    addPayrollRow('addition', t, item.amount || 0);
                }
            });
        }

        // Pisahkan Potongan Kasbon ke input khusus, sisanya ke potongan lain
        const dedList = document.getElementById('payrollDeductionsList');
        dedList.innerHTML = '';
        if (savedPayroll && savedPayroll.deductions && savedPayroll.deductions.length > 0) {
            savedPayroll.deductions.forEach(item => {
                const t = (item.title || '').toString();
                if (t.toLowerCase() === 'potongan kasbon') {
                    document.getElementById('payrollKasbonInput').value = parseInt(item.amount || 0, 10);
                } else {
                    addPayrollRow('deduction', t, item.amount || 0);
                }
            });
        }

        calculatePayrollTotal();
        modal.classList.add('open');
    }

    function closePayrollModal() {
        const modal = document.getElementById('payrollModal');
        if (modal) modal.classList.remove('open');
    }

    function addPayrollRow(type, title = '', amount = '') {
        const list = document.getElementById(type === 'addition' ? 'payrollAdditionsList' : 'payrollDeductionsList');
        if (!list) return;

        const prefix = type === 'addition' ? 'addition' : 'deduction';
        const placeholderTitle = type === 'addition' ? 'Nama bonus (misal: Bonus Rajin / Uang Bensin)' : 'Nama potongan (misal: Galon Pecah)';

        const row = document.createElement('div');
        row.style.cssText = 'display:flex;gap:8px;align-items:center;';
        row.innerHTML = `
            <input type="text" name="${prefix}_titles[]" value="${title ? title.toString().replace(/"/g, '&quot;') : ''}" placeholder="${placeholderTitle}" class="courier-input" style="flex:1;height:32px;font-size:12px;" required>
            <input type="number" name="${prefix}_amounts[]" value="${amount !== '' ? amount : ''}" min="0" step="500" placeholder="Rp" class="courier-input ${prefix}-amount-input" style="width:120px;height:32px;font-size:12px;text-align:right;font-weight:600;" oninput="calculatePayrollTotal()" required>
            <button type="button" class="btn-table-action btn-table-delete" style="height:32px;width:32px;padding:0;font-size:16px;line-height:1;border-color:#fca5a5;color:#dc2626;" onclick="removePayrollRow(this)" title="Hapus baris">&times;</button>
        `;
        list.appendChild(row);
        calculatePayrollTotal();
    }

    function removePayrollRow(btn) {
        if (btn && btn.parentElement) {
            btn.parentElement.remove();
            calculatePayrollTotal();
        }
    }

    function calculatePayrollTotal() {
        const gallons = parseInt(document.getElementById('payrollGallonsInput').value) || 0;
        const rate = parseInt(document.getElementById('payrollRateInput').value) || 0;
        const baseWage = gallons * rate;

        const days = parseInt(document.getElementById('payrollDaysInput').value) || 0;
        const dailyRate = parseInt(document.getElementById('payrollDailyRateInput').value) || 0;
        const dailyWage = days * dailyRate;

        const newCust = parseInt(document.getElementById('payrollNewCustInput').value) || 0;
        const newCustRate = parseInt(document.getElementById('payrollNewCustRateInput').value) || 0;
        const newCustFee = newCust * newCustRate;

        const mainSubtotal = baseWage + dailyWage + newCustFee;

        document.getElementById('payrollBaseWageInput').value = baseWage;
        document.getElementById('payrollBaseWageTxt').innerText = 'Rp ' + baseWage.toLocaleString('id-ID');
        document.getElementById('payrollDailyWageTxt').innerText = 'Rp ' + dailyWage.toLocaleString('id-ID');
        document.getElementById('payrollNewCustFeeTxt').innerText = 'Rp ' + newCustFee.toLocaleString('id-ID');
        document.getElementById('payrollMainSubtotalTxt').innerText = 'Rp ' + mainSubtotal.toLocaleString('id-ID');

        let extraAdditions = 0;
        document.querySelectorAll('.addition-amount-input').forEach(inp => {
            extraAdditions += (parseInt(inp.value) || 0);
        });

        let totalDeductions = parseInt(document.getElementById('payrollKasbonInput').value) || 0;
        document.querySelectorAll('.deduction-amount-input').forEach(inp => {
            totalDeductions += (parseInt(inp.value) || 0);
        });

        const netWage = Math.max(0, mainSubtotal + extraAdditions - totalDeductions);
        document.getElementById('payrollNetWageTxt').innerText = 'Rp ' + netWage.toLocaleString('id-ID');
    }

    function toggleCourierMobDetail(rowId, btn) {
        const detailRow = document.getElementById(rowId);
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

