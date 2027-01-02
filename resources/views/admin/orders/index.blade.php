@extends('admin.layout')

@section('title', 'Pesanan')

@section('content')
@php
    $isManagerReadOnly = auth()->user() && method_exists(auth()->user(), 'isManager') && auth()->user()->isManager();
    $isStaffUser = auth()->user() && method_exists(auth()->user(), 'isStaff') && auth()->user()->isStaff();
    $canCreateOrder = auth()->user() && method_exists(auth()->user(), 'canCreateOrder') ? auth()->user()->canCreateOrder() : ! $isManagerReadOnly;
    $canEditOrder = auth()->user() && method_exists(auth()->user(), 'canEditOrder') ? auth()->user()->canEditOrder() : ! $isManagerReadOnly;
    $canDeleteOrder = auth()->user() && method_exists(auth()->user(), 'canDeleteOrder') ? auth()->user()->canDeleteOrder() : (auth()->user()?->isAdmin() ?? false);
    $activeStatus = (string) request('status', '');
    $keepParams = array_filter([
        'q' => request('q'),
        'price' => request('price'),
        'payment_method' => request('payment_method'),
        'month' => $selectedMonth,
        'year' => $selectedYear,
        'date_from' => $dateFrom ?? request('date_from'),
        'date_to' => $dateTo ?? request('date_to'),
    ], fn ($v) => $v !== null && $v !== '');
@endphp

<style>
    /* Pastikan halaman pesanan memiliki ruang lebar penuh yang nyaman tanpa scroll horizontal */
    @media (min-width: 901px) {
        .admin-main {
            padding-left: 18px !important;
            padding-right: 18px !important;
        }
    }

    /* Gaya Halaman Pesanan Bersih & Minimalis Selaras Mockup Referensi */
    .ord-page-header {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 16px;
    }
    .ord-heading {
        font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
        font-size: 22px;
        font-weight: 700;
        color: #0f172a;
        letter-spacing: -0.4px;
        line-height: 1.25;
        margin: 0;
    }
    .ord-subtitle {
        font-size: 13px;
        color: #64748b;
        margin-top: 4px;
    }
    .ord-add-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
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
        box-shadow: 0 1px 2px rgba(29, 111, 232, 0.2);
        transition: background 0.15s ease, border-color 0.15s ease, color 0.15s ease;
        white-space: nowrap;
    }
    .ord-add-btn:hover {
        background: #1558c0;
    }
    .ord-add-btn-green {
        background: #059669;
        border-color: #059669;
        box-shadow: 0 1px 2px rgba(5, 150, 105, 0.2);
    }
    .ord-add-btn-green:hover {
        background: #047857;
        border-color: #047857;
    }
    .ord-add-btn-outline {
        background: #ffffff;
        color: #1d6fe8;
        border-color: #cbd5e1;
        box-shadow: none;
    }
    .ord-add-btn-outline:hover {
        background: #eff6ff;
        border-color: #93c5fd;
        color: #1558c0;
    }

    /* Bar Pencarian & Cara Bayar (Sticky di atas saat scroll, baik web maupun mobile) */
    .ord-filter-bar {
        position: sticky;
        top: 0;
        z-index: 35;
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 10px 0 10px 0;
        margin-bottom: 12px;
        flex-wrap: wrap;
        background: rgba(248, 250, 252, 0.96);
        backdrop-filter: blur(6px);
        -webkit-backdrop-filter: blur(6px);
        border-bottom: 1px solid #e2e8f0;
    }
    .ord-search-input {
        flex: 1;
        min-width: 220px;
        height: 40px;
        padding: 0 14px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 9px;
        font-family: inherit;
        font-size: 13px;
        color: #0f172a;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .ord-search-input::placeholder {
        color: #94a3b8;
    }
    .ord-search-input:focus {
        outline: none;
        border-color: #1d6fe8;
        box-shadow: 0 0 0 3px rgba(29, 111, 232, 0.1);
    }
    .ord-pay-select {
        min-width: 145px;
        height: 40px;
        padding: 0 12px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 9px;
        font-family: inherit;
        font-size: 13px;
        font-weight: 500;
        color: #0f172a;
        cursor: pointer;
    }
    .ord-pay-select:focus {
        outline: none;
        border-color: #1d6fe8;
    }

    /* Ringkasan KPI Pesanan (mengikuti filter aktif) */
    .ord-summary-grid {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 10px;
        margin-bottom: 14px;
    }
    .ord-summary-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 12px 14px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
    }
    .ord-summary-card.accent-blue {
        border-left: 3px solid #1d6fe8;
    }
    .ord-summary-card.accent-green {
        border-left: 3px solid #16a34a;
    }
    .ord-summary-card.accent-red {
        border-left: 3px solid #dc2626;
    }
    .ord-summary-label {
        font-size: 11.5px;
        font-weight: 600;
        color: #64748b;
        margin-bottom: 4px;
    }
    .ord-summary-val {
        font-size: 19px;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.2;
        letter-spacing: -0.02em;
    }
    .ord-summary-sub {
        font-size: 11px;
        color: #64748b;
        margin-top: 3px;
    }
    @media (max-width: 960px) {
        .ord-summary-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
        }
    }
    .ord-mob-toggle-btn,
    .ord-mobile-detail-row {
        display: none;
    }
    @media (max-width: 768px) {
        .ord-page-header {
            gap: 10px;
            margin-bottom: 12px;
        }
        .ord-add-btn {
            height: 34px;
            padding: 0 11px;
            font-size: 12px;
        }
        .ord-summary-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
            gap: 8px;
            margin-bottom: 12px;
        }
        .ord-summary-card {
            padding: 10px 12px;
        }
        .ord-summary-label {
            font-size: 11px;
        }
        .ord-summary-val {
            font-size: 16px;
        }
        .ord-summary-sub {
            font-size: 10.5px;
        }

        /* Bar filter rapi 2 kolom seperti tata letak mobile */
        .ord-filter-bar {
            display: grid !important;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
            margin-bottom: 10px;
        }
        .ord-filter-bar > .ord-search-wrap {
            grid-column: 1 / -1;
            min-width: 0 !important;
            width: 100%;
        }
        .ord-filter-bar > .ord-date-range-wrap {
            grid-column: 1 / -1;
            width: 100%;
            height: auto !important;
            min-height: 38px;
            padding: 6px 10px !important;
            flex-wrap: wrap;
            justify-content: space-between;
        }
        .ord-pay-select {
            width: 100%;
            min-width: 0 !important;
            height: 38px;
            font-size: 12px;
            padding: 0 10px;
        }
        .ord-pills-row {
            gap: 6px;
            margin-bottom: 12px;
        }
        .ord-pill {
            padding: 5px 11px;
            font-size: 11.5px;
        }

        /* Tabel Pesanan 1-Baris Ringkas + Expand Detail (v) di Mobile (≤768px); di laptop (>768px) tetap tampil penuh 10 kolom */
        .ord-table-card .table-responsive {
            overflow-x: visible !important;
        }
        table.ord-table {
            width: 100% !important;
            table-layout: fixed;
        }
        table.ord-table thead th:nth-child(2),
        table.ord-table thead th:nth-child(3),
        table.ord-table thead th:nth-child(6),
        table.ord-table thead th:nth-child(7),
        table.ord-table tbody tr.ord-data-row > td:nth-child(2),
        table.ord-table tbody tr.ord-data-row > td:nth-child(3),
        table.ord-table tbody tr.ord-data-row > td:nth-child(6),
        table.ord-table tbody tr.ord-data-row > td:nth-child(7) {
            display: none !important;
        }
        table.ord-table thead th {
            padding: 8px 3px !important;
            font-size: 10.5px;
            width: auto !important;
            min-width: 0 !important;
        }
        table.ord-table thead th:nth-child(10) {
            text-align: center !important;
            font-size: 0 !important;
        }
        table.ord-table tbody tr.ord-data-row > td {
            padding: 9px 3px !important;
            font-size: 11px !important;
            width: auto !important;
            min-width: 0 !important;
            max-width: none !important;
            white-space: normal !important;
            word-break: break-word;
            vertical-align: middle;
        }
        table.ord-table thead th:nth-child(1),
        table.ord-table tbody tr.ord-data-row > td:nth-child(1) { width: 8% !important; text-align: center !important; }
        table.ord-table thead th:nth-child(4),
        table.ord-table tbody tr.ord-data-row > td:nth-child(4) { width: 26% !important; }
        table.ord-table thead th:nth-child(5),
        table.ord-table tbody tr.ord-data-row > td:nth-child(5) { width: 21% !important; }
        table.ord-table thead th:nth-child(8),
        table.ord-table tbody tr.ord-data-row > td:nth-child(8) { width: 18% !important; }
        table.ord-table thead th:nth-child(9),
        table.ord-table tbody tr.ord-data-row > td:nth-child(9) { width: 17% !important; }
        table.ord-table thead th:nth-child(10),
        table.ord-table tbody tr.ord-data-row > td:nth-child(10) { width: 10% !important; text-align: center !important; }

        /* Di baris utama HP, sembunyikan deretan tombol aksi dan tampilkan tombol panah expand (v) */
        table.ord-table tbody tr.ord-data-row > td:nth-child(10) .ord-actions-wrap {
            display: none !important;
        }
        .ord-mob-toggle-btn {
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
        .ord-mob-toggle-btn svg {
            transition: transform 0.2s ease;
        }
        .ord-mob-toggle-btn.is-open {
            background: #eff6ff;
            border-color: #93c5fd;
            color: #1d6fe8;
        }
        .ord-mob-toggle-btn.is-open svg {
            transform: rotate(180deg);
        }
        .ord-mobile-detail-row.is-open {
            display: table-row !important;
        }
        .ord-mobile-detail-cell {
            background: #f8fafc;
            padding: 10px 12px !important;
            border-bottom: 1px solid #e2e8f0;
        }
        .ord-mob-detail-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px 12px;
            margin-bottom: 10px;
            font-size: 11.5px;
        }
        .ord-mob-detail-lbl {
            font-size: 10px;
            font-weight: 600;
            color: #64748b;
            margin-bottom: 2px;
        }
        .ord-mob-detail-val {
            font-weight: 600;
            color: #0f172a;
            word-break: break-word;
        }
        .ord-mob-detail-actions {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
            padding-top: 8px;
            border-top: 1px dashed #cbd5e1;
        }
    }

    /* Pill Filter Status */
    .ord-pills-row {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
        margin-bottom: 16px;
    }
    .ord-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 7px 14px;
        border-radius: 999px;
        font-size: 12.5px;
        font-weight: 500;
        color: #475569;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        transition: all 0.15s ease;
        white-space: nowrap;
    }
    .ord-pill:hover {
        background: #f8fafc;
        color: #0f172a;
        border-color: #cbd5e1;
    }
    .ord-pill.active {
        background: #eff6ff;
        border-color: #60a5fa;
        color: #1d6fe8;
        font-weight: 600;
    }

    /* Kartu Tabel Bersih & Rapi - Pas Layar Tanpa Geser Kanan */
    .ord-table-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.02);
        overflow: hidden;
    }
    table.ord-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 12px;
        table-layout: auto;
    }
    table.ord-table thead th {
        text-align: left;
        padding: 9px 7px;
        background: #f8fafc;
        border-bottom: 1px solid #eef2f6;
        font-size: 11px;
        font-weight: 600;
        color: #64748b;
        white-space: nowrap;
        letter-spacing: 0.2px;
    }
    table.ord-table tbody td {
        padding: 8px 7px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
        color: #334155;
        font-size: 12px;
    }
    table.ord-table tbody tr:last-child td {
        border-bottom: none;
    }
    table.ord-table tbody tr.ord-data-row:hover td {
        background: #f8fafc;
    }
    .ord-num-link {
        color: #1e293b;
        font-weight: 600;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 11.5px;
        text-decoration: none;
        transition: color 0.15s ease;
        white-space: nowrap;
    }
    .ord-num-link:hover {
        color: #1d6fe8;
        text-decoration: underline;
    }
    .ord-status-pill {
        display: inline-flex;
        align-items: center;
        padding: 2px 7px;
        border-radius: 999px;
        font-size: 10.5px;
        font-weight: 600;
        white-space: nowrap;
    }

    /* Tombol Tindakan Baris - Selalu Sejajar ke Samping (Horizontal) */
    .ord-actions-wrap {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        flex-wrap: nowrap;
        white-space: nowrap;
    }
    .ord-btn-advance {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 25px;
        height: 25px;
        padding: 0;
        background: #1d6fe8;
        color: #ffffff;
        border: 1px solid #1d6fe8;
        border-radius: 5px;
        font-family: inherit;
        cursor: pointer;
        white-space: nowrap;
        transition: all 0.15s ease;
        flex-shrink: 0;
    }
    .ord-btn-advance svg {
        width: 12px;
        height: 12px;
    }
    .ord-btn-advance:hover:not(:disabled) {
        transform: translateY(-1px);
        filter: brightness(0.92);
    }
    .ord-btn-advance-diproses {
        background: #0284c7;
        border-color: #0284c7;
    }
    .ord-btn-advance-dikirim {
        background: #1d6fe8;
        border-color: #1d6fe8;
    }
    .ord-btn-advance-selesai {
        background: #16a34a;
        border-color: #16a34a;
    }
    .ord-btn-edit {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 4px 8px;
        background: #ffffff;
        color: #334155;
        border: 1px solid #cbd5e1;
        border-radius: 5px;
        font-family: inherit;
        font-size: 11px;
        font-weight: 500;
        cursor: pointer;
        white-space: nowrap;
        transition: all 0.15s ease;
    }
    .ord-btn-edit:hover {
        background: #f8fafc;
        border-color: #94a3b8;
    }
    .ord-btn-detail {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 4px 8px;
        background: #eff6ff;
        color: #1d4ed8;
        border: 1px solid #bfdbfe;
        border-radius: 5px;
        font-family: inherit;
        font-size: 11px;
        font-weight: 600;
        text-decoration: none;
        cursor: pointer;
        white-space: nowrap;
        transition: all 0.15s ease;
    }
    .ord-btn-detail:hover {
        background: #dbeafe;
        border-color: #93c5fd;
    }
    .ord-btn-icon-detail {
        color: #1d6fe8;
        border-color: #bfdbfe;
        background: #eff6ff;
    }
    .ord-btn-icon-detail:hover {
        background: #dbeafe;
        color: #1e40af;
        border-color: #93c5fd;
    }
    .ord-btn-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 25px;
        height: 25px;
        padding: 0;
        border-radius: 5px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #475569;
        cursor: pointer;
        transition: all 0.15s ease;
        flex-shrink: 0;
    }
    .ord-btn-icon svg {
        width: 12px;
        height: 12px;
    }
    .ord-btn-icon:hover {
        background: #f8fafc;
        color: #0f172a;
        border-color: #94a3b8;
    }
    .ord-btn-icon-edit:hover {
        background: #eff6ff;
        color: #1d4ed8;
        border-color: #93c5fd;
    }
    .ord-btn-icon-delete {
        color: #dc2626;
        border-color: #fca5a5;
    }
    .ord-btn-icon-delete:hover {
        background: #fef2f2;
        color: #b91c1c;
        border-color: #f87171;
    }
    .ord-btn-receipt {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 25px;
        height: 25px;
        padding: 0;
        background: #ffffff;
        color: #334155;
        border: 1px solid #cbd5e1;
        border-radius: 5px;
        font-family: inherit;
        font-size: 11px;
        font-weight: 600;
        cursor: pointer;
        white-space: nowrap;
        transition: all 0.15s ease;
        flex-shrink: 0;
    }
    .ord-btn-receipt svg {
        width: 12px;
        height: 12px;
    }
    .ord-btn-receipt:hover {
        background: #f1f5f9;
        border-color: #94a3b8;
        color: #0f172a;
    }
    .ord-btn-pay {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        height: 25px;
        padding: 0 7px;
        background: #ecfdf5;
        color: #047857;
        border: 1px solid #a7f3d0;
        border-radius: 5px;
        font-family: inherit;
        font-size: 11px;
        font-weight: 700;
        cursor: pointer;
        white-space: nowrap;
        transition: all 0.15s ease;
        flex-shrink: 0;
    }
    .ord-btn-pay:hover {
        background: #d1fae5;
        border-color: #6ee7b7;
        color: #065f46;
    }
    .ord-btn-wa {
        display: inline-flex;
        align-items: center;
        gap: 3px;
        height: 25px;
        padding: 0 7px;
        background: #ecfdf5;
        color: #047857;
        border: 1px solid #a7f3d0;
        border-radius: 5px;
        font-family: inherit;
        font-size: 11px;
        font-weight: 700;
        text-decoration: none;
        white-space: nowrap;
        transition: all 0.15s ease;
        flex-shrink: 0;
    }
    .ord-btn-wa svg {
        width: 12px;
        height: 12px;
    }
    .ord-btn-wa:hover {
        background: #d1fae5;
        border-color: #6ee7b7;
        color: #065f46;
    }

    /* Incoming Orders Card (Notifikasi Pesanan Masuk) */
    .incoming-orders-card {
        background: #ffffff;
        border: 2px solid #0077cc;
        border-radius: 14px;
        padding: 18px 22px;
        margin-bottom: 22px;
        box-shadow: 0 4px 18px rgba(0, 119, 204, 0.08);
    }
    .incoming-orders-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 12px;
        padding-bottom: 10px;
        border-bottom: 1px solid #f1f5f9;
    }
    .incoming-pulse-dot {
        width: 10px;
        height: 10px;
        border-radius: 50%;
        background: #0284c7;
        box-shadow: 0 0 0 0 rgba(2, 132, 199, 0.7);
        animation: pulseIncoming 1.8s infinite;
        display: inline-block;
    }
    @keyframes pulseIncoming {
        0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(2, 132, 199, 0.7); }
        70% { transform: scale(1); box-shadow: 0 0 0 8px rgba(2, 132, 199, 0); }
        100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(2, 132, 199, 0); }
    }
    .incoming-order-row.has-divider {
        margin-top: 14px;
        padding-top: 14px;
        border-top: 1px solid #f1f5f9;
    }
    .incoming-btn-terima {
        background: #0077cc;
        color: #ffffff;
        border: none;
        border-radius: 8px;
        padding: 7px 22px;
        font-family: inherit;
        font-size: 13.5px;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .incoming-btn-terima:hover {
        background: #005fa3;
        transform: translateY(-1px);
    }
    .incoming-btn-tolak {
        background: #ffffff;
        color: #dc2626;
        border: 1.5px solid #f87171;
        border-radius: 8px;
        padding: 6px 20px;
        font-family: inherit;
        font-size: 13.5px;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .incoming-btn-tolak:hover {
        background: #fef2f2;
        border-color: #ef4444;
        color: #b91c1c;
        transform: translateY(-1px);
    }

    /* Thermal & Modern Receipt Modal Styling */
    .nota-receipt-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 22px 24px;
        max-width: 380px;
        margin: 0 auto;
        font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
        color: #0f172a;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.06);
        font-size: 13.5px;
        line-height: 1.5;
    }
    .nota-receipt-divider {
        border: none;
        border-top: 1px dashed #cbd5e1;
        margin: 12px 0;
    }
    .btn-nota-action {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        height: 38px;
        padding: 0 16px;
        border-radius: 6px;
        font-size: 13px;
        font-weight: 500;
        text-decoration: none;
        cursor: pointer;
        transition: all 0.15s ease;
        white-space: nowrap;
        border: 1px solid transparent;
        font-family: inherit;
        box-sizing: border-box;
    }
    .btn-nota-primary {
        background: #0077cc;
        color: #ffffff;
        border-color: #0077cc;
        font-weight: 600;
    }
    .btn-nota-primary:hover {
        background: #0066b3;
        border-color: #0066b3;
        color: #ffffff;
    }
    .btn-nota-chat {
        background: #ffffff;
        color: #0077cc;
        border-color: #cbd5e1;
        font-weight: 500;
    }
    .btn-nota-chat:hover {
        background: #f8fafc;
        border-color: #94a3b8;
        color: #005fa3;
    }
    .btn-nota-outline {
        background: #ffffff;
        color: #0f172a;
        border-color: #cbd5e1;
        font-weight: 500;
    }
    .btn-nota-outline:hover {
        background: #f8fafc;
        border-color: #94a3b8;
        color: #0f172a;
    }
    .ord-thermal-paper {
        background: #ffffff;
        border: 1px dashed #cbd5e1;
        border-radius: 8px;
        padding: 18px 20px;
        max-width: 320px;
        margin: 0 auto;
        font-family: 'Courier New', Courier, monospace;
        color: #0f172a;
        box-shadow: 0 2px 6px rgba(0,0,0,0.04);
        font-size: 12.5px;
        line-height: 1.45;
    }
    .ord-thermal-center {
        text-align: center;
    }
    .ord-thermal-brand {
        font-weight: 800;
        font-size: 15px;
        letter-spacing: 0.5px;
    }
    .ord-thermal-subbrand {
        font-size: 12px;
        color: #334155;
        margin-bottom: 4px;
    }
    .ord-thermal-divider {
        border-top: 1px dashed #94a3b8;
        margin: 8px 0;
    }
    .ord-thermal-row {
        display: flex;
        justify-content: space-between;
        gap: 10px;
    }
    .ord-thermal-bold {
        font-weight: 800;
    }
    .btn-nota-wa {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 9px 16px;
        background: #ffffff;
        color: #15803d;
        border: 1px solid #86efac;
        border-radius: 8px;
        font-weight: 600;
        font-size: 13px;
        text-decoration: none;
        transition: all 0.15s ease;
    }
    .btn-nota-wa:hover {
        background: #f0fdf4;
        border-color: #22c55e;
    }
    .ord-modal-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.45);
        backdrop-filter: blur(2px);
        z-index: 130;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 16px;
    }
    .sr-only {
        position: absolute;
        width: 1px;
        height: 1px;
        padding: 0;
        margin: -1px;
        overflow: hidden;
        clip: rect(0, 0, 0, 0);
        white-space: nowrap;
        border-width: 0;
    }
    .ord-btn-delete {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 6px 12px;
        background: #ffffff;
        color: #dc2626;
        border: 1px solid #fca5a5;
        border-radius: 7px;
        font-family: inherit;
        font-size: 12px;
        font-weight: 500;
        cursor: pointer;
        white-space: nowrap;
        transition: all 0.15s ease;
    }
    .ord-btn-delete:hover {
        background: #fef2f2;
        border-color: #f87171;
    }

    /* Pop-up Modal Pesanan Baru Compact & Rapi */
    .qck-modal-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.48);
        backdrop-filter: blur(2px);
        z-index: 1200;
        align-items: center;
        justify-content: center;
        padding: 16px;
    }
    .qck-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 18px 20px;
        margin: 0;
        width: 100%;
        max-width: 560px;
        max-height: 90vh;
        overflow-y: auto;
        box-shadow: 0 20px 45px rgba(15, 23, 42, 0.22);
    }
    .qck-status-top {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 8px 10px;
        margin-bottom: 12px;
    }
    .qck-main-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 10px;
        align-items: start;
    }
    .qck-col {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    .qck-col .qck-field {
        margin-bottom: 0;
    }
    .qck-date-qty-row {
        display: grid;
        grid-template-columns: minmax(0, 1.55fr) minmax(0, 1fr);
        gap: 10px;
        align-items: end;
    }
    .qck-bottom-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        margin-top: 14px;
        padding-top: 12px;
        border-top: 1px solid #e2e8f0;
    }
    @media (max-width: 900px) {
        .qck-main-grid,
        .qck-date-qty-row {
            grid-template-columns: 1fr;
            gap: 10px;
        }
    }
    .qck-title {
        font-size: 15px;
        font-weight: 700;
        color: #0f172a;
        margin: 0 0 10px 0;
    }
    .qck-label {
        display: block;
        font-size: 11.5px;
        font-weight: 600;
        color: #475569;
        margin-bottom: 4px;
    }
    .qck-seg-2 {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 8px;
        margin-bottom: 10px;
    }
    .qck-seg-3 {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 8px;
    }
    .qck-seg-4 {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 8px;
    }
    .qck-seg-5 {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 8px;
    }
    .qck-seg-couriers {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
    }
    .qck-seg-couriers .qck-pill-btn {
        flex: 1 1 140px;
        min-width: 120px;
    }
    .qck-pill-btn {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        height: 33px;
        padding: 0 10px;
        border: 1px solid #cbd5e1;
        border-radius: 7px;
        background: #ffffff;
        color: #0f172a;
        font-family: inherit;
        font-size: 12px;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.14s ease;
        user-select: none;
    }
    .qck-pill-btn:hover {
        border-color: #94a3b8;
        background: #f8fafc;
    }
    .qck-pill-btn.active {
        background: #eef6ff;
        border-color: #1a6ee8;
        color: #1558c0;
        font-weight: 600;
    }
    .qck-price-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-bottom: 4px;
        flex-wrap: wrap;
    }
    .qck-more-toggle {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 2px 8px;
        border: 1px solid #cbd5e1;
        border-radius: 999px;
        background: #f8fafc;
        color: #475569;
        font-family: inherit;
        font-size: 11px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.14s ease;
    }
    .qck-more-toggle:hover {
        background: #eef6ff;
        border-color: #93c5fd;
        color: #1558c0;
    }
    .qck-more-toggle.open {
        background: #eef6ff;
        border-color: #1a6ee8;
        color: #1558c0;
    }
    .qck-more-chevron {
        transition: transform 0.16s ease;
    }
    .qck-more-toggle.open .qck-more-chevron {
        transform: rotate(180deg);
    }
    .qck-price-btn {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        justify-content: center;
        gap: 1px;
        height: auto;
        min-height: 40px;
        padding: 5px 9px;
        text-align: left;
    }
    .qck-price-main {
        font-size: 12px;
        font-weight: 700;
        line-height: 1.2;
        color: inherit;
    }
    .qck-price-sub {
        font-size: 10px;
        font-weight: 500;
        line-height: 1.2;
        color: #64748b;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 100%;
    }
    .qck-pill-btn.active .qck-price-sub {
        color: #1d4ed8;
        opacity: 0.9;
    }
    .qck-field {
        margin-bottom: 10px;
    }
    .qck-input {
        width: 100%;
        height: 33px;
        padding: 0 10px;
        border: 1px solid #cbd5e1;
        border-radius: 7px;
        font-family: inherit;
        font-size: 12.5px;
        color: #0f172a;
        background: #ffffff;
        outline: none;
        box-sizing: border-box;
    }
    .qck-input:focus {
        border-color: #1a6ee8;
        box-shadow: 0 0 0 2px rgba(26, 110, 232, 0.12);
    }
    .qck-cust-list {
        display: flex;
        flex-direction: column;
        gap: 6px;
        max-height: 250px;
        overflow-y: auto;
        margin-bottom: 10px;
    }
    .qck-cust-item {
        width: 100%;
        text-align: left;
        padding: 8px 12px;
        border: 1px solid #e2e8f0;
        border-radius: 7px;
        background: #ffffff;
        cursor: pointer;
        font-family: inherit;
        transition: all 0.14s ease;
    }
    .qck-cust-item:hover {
        border-color: #94a3b8;
        background: #f8fafc;
    }
    .qck-cust-item.active {
        border-color: #1a6ee8;
        background: #eef6ff;
    }
    .qck-cust-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
        margin-bottom: 2px;
    }
    .qck-cust-name {
        font-size: 12.5px;
        font-weight: 700;
        color: #0f172a;
    }
    .qck-cust-id {
        display: inline-flex;
        align-items: center;
        padding: 1px 6px;
        border-radius: 999px;
        background: #f1f5f9;
        color: #334155;
        font-size: 10.5px;
        font-weight: 600;
        letter-spacing: 0.01em;
        border: 1px solid #e2e8f0;
    }
    .qck-cust-meta {
        font-size: 11.5px;
        color: #64748b;
    }
    .qck-cust-debt {
        color: #b45309;
        font-weight: 600;
    }
    .qck-date-row {
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .qck-date-btn {
        height: 33px;
        padding: 0 12px;
        border: 1px solid #cbd5e1;
        border-radius: 7px;
        background: #ffffff;
        color: #0f172a;
        font-family: inherit;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        white-space: nowrap;
    }
    .qck-date-btn.active {
        background: #eef6ff;
        border-color: #1a6ee8;
        color: #1558c0;
    }
    .qck-stepper {
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .qck-step-btn {
        width: 33px;
        height: 33px;
        border: 1px solid #cbd5e1;
        border-radius: 7px;
        background: #ffffff;
        color: #0f172a;
        font-size: 15px;
        font-weight: 600;
        cursor: pointer;
    }
    .qck-step-btn:hover {
        background: #f8fafc;
    }
    .qck-step-val {
        width: 54px;
        height: 33px;
        border: 1px solid #cbd5e1;
        border-radius: 7px;
        text-align: center;
        font-family: inherit;
        font-size: 13.5px;
        font-weight: 700;
        color: #0f172a;
        background: #ffffff;
    }
    .qck-total-line {
        font-size: 14.5px;
        font-weight: 700;
        color: #0f172a;
        margin: 10px 0 10px 0;
    }
    .qck-footer {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .qck-pill-btn.status-selesai.active {
        background: #ecfdf5;
        border-color: #10b981;
        color: #047857;
        font-weight: 600;
    }
    .qck-btn-save {
        height: 34px;
        padding: 0 16px;
        border: none;
        border-radius: 7px;
        background: #1a6ee8;
        color: #ffffff;
        font-family: inherit;
        font-size: 12.5px;
        font-weight: 600;
        cursor: pointer;
        transition: background 0.14s ease;
    }
    .qck-btn-save:hover {
        background: #1558c0;
    }
    .qck-btn-save.is-completed {
        background: #059669;
    }
    .qck-btn-save.is-completed:hover {
        background: #047857;
    }
    .qck-btn-cancel {
        height: 34px;
        padding: 0 14px;
        border: 1px solid #cbd5e1;
        border-radius: 7px;
        background: #ffffff;
        color: #0f172a;
        font-family: inherit;
        font-size: 12.5px;
        font-weight: 600;
        cursor: pointer;
    }
    .qck-btn-cancel:hover {
        background: #f8fafc;
    }
    @media (max-width: 720px) {
        .qck-seg-3, .qck-seg-4, .qck-seg-5 {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .qck-date-row {
            flex-wrap: wrap;
        }
    }
</style>

@php
    $openNewOrderPanel = $errors->any() || request('tambah') === '1';
    $oldCustomerMode = old('customer_mode', 'existing');
    $oldCustomerGender = old('customer_gender', '');
    $oldDeliveryMethod = old('delivery_method', 'diantar');
    $oldCourierName = old('courier_name', 'Belum ditentukan');
    $oldPaymentMethod = old('payment_method', 'tunai');
    $oldItemCode = old('inventory_item_code', '');
    $oldUnitPrice = old('unit_price', '');
    $oldIsFree = old('is_free', '0') === '1' || ($oldUnitPrice !== '' && (int) $oldUnitPrice === 0);
    $oldQtyGalon = max(1, (int) old('qty_galon', 1));
    $oldOrderDate = old('order_date', now()->toDateString());
    $oldOrderStatus = old('order_status', 'selesai');
    $todayIso = now()->toDateString();
    $yesterdayIso = now()->subDay()->toDateString();
@endphp

{{-- Header Judul & Tombol Tambah Pesanan --}}
<div class="ord-page-header">
    <div>
        <h1 class="ord-heading">Pesanan</h1>
        <p class="ord-subtitle">Catat pesanan galon dan pantau sampai selesai.</p>
    </div>

    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
        @if($canCreateOrder && ! $isStaffUser)
            <a href="{{ route('admin.couriers.whatsapp-manifest', ['courier' => $courierOptions[0] ?? 'Kurir', 'date' => now()->toDateString()]) }}" target="_blank" class="ord-add-btn" style="background:#f0fdf4;color:#166534;border:1.5px solid #86efac;font-weight:600;text-decoration:none;display:inline-flex;align-items:center;" title="Kirim daftar pesanan antar hari ini ke WhatsApp kurir">
                Kirim Kurir
            </a>
        @endif
        @if(! $isStaffUser)
            <a href="{{ route('admin.orders.export', request()->query()) }}" class="ord-add-btn" style="background:#ffffff;color:#1e293b;border:1.5px solid #cbd5e1;font-weight:600;text-decoration:none;display:inline-flex;align-items:center;" title="Unduh data pesanan ke berkas Excel / CSV">
                Ekspor Excel
            </a>
        @endif
        @if($canCreateOrder)
            <button type="button" id="toggleNewOrderBtn" class="ord-add-btn" onclick="toggleNewOrderPanel()">
                + Tambah pesanan
            </button>
        @endif
    </div>
</div>

{{-- KARTU NOTIFIKASI PESANAN MASUK (MENUNGGU ACC ADMIN) --}}
@if(Auth::user()?->isAdmin() && isset($incomingOrders) && $incomingOrders->isNotEmpty())
    <div class="incoming-orders-card" id="incomingOrdersBox">
        <div class="incoming-orders-header">
            <h2 style="font-size:16px;font-weight:700;color:#004d80;margin:0;display:flex;align-items:center;gap:8px;">
                <span class="incoming-pulse-dot" title="Pesanan baru masuk"></span>
                <span>Pesanan masuk ({{ $incomingOrders->count() }})</span>
            </h2>
            <span style="font-size:12px;font-weight:600;color:#0284c7;background:#e0f2fe;padding:3px 10px;border-radius:12px;">
                Menunggu ACC Admin
            </span>
        </div>

        <div class="incoming-orders-list">
            @foreach($incomingOrders as $inc)
                @php
                    $isStaffSource = $inc->orderSourceKey() === 'staff';
                @endphp
                <div class="incoming-order-row {{ ! $loop->first ? 'has-divider' : '' }}" id="incoming-order-{{ $inc->id }}">
                    <div style="font-size:14.5px;color:#0f172a;line-height:1.5;">
                        <strong style="color:#0f172a;">{{ $inc->customer_name }}</strong> &middot; {{ $inc->quantity }} galon &middot; {{ $inc->delivery_method === 'diantar' ? 'Antar' : 'Ambil' }} &middot; {{ $inc->payment_method === 'cod' ? 'Cash' : ($inc->payment_method === 'tunai' ? 'Cash' : ucfirst($inc->payment_method)) }}
                        @if($isStaffSource)
                            <span style="font-size:11px;color:#065f46;background:#d1fae5;border:1px solid #6ee7b7;padding:1px 7px;border-radius:4px;margin-left:6px;font-weight:600;" title="Pesanan dicatat oleh Staf Pengantar{{ $inc->courier_name ? ' ('.$inc->courier_name.')' : '' }}">
                                Staf Pengantar
                            </span>
                        @else
                            <span style="font-size:11px;color:#0284c7;background:#f0f9ff;border:1px solid #bae6fd;padding:1px 7px;border-radius:4px;margin-left:6px;font-weight:600;" title="Pesanan masuk dari Website / WhatsApp">
                                Website / WA
                            </span>
                        @endif
                    </div>

                    <div style="font-size:13px;color:#475569;margin-top:2px;">
                        <span>{{ $inc->customer_phone }}</span>
                        @if($inc->service_area || $inc->address)
                            &middot; <span>{{ $inc->service_area ?: $inc->address }}</span>
                        @endif
                        @if($inc->notes || $inc->landmark)
                            &middot; <span style="color:#334155;">{{ $inc->landmark ?: $inc->notes }}</span>
                        @endif
                        @if($inc->created_at)
                            &middot; <span style="color:#64748b;font-size:11.5px;">{{ $inc->created_at->diffForHumans() }}</span>
                        @endif
                    </div>

                    @if(! $isManagerReadOnly)
                        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-top:10px;">
                            <form action="{{ route('admin.orders.accept', $inc) }}" method="POST" style="margin:0;display:inline-flex;align-items:center;gap:6px;flex-wrap:wrap;">
                                @csrf
                                @if($inc->delivery_method === 'diantar')
                                    <select name="courier_name"
                                            aria-label="Pilih Pengantar"
                                            style="height:34px;padding:0 10px;border:1px solid #cbd5e1;border-radius:8px;background:#ffffff;font-family:inherit;font-size:12.5px;font-weight:600;color:#0f172a;cursor:pointer;">
                                        <option value="">-- Pilih Pengantar --</option>
                                        @foreach($courierOptions as $cOpt)
                                            <option value="{{ $cOpt }}" {{ $inc->courier_name === $cOpt ? 'selected' : '' }}>{{ $cOpt }}</option>
                                        @endforeach
                                    </select>
                                @endif
                                <button type="submit" class="incoming-btn-terima">
                                    Terima
                                </button>
                            </form>

                            <button type="button"
                                    class="incoming-btn-tolak"
                                    onclick="openRejectModal({{ $inc->id }}, '{{ addslashes($inc->order_number) }}', '{{ addslashes($inc->customer_name) }}')">
                                Tolak
                            </button>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
@endif

@if($canCreateOrder)
<div id="newOrderCard" class="qck-modal-backdrop" style="display: {{ $openNewOrderPanel ? 'flex' : 'none' }};" onclick="if (event.target === this) toggleNewOrderPanel(false);">
<div class="qck-card">
    <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:12px;">
        <h2 id="qckCardTitle" class="qck-title" style="margin:0;">Pesanan baru <span id="qckStatusSubtitle" style="font-size:12px; font-weight:600; color: {{ $oldOrderStatus === 'selesai' ? '#059669' : '#1d6fe8' }}; margin-left:6px;">({{ $oldOrderStatus === 'selesai' ? 'Langsung Selesai' : 'Perlu Pengantaran' }})</span></h2>
        <button type="button" onclick="toggleNewOrderPanel(false)" aria-label="Tutup" style="background:transparent;border:none;font-size:20px;line-height:1;color:#94a3b8;cursor:pointer;padding:2px 6px;">&times;</button>
    </div>

    @if($errors->any())
        <div class="alert alert-danger" style="margin-bottom:14px;">
            <strong>Periksa input pesanan:</strong>
            <ul style="margin:6px 0 0 18px;padding:0;">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form id="quickNewOrderForm" action="{{ route('admin.orders.store') }}" method="POST">
        @csrf
        <input type="hidden" name="is_quick_order" value="1">
        <input type="hidden" id="qckCustomerModeInput" name="customer_mode" value="{{ $oldCustomerMode }}">
        <input type="hidden" id="qckSelectedCustomerIdInput" name="selected_customer_id" value="{{ old('selected_customer_id') }}">
        <input type="hidden" id="qckCustomerGenderInput" name="customer_gender" value="{{ $oldCustomerGender }}">
        <input type="hidden" id="qckItemCodeInput" name="inventory_item_code" value="{{ $oldItemCode }}">
        <input type="hidden" id="qckUnitPriceInput" name="unit_price" value="{{ $oldIsFree ? '0' : $oldUnitPrice }}">
        <input type="hidden" id="qckIsFreeInput" name="is_free" value="{{ $oldIsFree ? '1' : '0' }}">
        <input type="hidden" id="qckDeliveryMethodInput" name="delivery_method" value="{{ $oldDeliveryMethod }}">
        <input type="hidden" id="qckCourierInput" name="courier_name" value="{{ $oldCourierName }}">
        <input type="hidden" id="qckPaymentMethodInput" name="payment_method" value="{{ $oldPaymentMethod }}">
        <input type="hidden" id="qckOrderStatusInput" name="order_status" value="{{ $oldOrderStatus }}">

        {{-- 1. PALING ATAS: Status akhir pesanan --}}
        <div class="qck-status-top">
            <div class="qck-seg-2" style="margin-bottom:0;">
                <button type="button"
                        id="qckBtnStatusSelesai"
                        class="qck-pill-btn status-selesai {{ $oldOrderStatus === 'selesai' ? 'active' : '' }}"
                        onclick="setQuickOrderStatus('selesai')">
                    <span id="qckStatusCheckSelesai">@if($oldOrderStatus === 'selesai') ✓ @endif</span> Langsung Selesai
                </button>
                <button type="button"
                        id="qckBtnStatusProses"
                        class="qck-pill-btn {{ $oldOrderStatus === 'proses' ? 'active' : '' }}"
                        onclick="setQuickOrderStatus('proses')">
                    <span id="qckStatusCheckProses">@if($oldOrderStatus === 'proses') ✓ @endif</span> Masuk Antrean
                </button>
            </div>
            <div id="qckStatusHint" style="display:none;"></div>
        </div>

        {{-- 2. GRID 2 KOLOM (Kiri: Pelanggan & Pengiriman | Kanan: Tanggal, Jumlah, Harga & Pembayaran) --}}
        <div class="qck-main-grid">
            {{-- KOLOM KIRI: Pelanggan & Pengiriman --}}
            <div class="qck-col">
                {{-- Toggle Pelanggan lama / Pelanggan baru --}}
                <div>
                    <span class="qck-label">Data pelanggan</span>
                    <div class="qck-seg-2" style="margin-bottom:8px;">
                        <button type="button"
                                class="qck-pill-btn {{ $oldCustomerMode === 'existing' ? 'active' : '' }}"
                                data-customer-mode="existing"
                                onclick="setQuickCustomerMode('existing')">
                            @if($oldCustomerMode === 'existing') ✓ @endif Pelanggan lama
                        </button>
                        <button type="button"
                                class="qck-pill-btn {{ $oldCustomerMode === 'new' ? 'active' : '' }}"
                                data-customer-mode="new"
                                onclick="setQuickCustomerMode('new')">
                            @if($oldCustomerMode === 'new') ✓ @endif Pelanggan baru
                        </button>
                    </div>

                    {{-- Pane Pelanggan lama --}}
                    <div id="qckPaneExisting" style="display: {{ $oldCustomerMode === 'existing' ? 'block' : 'none' }};">
                        <div class="qck-field" style="margin-bottom:6px;">
                            <label class="qck-label" for="qckCustomerSearch">Cari pelanggan (ketik nama atau nomor HP)</label>
                            <input type="text"
                                   id="qckCustomerSearch"
                                   class="qck-input"
                                   placeholder="Contoh: Rina atau CU-10066"
                                   oninput="filterQuickCustomers()"
                                   autocomplete="off">
                        </div>

                        <div id="qckCustomerList" class="qck-cust-list">
                            @forelse($quickCustomers as $custIdx => $qc)
                                @php $isSelectedCust = (string) old('selected_customer_id') === (string) $qc['id']; @endphp
                                <button type="button"
                                        class="qck-cust-item {{ $isSelectedCust ? 'active' : '' }}"
                                        data-id="{{ $qc['id'] }}"
                                        data-code="{{ strtolower($qc['customer_code']) }}"
                                        data-gender="{{ strtolower($qc['gender_label']) }}"
                                        data-name="{{ strtolower($qc['name']) }}"
                                        data-phone="{{ strtolower($qc['phone'] . ' ' . $qc['display_phone']) }}"
                                        data-area="{{ $qc['service_area'] }}"
                                        data-address="{{ $qc['address'] }}"
                                        style="{{ ! $isSelectedCust ? 'display:none;' : '' }}"
                                        onclick="selectQuickCustomer(this)">
                                    <div class="qck-cust-top">
                                        <span class="qck-cust-name">{{ $qc['name'] }}</span>
                                        <div style="display:inline-flex;align-items:center;gap:6px;">
                                            @if(! empty($qc['gender_label']))
                                                <span class="qck-cust-id" style="background:#f8fafc;">{{ $qc['gender_label'] }}</span>
                                            @endif
                                            <span class="qck-cust-id">{{ $qc['customer_code'] }}</span>
                                        </div>
                                    </div>
                                    <div class="qck-cust-meta">
                                        {{ $qc['display_phone'] }} · {{ $qc['last_order_label'] }}
                                        @if($qc['unpaid_amount'] > 0)
                                            · <span class="qck-cust-debt">BERUTANG Rp {{ number_format($qc['unpaid_amount'], 0, ',', '.') }}</span>
                                        @endif
                                    </div>
                                </button>
                            @empty
                                <div style="padding:10px 12px;border:1px dashed #cbd5e1;border-radius:9px;font-size:12.5px;color:#64748b;">
                                    Belum ada pelanggan tersimpan. Pilih tab <strong>Pelanggan baru</strong> di atas.
                                </div>
                            @endforelse

                            <div id="qckNoCustomerMatch" style="display:none;padding:10px 12px;border:1px dashed #cbd5e1;border-radius:9px;font-size:12.5px;color:#64748b;background:#f8fafc;margin-top:6px;">
                                Tidak ditemukan pelanggan dengan kata kunci tersebut. <button type="button" onclick="setQuickCustomerMode('new')" style="color:#2563eb;border:none;background:none;padding:0;font-weight:600;cursor:pointer;text-decoration:underline;">+ Tambah sebagai pelanggan baru</button>
                            </div>
                        </div>
                    </div>

                    {{-- Pane Pelanggan baru --}}
                    <div id="qckPaneNew" style="display: {{ $oldCustomerMode === 'new' ? 'block' : 'none' }};">
                        <div class="qck-seg-2" style="margin-bottom:8px;">
                            <div>
                                <label class="qck-label" for="qckNewCustomerName">Nama pelanggan</label>
                                <input type="text"
                                       id="qckNewCustomerName"
                                       name="customer_name"
                                       class="qck-input"
                                       value="{{ old('customer_name') }}"
                                       placeholder="Contoh: Ibu Rina / Warung Berkah">
                            </div>
                            <div>
                                <label class="qck-label" for="qckNewCustomerPhone">Nomor HP / WhatsApp (opsional)</label>
                                <input type="text"
                                       id="qckNewCustomerPhone"
                                       name="customer_phone"
                                       class="qck-input"
                                       value="{{ old('customer_phone') }}"
                                       placeholder="Contoh: 0812-3456-7890">
                            </div>
                        </div>

                        <div class="qck-field">
                            <span class="qck-label">Jenis kelamin</span>
                            <div class="qck-seg-2" style="margin-bottom:0;">
                                <button type="button"
                                        class="qck-pill-btn {{ $oldCustomerGender === 'laki_laki' ? 'active' : '' }}"
                                        data-customer-gender="laki_laki"
                                        onclick="setQuickCustomerGender('laki_laki')">
                                    @if($oldCustomerGender === 'laki_laki') ✓ @endif Laki-laki
                                </button>
                                <button type="button"
                                        class="qck-pill-btn {{ $oldCustomerGender === 'perempuan' ? 'active' : '' }}"
                                        data-customer-gender="perempuan"
                                        onclick="setQuickCustomerGender('perempuan')">
                                    @if($oldCustomerGender === 'perempuan') ✓ @endif Perempuan
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Antar atau ambil --}}
                <div class="qck-field">
                    <span class="qck-label">Antar atau ambil</span>
                    <div class="qck-seg-2" style="margin-bottom:0;">
                        <button type="button"
                                class="qck-pill-btn {{ $oldDeliveryMethod === 'diantar' ? 'active' : '' }}"
                                data-delivery="diantar"
                                onclick="setQuickDeliveryMethod('diantar')">
                            @if($oldDeliveryMethod === 'diantar') ✓ @endif Antar
                        </button>
                        <button type="button"
                                class="qck-pill-btn {{ $oldDeliveryMethod === 'ambil_sendiri' ? 'active' : '' }}"
                                data-delivery="ambil_sendiri"
                                onclick="setQuickDeliveryMethod('ambil_sendiri')">
                            @if($oldDeliveryMethod === 'ambil_sendiri') ✓ @endif Ambil sendiri
                        </button>
                    </div>
                </div>

                {{-- Alamat pengantaran (langsung tampil saat pilih Antar) --}}
                <div id="qckDeliveryFields" class="qck-field" style="display: {{ $oldDeliveryMethod === 'diantar' ? 'block' : 'none' }};">
                    <label class="qck-label" for="qckAddress">Alamat pengantaran</label>
                    <input type="text"
                           id="qckAddress"
                           name="address"
                           class="qck-input"
                           value="{{ old('address') }}"
                           placeholder="Ketik alamat (otomatis terisi dari profil pelanggan)">
                </div>

                {{-- Pengantar (hanya tampil saat pilih Antar, disembunyikan saat Ambil sendiri) --}}
                <div id="qckCourierField" class="qck-field" style="display: {{ $oldDeliveryMethod === 'diantar' ? 'block' : 'none' }};">
                    <span class="qck-label">Pengantar</span>
                    <div class="qck-seg-couriers">
                        <button type="button"
                                class="qck-pill-btn {{ $oldCourierName === 'Belum ditentukan' ? 'active' : '' }}"
                                data-courier="Belum ditentukan"
                                onclick="setQuickCourier('Belum ditentukan')">
                            @if($oldCourierName === 'Belum ditentukan') ✓ @endif Belum ditentukan
                        </button>
                        @foreach($courierOptions as $courierOpt)
                            <button type="button"
                                    class="qck-pill-btn {{ $oldCourierName === $courierOpt ? 'active' : '' }}"
                                    data-courier="{{ $courierOpt }}"
                                    onclick="setQuickCourier({{ json_encode($courierOpt) }})">
                                @if($oldCourierName === $courierOpt) ✓ @endif {{ $courierOpt }}
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- KOLOM KANAN: Tanggal, Jumlah, Harga & Cara Bayar --}}
            <div class="qck-col">
                {{-- Tanggal beli & Jumlah galon sejajar --}}
                <div class="qck-date-qty-row">
                    <div class="qck-field">
                        <label class="qck-label" for="qckOrderDateInput">Tanggal beli</label>
                        <div class="qck-date-row">
                            <input type="date"
                                   id="qckOrderDateInput"
                                   name="order_date"
                                   class="qck-input"
                                   style="flex:1;min-width:0;"
                                   value="{{ $oldOrderDate }}"
                                   onchange="syncQuickDateButtons()">
                            <button type="button"
                                    id="qckBtnToday"
                                    class="qck-date-btn {{ $oldOrderDate === $todayIso ? 'active' : '' }}"
                                    onclick="setQuickOrderDate('{{ $todayIso }}')">
                                Hari ini
                            </button>
                            <button type="button"
                                    id="qckBtnYesterday"
                                    class="qck-date-btn {{ $oldOrderDate === $yesterdayIso ? 'active' : '' }}"
                                    onclick="setQuickOrderDate('{{ $yesterdayIso }}')">
                                Kemarin
                            </button>
                        </div>
                    </div>

                    <div class="qck-field">
                        <label class="qck-label" for="qckQtyInput">Jumlah galon</label>
                        <div class="qck-stepper">
                            <button type="button" class="qck-step-btn" onclick="stepQuickQty(-1)">−</button>
                            <input type="number"
                                   id="qckQtyInput"
                                   name="qty_galon"
                                   class="qck-step-val"
                                   value="{{ $oldQtyGalon }}"
                                   min="1"
                                   max="1000"
                                   oninput="updateQuickTotal()">
                            <button type="button" class="qck-step-btn" onclick="stepQuickQty(1)">+</button>
                        </div>
                    </div>
                </div>

                {{-- Pilih Produk & Harga (Utama 5k–8k + toggle produk lainnya) --}}
                <div class="qck-field">
                    @if(! empty($inventoryItems) && count($inventoryItems) > 0)
                        @php
                            $allInvItems = collect($inventoryItems);
                            $primaryInvItems = $allInvItems->filter(function ($item): bool {
                                $code = strtoupper((string) $item->code);
                                $price = (int) $item->selling_price;

                                return ! str_starts_with($code, 'TY-2')
                                    && in_array($price, [5000, 6000, 7000, 8000], true);
                            })->sortBy('selling_price')->values();

                            if ($primaryInvItems->isEmpty()) {
                                $primaryInvItems = $allInvItems->values();
                                $extraInvItems = collect();
                            } else {
                                $primaryCodes = $primaryInvItems->map(fn ($i): string => strtoupper((string) $i->code))->all();
                                $extraInvItems = $allInvItems
                                    ->reject(fn ($i): bool => in_array(strtoupper((string) $i->code), $primaryCodes, true))
                                    ->values();
                            }

                            $hasActivePrimary = $primaryInvItems->contains(function ($item) use ($oldItemCode, $oldUnitPrice): bool {
                                $code = strtoupper((string) $item->code);

                                return ($oldItemCode !== '' && strtoupper((string) $oldItemCode) === $code)
                                    || ($oldItemCode === '' && (string) $oldUnitPrice === (string) ((int) $item->selling_price));
                            });

                            $hasActiveExtra = $extraInvItems->contains(function ($item) use ($oldItemCode, $oldUnitPrice, $hasActivePrimary): bool {
                                $code = strtoupper((string) $item->code);

                                return ($oldItemCode !== '' && strtoupper((string) $oldItemCode) === $code)
                                    || (! $hasActivePrimary && $oldItemCode === '' && (string) $oldUnitPrice === (string) ((int) $item->selling_price));
                            });
                        @endphp

                        <div class="qck-price-header">
                            <span class="qck-label" style="margin-bottom:0;">Harga per galon</span>
                            @if($extraInvItems->isNotEmpty())
                                <button type="button"
                                        id="qckToggleMorePricesBtn"
                                        class="qck-more-toggle {{ $hasActiveExtra ? 'open' : '' }}"
                                        aria-expanded="{{ $hasActiveExtra ? 'true' : 'false' }}"
                                        onclick="toggleMoreInventoryPrices()">
                                    <span id="qckToggleMorePricesLabel">{{ $hasActiveExtra ? 'Tutup harga lainnya' : 'Harga lainnya ('.$extraInvItems->count().')' }}</span>
                                    <svg class="qck-more-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <polyline points="6 9 12 15 18 9"></polyline>
                                    </svg>
                                </button>
                            @endif
                        </div>

                        <div class="qck-seg-4">
                            @foreach($primaryInvItems as $invItem)
                                @php
                                    $itemCode = (string) $invItem->code;
                                    $itemPrice = (int) $invItem->selling_price;
                                    $isCodeActive = ($oldItemCode !== '' && strtoupper((string) $oldItemCode) === strtoupper($itemCode))
                                        || ($oldItemCode === '' && (string) $oldUnitPrice === (string) $itemPrice);
                                @endphp
                                <button type="button"
                                        class="qck-pill-btn qck-price-btn {{ $isCodeActive ? 'active' : '' }}"
                                        title="{{ $itemCode }} — {{ $invItem->name }}"
                                        data-item-code="{{ $itemCode }}"
                                        data-item-price="{{ $itemPrice }}"
                                        data-item-name="{{ $invItem->name }}"
                                        onclick="setQuickInventoryItem('{{ $itemCode }}', {{ $itemPrice }})">
                                    <span class="qck-price-main">{{ $isCodeActive ? '✓ ' : '' }}Rp {{ number_format($itemPrice, 0, ',', '.') }}</span>
                                    <span class="qck-price-sub">{{ $invItem->name }}</span>
                                </button>
                            @endforeach
                        </div>

                        @if($extraInvItems->isNotEmpty())
                            <div id="qckExtraPricesDrawer"
                                 class="qck-seg-4"
                                 data-extra-count="{{ $extraInvItems->count() }}"
                                 style="margin-top:8px;display: {{ $hasActiveExtra ? 'grid' : 'none' }};">
                                @foreach($extraInvItems as $invItem)
                                    @php
                                        $itemCode = (string) $invItem->code;
                                        $itemPrice = (int) $invItem->selling_price;
                                        $isCodeActive = ($oldItemCode !== '' && strtoupper((string) $oldItemCode) === strtoupper($itemCode))
                                            || (! $hasActivePrimary && $oldItemCode === '' && (string) $oldUnitPrice === (string) $itemPrice && $loop->first);
                                    @endphp
                                    <button type="button"
                                            class="qck-pill-btn qck-price-btn {{ $isCodeActive ? 'active' : '' }}"
                                            title="{{ $itemCode }} — {{ $invItem->name }}"
                                            data-item-code="{{ $itemCode }}"
                                            data-item-price="{{ $itemPrice }}"
                                            data-item-name="{{ $invItem->name }}"
                                            onclick="setQuickInventoryItem('{{ $itemCode }}', {{ $itemPrice }})">
                                        <span class="qck-price-main">{{ $isCodeActive ? '✓ ' : '' }}Rp {{ number_format($itemPrice, 0, ',', '.') }}</span>
                                        <span class="qck-price-sub">{{ $invItem->name }}</span>
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    @else
                        <span class="qck-label">Harga per galon</span>
                        <div class="qck-seg-3">
                            @foreach($pricePresets as $preset)
                                @php $isPriceActive = (string) $oldUnitPrice === (string) $preset; @endphp
                                <button type="button"
                                        class="qck-pill-btn {{ $isPriceActive ? 'active' : '' }}"
                                        data-unit-price="{{ $preset }}"
                                        onclick="setQuickUnitPrice({{ $preset }})">
                                    {{ $isPriceActive ? '✓ ' : '' }}Rp {{ number_format($preset, 0, ',', '.') }}
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Cara bayar --}}
                <div class="qck-field">
                    <span class="qck-label">Cara bayar</span>
                    <div class="qck-seg-5">
                        @foreach(['tunai' => 'Cash', 'transfer' => 'Transfer', 'qris' => 'QRIS', 'piutang' => 'Piutang'] as $payKey => $payText)
                            @php $isPayActive = ! $oldIsFree && $oldPaymentMethod === $payKey; @endphp
                            <button type="button"
                                    class="qck-pill-btn {{ $isPayActive ? 'active' : '' }}"
                                    data-pay-method="{{ $payKey }}"
                                    onclick="setQuickPaymentMethod('{{ $payKey }}')">
                                {{ $isPayActive ? '✓ ' : '' }}{{ $payText }}
                            </button>
                        @endforeach
                        <button type="button"
                                id="qckFreePriceBtn"
                                class="qck-pill-btn {{ $oldIsFree ? 'active' : '' }}"
                                style="{{ $oldIsFree ? 'background:#ecfdf5;border-color:#10b981;color:#047857;' : 'color:#047857;border-color:#a7f3d0;background:#f0fdf4;' }}"
                                onclick="setQuickFreePrice()">
                            {{ $oldIsFree ? '✓ Free' : 'Free' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- 3. BAR BAWAH RINGKAS: Total + Tombol Simpan & Batal sejajar --}}
        <div class="qck-bottom-bar">
            <div class="qck-total-line" style="margin:0;">
                Total: <span id="quickOrderTotalText">pilih harga dulu</span>
            </div>

            <div class="qck-footer" style="margin:0;">
                <button type="submit" id="qckSubmitBtn" class="qck-btn-save {{ $oldOrderStatus === 'selesai' ? 'is-completed' : '' }}">
                    {{ $oldOrderStatus === 'selesai' ? '✓ Simpan (Langsung Selesai)' : 'Simpan & Masuk Antrean' }}
                </button>
                <button type="button" class="qck-btn-cancel" onclick="toggleNewOrderPanel(false)">Batal</button>
            </div>
        </div>
    </form>
</div>
</div>
@endif

{{-- Ringkasan Box Pesanan & Pelanggan (Mengikuti Filter Bulan / Tahun / Status) --}}
@if(isset($orderSummary) && ! $isStaffUser)
    <div class="ord-summary-grid">
        <div class="ord-summary-card accent-blue">
            <div class="ord-summary-label">Total Pesanan</div>
            <div class="ord-summary-val" style="color:#1d6fe8;">{{ number_format($orderSummary['total_orders'] ?? 0, 0, ',', '.') }}</div>
            <div class="ord-summary-sub">{{ $orderSummary['period_label'] ?? 'Semua periode' }}</div>
        </div>
        <div class="ord-summary-card">
            <div class="ord-summary-label">Jumlah Pelanggan</div>
            <div class="ord-summary-val">{{ number_format($orderSummary['unique_customers'] ?? 0, 0, ',', '.') }}</div>
            <div class="ord-summary-sub">Pelanggan aktif pada filter ini</div>
        </div>
        <div class="ord-summary-card">
            <div class="ord-summary-label">Total Galon</div>
            <div class="ord-summary-val">{{ number_format($orderSummary['total_gallons'] ?? 0, 0, ',', '.') }} <span style="font-size:13px;font-weight:600;color:#64748b;">galon</span></div>
            <div class="ord-summary-sub">{{ $orderSummary['period_label'] ?? 'Semua periode' }}</div>
        </div>
        <div class="ord-summary-card accent-green">
            <div class="ord-summary-label">Total Transaksi</div>
            <div class="ord-summary-val" style="color:#15803d;">Rp {{ number_format($orderSummary['total_amount'] ?? 0, 0, ',', '.') }}</div>
            <div class="ord-summary-sub">{{ $orderSummary['period_label'] ?? 'Semua periode' }}</div>
        </div>
        <a href="{{ route('admin.orders.index', array_merge($keepParams, ['status' => 'belum_lunas'])) }}" class="ord-summary-card accent-red" style="text-decoration:none;display:block;" title="Klik untuk melihat daftar pesanan piutang">
            <div class="ord-summary-label">Total Piutang</div>
            <div class="ord-summary-val" style="color:#dc2626;">Rp {{ number_format($orderSummary['total_receivable'] ?? 0, 0, ',', '.') }}</div>
            <div class="ord-summary-sub">{{ number_format($orderSummary['receivable_count'] ?? 0, 0, ',', '.') }} pesanan belum lunas</div>
        </a>
    </div>
@endif

{{-- Bar Pencarian & Filter Cara Bayar --}}
<form action="{{ route('admin.orders.index') }}" method="GET" class="ord-filter-bar" data-no-loading="true">
    @if($activeStatus !== '')
        <input type="hidden" name="status" value="{{ $activeStatus }}">
    @endif

    <div class="ord-search-wrap" style="position:relative;display:flex;align-items:center;flex:1;min-width:240px;">
        <input type="text"
               id="q"
               name="q"
               class="ord-search-input"
               style="width:100%;padding-right:42px;"
               value="{{ request('q') }}"
               placeholder="Cari nama, no. pesanan, atau harga (cth: 24000, 7000)"
               aria-label="Cari nama, nomor pesanan, atau harga">
        <button type="submit"
                title="Cari"
                aria-label="Cari"
                style="position:absolute;right:6px;top:50%;transform:translateY(-50%);width:30px;height:30px;background:#1d6fe8;color:#ffffff;border:none;border-radius:7px;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;transition:background 0.15s ease;">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
            </svg>
        </button>
    </div>

    <select id="price"
            name="price"
            class="ord-pay-select"
            onchange="this.form.submit()"
            aria-label="Filter harga">
        <option value="">Semua harga</option>
        @if(! empty($pricePresets))
            @foreach($pricePresets as $pPreset)
                <option value="{{ $pPreset }}" {{ (string) request('price') === (string) $pPreset ? 'selected' : '' }}>
                    Rp {{ number_format($pPreset, 0, ',', '.') }}
                </option>
            @endforeach
        @endif
        <option value="14000" {{ (string) request('price') === '14000' ? 'selected' : '' }}>Rp 14.000 (2 Galon)</option>
        <option value="16000" {{ (string) request('price') === '16000' ? 'selected' : '' }}>Rp 16.000</option>
        <option value="21000" {{ (string) request('price') === '21000' ? 'selected' : '' }}>Rp 21.000 (3 Galon)</option>
        <option value="24000" {{ (string) request('price') === '24000' ? 'selected' : '' }}>Rp 24.000</option>
        <option value="28000" {{ (string) request('price') === '28000' ? 'selected' : '' }}>Rp 28.000 (4 Galon)</option>
        <option value="35000" {{ (string) request('price') === '35000' ? 'selected' : '' }}>Rp 35.000 (5 Galon)</option>
    </select>

    <select id="payment_method"
            name="payment_method"
            class="ord-pay-select"
            onchange="this.form.submit()"
            aria-label="Filter cara bayar">
        <option value="">Semua cara bayar</option>
        <option value="cod" {{ request('payment_method') === 'cod' ? 'selected' : '' }}>COD</option>
        <option value="tunai" {{ request('payment_method') === 'tunai' ? 'selected' : '' }}>Tunai</option>
        <option value="transfer" {{ request('payment_method') === 'transfer' ? 'selected' : '' }}>Transfer</option>
        <option value="qris" {{ request('payment_method') === 'qris' ? 'selected' : '' }}>QRIS</option>
        <option value="piutang" {{ request('payment_method') === 'piutang' ? 'selected' : '' }}>Piutang</option>
    </select>

    <select id="month"
            name="month"
            class="ord-pay-select"
            onchange="this.form.submit()"
            aria-label="Filter bulan">
        <option value="">Semua bulan</option>
        @foreach($monthOptions as $mNum => $mLabel)
            <option value="{{ $mNum }}" {{ (int) ($selectedMonth ?? 0) === (int) $mNum ? 'selected' : '' }}>
                {{ $mLabel }}
            </option>
        @endforeach
    </select>

    <select id="year"
            name="year"
            class="ord-pay-select"
            onchange="this.form.submit()"
            aria-label="Filter tahun">
        <option value="">Semua tahun</option>
        @foreach($availableYears as $yr)
            <option value="{{ $yr }}" {{ (int) ($selectedYear ?? 0) === (int) $yr ? 'selected' : '' }}>
                Tahun {{ $yr }}
            </option>
        @endforeach
    </select>

    {{-- Filter Rentang Tanggal Sederhana & Minimalis --}}
    <div class="ord-date-range-wrap" style="display:inline-flex;align-items:center;background:#ffffff;border:1px solid {{ !empty($hasCustomDateRange) ? '#2563eb' : '#e2e8f0' }};border-radius:9px;padding:0 10px;height:40px;gap:6px;box-shadow:0 1px 2px rgba(15,23,42,0.03);">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="opacity:0.75;display:inline-block;vertical-align:-2px;color:{{ !empty($hasCustomDateRange) ? '#2563eb' : '#64748b' }};">
            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
            <line x1="16" y1="2" x2="16" y2="6"></line>
            <line x1="8" y1="2" x2="8" y2="6"></line>
            <line x1="3" y1="10" x2="21" y2="10"></line>
        </svg>
        <span style="font-size:12px;font-weight:600;color:{{ !empty($hasCustomDateRange) ? '#2563eb' : '#64748b' }};">Tanggal:</span>
        <input type="date" name="date_from" value="{{ !empty($hasCustomDateRange) ? $dateFrom : '' }}" style="border:none;background:transparent;font-size:12px;font-family:inherit;color:#0f172a;outline:none;padding:0;" title="Dari Tanggal">
        <span style="color:#94a3b8;font-size:11px;">s/d</span>
        <input type="date" name="date_to" value="{{ !empty($hasCustomDateRange) ? $dateTo : '' }}" style="border:none;background:transparent;font-size:12px;font-family:inherit;color:#0f172a;outline:none;padding:0;" title="Sampai Tanggal">
        <button type="submit" style="background:#2563eb;color:#ffffff;border:none;border-radius:6px;padding:4px 10px;font-size:12px;font-weight:600;cursor:pointer;">
            Cari
        </button>
        @if(!empty($hasCustomDateRange))
            <a href="{{ route('admin.orders.index', array_filter(['q' => request('q'), 'status' => request('status'), 'payment_method' => request('payment_method'), 'month' => $selectedMonth, 'year' => $selectedYear, 'per_page' => request('per_page')])) }}" style="font-size:12px;color:#ef4444;text-decoration:none;font-weight:600;margin-left:2px;" title="Reset filter tanggal">
                ✕
            </a>
        @endif
    </div>

    <select id="per_page"
            name="per_page"
            class="ord-pay-select"
            onchange="this.form.submit()"
            aria-label="Jumlah data ditampilkan">
        @php $curPerPage = (string) request('per_page', '20'); @endphp
        <option value="20" {{ $curPerPage === '20' ? 'selected' : '' }}>Tampil: 20 baris</option>
        <option value="50" {{ $curPerPage === '50' ? 'selected' : '' }}>Tampil: 50 baris</option>
        <option value="100" {{ $curPerPage === '100' ? 'selected' : '' }}>Tampil: 100 baris</option>
        <option value="250" {{ $curPerPage === '250' ? 'selected' : '' }}>Tampil: 250 baris</option>
        <option value="all" {{ $curPerPage === 'all' ? 'selected' : '' }}>Tampil: Semua</option>
    </select>
</form>

{{-- Tab Pill Status Pesanan --}}
<div class="ord-pills-row">
    <a href="{{ route('admin.orders.index', $keepParams) }}"
       class="ord-pill {{ $activeStatus === '' ? 'active' : '' }}">
        Semua ({{ $statusCounts['all'] ?? 0 }})
    </a>

    <a href="{{ route('admin.orders.index', array_merge($keepParams, ['status' => 'belum_lunas'])) }}"
       class="ord-pill {{ $activeStatus === 'belum_lunas' ? 'active' : '' }}"
       style="{{ $activeStatus === 'belum_lunas' ? 'background:#fef2f2;border-color:#fca5a5;color:#dc2626;font-weight:700;' : '' }}">
        Piutang ({{ $statusCounts['belum_lunas'] ?? 0 }})
        @if(($overdueReceivableCount ?? 0) > 0)
            <span style="display:inline-block;width:7px;height:7px;border-radius:50%;background:#ef4444;margin-left:4px;vertical-align:middle;" title="{{ $overdueReceivableCount }} tagihan menunggak > 1 bulan"></span>
        @endif
    </a>

    <a href="{{ route('admin.orders.index', array_merge($keepParams, ['status' => 'free'])) }}"
       class="ord-pill {{ $activeStatus === 'free' ? 'active' : '' }}"
       style="{{ $activeStatus === 'free' ? 'background:#ecfdf5;border-color:#a7f3d0;color:#059669;font-weight:700;' : '' }}">
        Free ({{ $statusCounts['free'] ?? 0 }})
    </a>

    <a href="{{ route('admin.orders.index', array_merge($keepParams, ['status' => 'baru'])) }}"
       class="ord-pill {{ in_array($activeStatus, ['baru', 'menunggu_konfirmasi', 'dikonfirmasi'], true) ? 'active' : '' }}">
        Baru ({{ $statusCounts['baru'] ?? 0 }})
    </a>

    <a href="{{ route('admin.orders.index', array_merge($keepParams, ['status' => 'diproses'])) }}"
       class="ord-pill {{ $activeStatus === 'diproses' ? 'active' : '' }}">
        Diproses ({{ $statusCounts['diproses'] ?? 0 }})
    </a>

    <a href="{{ route('admin.orders.index', array_merge($keepParams, ['status' => 'dikirim'])) }}"
       class="ord-pill {{ $activeStatus === 'dikirim' ? 'active' : '' }}">
        Diantar ({{ $statusCounts['dikirim'] ?? 0 }})
    </a>

    <a href="{{ route('admin.orders.index', array_merge($keepParams, ['status' => 'selesai'])) }}"
       class="ord-pill {{ $activeStatus === 'selesai' ? 'active' : '' }}">
        Selesai ({{ $statusCounts['selesai'] ?? 0 }})
    </a>

    @if(($statusCounts['dibatalkan'] ?? 0) > 0 || $activeStatus === 'dibatalkan')
        <a href="{{ route('admin.orders.index', array_merge($keepParams, ['status' => 'dibatalkan'])) }}"
           class="ord-pill {{ $activeStatus === 'dibatalkan' ? 'active' : '' }}">
            Dibatalkan ({{ $statusCounts['dibatalkan'] ?? 0 }})
        </a>
    @endif

    @if($activeStatus === 'dibatalkan' && ($statusCounts['dibatalkan'] ?? 0) > 0 && $canDeleteOrder)
        <form id="clearCancelledOrdersForm"
              action="{{ route('admin.orders.bulk') }}"
              method="POST"
              style="margin:0 0 0 auto;display:inline-flex;">
            @csrf
            <input type="hidden" name="bulk_action" value="clear_cancelled">
            <button type="button"
                    class="ord-btn-delete"
                    style="padding:6px 12px;border-radius:9999px;font-size:12px;font-weight:700;gap:5px;border:1px solid #fca5a5;background:#fef2f2;color:#dc2626;"
                    onclick="openConfirmModal(document.getElementById('clearCancelledOrdersForm'), 'Hapus Semua Pesanan Dibatalkan?', 'Seluruh {{ $statusCounts['dibatalkan'] ?? 0 }} pesanan berstatus dibatalkan akan dihapus permanen dan tidak bisa dikembalikan.')">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polyline points="3 6 5 6 21 6"/>
                    <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
                    <path d="M10 11v6"/>
                    <path d="M14 11v6"/>
                </svg>
                Hapus Semua ({{ $statusCounts['dibatalkan'] ?? 0 }})
            </button>
        </form>
    @endif
</div>

{{-- Banner Peringatan Piutang Menunggak > 1 Bulan (Hanya muncul saat membuka tab Piutang) --}}
@if(($overdueReceivableCount ?? 0) > 0 && $activeStatus === 'belum_lunas')
    <div style="background:#fffbeb;border:1px solid #fde68a;border-radius:10px;padding:12px 16px;margin-bottom:14px;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;box-shadow:0 1px 2px rgba(245,158,11,0.05);">
        <div style="display:flex;align-items:center;gap:10px;">
            <span style="font-size:20px;line-height:1;">⚠️</span>
            <div>
                <div style="font-size:13px;font-weight:700;color:#92400e;">
                    Peringatan: Terdapat {{ $overdueReceivableCount }} Transaksi Piutang Menunggak Lebih dari 1 Bulan (> 30 Hari)
                </div>
                <div style="font-size:12px;color:#b45309;margin-top:2px;">
                    Pelanggan tercatat belum melunasi tagihan galon lebih dari 30 hari. Anda dapat langsung mengingatkan pelanggan melalui tombol <strong>Tagih WA</strong> pada tabel di bawah.
                </div>
            </div>
        </div>
    </div>
@endif

{{-- Kartu Tabel Pesanan --}}
<div class="ord-table-card">
    @if($orders->isEmpty())
        <div class="empty-state-modern" style="padding:36px 18px;">
            <div class="empty-state-text">
                Belum ada pesanan yang sesuai dengan filter atau pencarian saat ini.
            </div>
        </div>
    @else
        <div class="table-responsive">
            <table class="ord-table">
                <thead>
                    <tr>
                        <th style="width:34px;text-align:center;padding:9px 4px;">No</th>
                        <th style="width:125px;">No. pesanan</th>
                        <th style="width:78px;">ID Pelanggan</th>
                        <th style="min-width:110px;">Pelanggan</th>
                        <th style="min-width:105px;">Pesanan</th>
                        <th style="min-width:92px;">Antar / ambil</th>
                        <th style="width:72px;">Bayar</th>
                        <th style="width:75px;">Total</th>
                        <th style="width:80px;">Status</th>
                        <th style="width:160px;white-space:nowrap;">Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $notaSettings = \App\Models\Setting::getAllMerged();
                        $notaDepotAddress = trim((string) ($notaSettings['receipt_address'] ?? ''))
                            ?: (trim((string) ($notaSettings['depot_address'] ?? '')) ?: 'Jl. Wayu, Tritih, Cilacap');
                        $notaStorePhone = trim((string) ($notaSettings['receipt_phone'] ?? ''))
                            ?: (trim((string) ($notaSettings['store_phone'] ?? '')) ?: (trim((string) ($notaSettings['admin_wa'] ?? '')) ?: '0812-0000-0000'));
                        $notaFooterText = trim((string) ($notaSettings['receipt_footer_note'] ?? ''))
                            ?: 'Terimakasih telah memilih toya';
                        $notaLogoPath = $notaSettings['app_logo'] ?? 'images/logo-toya-transparan.png';
                    @endphp
                    @foreach($orders as $order)
                        @php
                            if ($order->qty_isi_ulang > 0 && $order->qty_galon_baru > 0) {
                                $orderItemsText = 'Isi Ulang × ' . $order->qty_isi_ulang . ', Kemasan × ' . $order->qty_galon_baru;
                            } elseif ($order->qty_galon_baru > 0) {
                                $orderItemsText = 'Beli Kemasan × ' . $order->qty_galon_baru;
                            } else {
                                $orderItemsText = 'Isi Ulang × ' . max(1, (int) ($order->qty_isi_ulang ?: $order->quantity));
                            }

                            $payShortLabel = match ($order->payment_method) {
                                'cod'      => 'COD',
                                'tunai'    => 'Tunai',
                                'transfer' => 'Transfer',
                                'qris'     => 'QRIS',
                                'piutang'  => 'Piutang',
                                default    => strtoupper((string) $order->payment_method),
                            };

                            [$stLabel, $stBg, $stColor] = match ($order->status) {
                                'menunggu_konfirmasi', 'dikonfirmasi' => ['Baru', '#fef3c7', '#92400e'],
                                'diproses'   => ['Diproses', '#e0f2fe', '#0369a1'],
                                'dikirim'    => ['Diantar', '#f3e8ff', '#7e22ce'],
                                'selesai'    => ['Selesai', '#dcfce7', '#15803d'],
                                'dibatalkan' => ['Dibatalkan', '#fee2e2', '#b91c1c'],
                                default      => [$order->statusLabel(), '#f1f5f9', '#475569'],
                            };

                            [$nextStatus, $nextLabel] = match (true) {
                                in_array($order->status, ['menunggu_konfirmasi', 'dikonfirmasi'], true) => ['diproses', 'Tandai Diproses'],
                                $order->status === 'diproses' && $order->delivery_method === 'diantar' => ['dikirim', 'Tandai Diantar'],
                                $order->status === 'diproses' && $order->delivery_method === 'ambil_sendiri' => ['selesai', 'Tandai Selesai'],
                                $order->status === 'dikirim' => ['selesai', 'Tandai Selesai'],
                                default => [null, null],
                            };
                            $isOrderFree = $order->isFreeOrder();
                            $itemCodes = $order->items
                                ->pluck('product_code')
                                ->filter(fn ($code) => str_starts_with((string) $code, 'TY-') || strtolower((string) $code) === 'free')
                                ->unique()
                                ->values()
                                ->all();
                            if ($isOrderFree && empty($itemCodes)) {
                                $itemCodes = ['free'];
                            }

                            $invDigits = preg_replace('/\D/', '', (string) $order->order_number);
                            $orderInvNum = $order->invoice_number ?: ('NOTA/TOYA/'.($order->created_at ?? now())->format('Y/m').'/'.str_pad($invDigits ?: (string) $order->id, 4, '0', STR_PAD_LEFT));
                            $orderDateFormatted = ($order->invoice_date ?? $order->created_at ?? now())->format('d-m-Y');
                            $kasirName = auth()->user()?->name ?? 'Admin TOYA';

                            $notaItems = [];
                            if ($order->qty_isi_ulang > 0 && $order->qty_galon_baru > 0) {
                                $priceIsi = $order->price_isi_ulang ?: ($order->unit_price ?: 7000);
                                $notaItems[] = [
                                    'name' => 'Isi Ulang',
                                    'qty' => $order->qty_isi_ulang,
                                    'price' => $priceIsi,
                                    'subtotal' => $order->qty_isi_ulang * $priceIsi,
                                ];
                                $priceGalon = $order->price_galon_baru ?: 45000;
                                $notaItems[] = [
                                    'name' => 'Beli Kemasan Galon',
                                    'qty' => $order->qty_galon_baru,
                                    'price' => $priceGalon,
                                    'subtotal' => $order->qty_galon_baru * $priceGalon,
                                ];
                            } elseif ($order->qty_galon_baru > 0) {
                                $priceGalon = $order->price_galon_baru ?: ($order->unit_price ?: 45000);
                                $notaItems[] = [
                                    'name' => 'Beli Kemasan Galon',
                                    'qty' => $order->qty_galon_baru,
                                    'price' => $priceGalon,
                                    'subtotal' => $order->qty_galon_baru * $priceGalon,
                                ];
                            } else {
                                $qty = max(1, (int) ($order->qty_isi_ulang ?: $order->quantity));
                                $price = $order->unit_price ?: ($qty > 0 ? (int) round($order->total / $qty) : 7000);
                                $notaItems[] = [
                                    'name' => 'Isi Ulang',
                                    'qty' => $qty,
                                    'price' => $price,
                                    'subtotal' => $qty * $price,
                                ];
                            }

                            $hasValidOrderCustName = ! empty($order->customer_name) && ! preg_match('/^CU-\d+$/i', trim((string) $order->customer_name));
                            $hasValidCustomerCustName = $order->customer?->name && ! preg_match('/^CU-\d+$/i', trim((string) $order->customer->name));

                            $resolvedCustomerName = $hasValidOrderCustName
                                ? $order->customer_name
                                : ($hasValidCustomerCustName ? $order->customer->name : ($order->customer_name ?: 'Pelanggan'));

                            $orderDateOnly = $order->created_at ? $order->created_at->toDateString() : now()->toDateString();
                            $queueNo = \App\Models\Order::whereDate('created_at', $orderDateOnly)
                                ->where('id', '<=', $order->id)
                                ->count();
                            if ($queueNo <= 0) {
                                $queueNo = 1;
                            }

                            $payLabel = match(strtolower((string)$order->payment_method)) {
                                'cod', 'tunai' => 'Cash',
                                'transfer' => 'Transfer',
                                'qris' => 'QRIS',
                                'piutang' => 'Piutang',
                                default => strtoupper((string)$order->payment_method),
                            };

                            $effectivePaid = ($order->payment_status === 'lunas' || $order->status === 'selesai')
                                ? (int) ($order->paid_amount ?: $order->total)
                                : (int) $order->effectivePaidAmount();
                            $kembali = max(0, $effectivePaid - (int) $order->total);

                            $itemsSubtotal = 0;
                            foreach ($notaItems as $it) {
                                $itemsSubtotal += $it['subtotal'];
                            }
                            if ($itemsSubtotal <= 0) {
                                $itemsSubtotal = max(0, (int) $order->total - (int) $order->shipping_cost);
                            }

                            $depotAddress = $notaDepotAddress;
                            $storePhone = $notaStorePhone;

                            $notaData = [
                                'order_number' => $order->order_number,
                                'invoice_number' => $orderInvNum,
                                'queue_no' => $queueNo,
                                'date_str' => ($order->created_at ?? now())->translatedFormat('d M Y'),
                                'time_str' => ($order->created_at ?? now())->format('H:i'),
                                'customer_name' => $resolvedCustomerName,
                                'customer_phone' => $order->resolvedRealPhone() ?? '',
                                'operator' => $kasirName,
                                'courier_name' => $order->courier_name ?: ($order->delivery_method === 'ambil_sendiri' ? 'Ambil Sendiri' : 'Belum ditentukan'),
                                'delivery_method' => $order->delivery_method,
                                'delivery_method_label' => $order->delivery_method === 'diantar' ? 'Diantar' : 'Ambil Sendiri',
                                'destination' => $order->service_area ?: ($order->address ?: '-'),
                                'items' => $notaItems,
                                'subtotal' => $itemsSubtotal,
                                'shipping_cost' => (int) $order->shipping_cost,
                                'total' => (int) $order->total,
                                'total_formatted' => number_format($order->total, 0, ',', '.'),
                                'payment_method_label' => $payLabel,
                                'paid_amount' => $effectivePaid,
                                'change_amount' => $kembali,
                                'remaining_receivable' => (int) $order->remainingReceivable(),
                                'depot_address' => $depotAddress,
                                'store_phone' => $storePhone,
                                'footer_text' => $notaFooterText,
                                'payment_status' => $order->payment_status,
                                'wa_url' => $order->whatsappNotaUrl(),
                                'print_url' => route('admin.orders.print-invoice', ['order' => $order->id, 'format' => 'thermal58']),
                            ];
                        @endphp

                        <tr class="ord-data-row">
                            <td style="text-align:center;color:#64748b;font-weight:600;font-size:11.5px;padding:8px 4px;width:34px;">
                                {{ ($orders->firstItem() ?? 1) + $loop->index }}
                            </td>
                            <td style="white-space:nowrap;">
                                <a href="{{ route('admin.orders.show', $order) }}"
                                   class="ord-num-link"
                                   title="Lihat Detail, Nota Resmi & Kirim WhatsApp">
                                    {{ $order->order_number }}
                                </a>
                            </td>
                            <td style="white-space:nowrap;">
                                @if($order->customer?->customer_code)
                                    <span class="qck-cust-id" style="font-size:10px;padding:1px 5px;">{{ $order->customer->customer_code }}</span>
                                @else
                                    <span style="color:#94a3b8;font-size:11px;">-</span>
                                @endif
                            </td>
                            <td>
                                <div style="font-weight:600;color:#0f172a;font-size:12px;line-height:1.25;max-width:140px;word-break:break-word;" title="WA: {{ $order->customer_phone }}">
                                    {{ $resolvedCustomerName }}
                                </div>
                                @if($order->customer?->genderLabel())
                                    <div style="font-size:10.5px;color:#64748b;margin-top:2px;">
                                        {{ $order->customer->genderLabel() }}
                                    </div>
                                @endif
                            </td>
                            <td>
                                <div style="font-size:11.5px;line-height:1.25;max-width:135px;">
                                    {{ $orderItemsText }}
                                </div>
                                @if(! empty($itemCodes))
                                    <div style="margin-top:2px;display:flex;gap:3px;flex-wrap:wrap;">
                                        @foreach($itemCodes as $itemCode)
                                            <span class="qck-cust-id" style="font-size:9.5px;padding:0 4px;">{{ $itemCode }}</span>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td>
                                <div style="font-size:11.5px;font-weight:600;color:#0f172a;">{{ $order->delivery_method === 'diantar' ? 'Antar' : 'Ambil' }}</div>
                                @if($order->delivery_method === 'diantar')
                                    @php
                                        $pengantarName = $order->courier_name && $order->courier_name !== 'Belum ditentukan' ? $order->courier_name : 'Belum ditentukan';
                                    @endphp
                                    <div style="font-size:10.5px;color:#0284c7;font-weight:600;margin-top:2px;" title="Pengantar / Kurir">
                                        Pengantar: {{ $pengantarName }}
                                        <span class="sr-only">Kurir: {{ $pengantarName }}</span>
                                    </div>
                                @endif
                            </td>
                            <td style="white-space:nowrap;" title="Status Bayar: {{ $order->paymentStatusLabel() }}">
                                <div style="font-weight:500;font-size:11.5px;">{{ $payShortLabel }}</div>
                                @if($order->payment_status !== 'lunas')
                                    @php
                                        $isOverdue = $order->isOverdueReceivable(30);
                                        $daysOverdue = $order->receivableDaysCount();
                                    @endphp
                                    @if($isOverdue)
                                        <span class="ord-status-pill" style="background:#fef2f2;color:#b91c1c;border:1px solid #f87171;font-size:9.5px;padding:1px 5px;margin-top:2px;display:inline-flex;align-items:center;gap:2px;font-weight:700;" title="Menunggak {{ $daysOverdue }} hari (> 1 bulan)">
                                            ⚠️ Piutang ({{ $daysOverdue }}h)
                                        </span>
                                    @else
                                        <span class="ord-status-pill" style="background:#fee2e2;color:#b91c1c;font-size:10px;padding:1px 6px;margin-top:2px;display:inline-block;font-weight:700;">
                                            Piutang
                                        </span>
                                    @endif
                                @else
                                    @if($isOrderFree)
                                        <span style="font-size:10.5px;color:#059669;font-weight:600;">Gratis</span>
                                    @else
                                        <span style="font-size:10.5px;color:#16a34a;font-weight:600;">Lunas</span>
                                    @endif
                                @endif
                            </td>
                            <td style="font-weight:700;color:#0f172a;white-space:nowrap;font-size:12px;">
                                @if($isOrderFree)
                                    <span style="color:#059669;font-weight:700;">Free (Rp 0)</span>
                                @else
                                    Rp {{ number_format($order->total, 0, ',', '.') }}
                                @endif
                            </td>
                            <td>
                                <span class="ord-status-pill"
                                      style="background:{{ $stBg }};color:{{ $stColor }};font-size:10.5px;padding:2px 7px;"
                                      title="Status: {{ $order->statusLabel() }}">
                                    {{ $stLabel }}
                                </span>
                                <div style="font-size:10px;color:#64748b;margin-top:2px;font-weight:500;display:flex;align-items:center;gap:2px;" title="Waktu update status: {{ $order->currentStatusTime() }}">
                                    <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" style="opacity:0.75;">
                                        <circle cx="12" cy="12" r="10"></circle>
                                        <polyline points="12 6 12 12 16 14"></polyline>
                                    </svg>
                                    <span>{{ $order->currentStatusTime() }}</span>
                                </div>
                            </td>
                            <td>
                                <div class="ord-actions-wrap">
                                    @if($canEditOrder && $order->payment_status !== 'lunas' && $order->status !== 'dibatalkan')
                                        <button type="button"
                                                class="ord-btn-pay"
                                                title="Terima Pembayaran Cepat"
                                                onclick="openReceivePaymentModal({{ json_encode([
                                                    'id' => $order->id,
                                                    'order_number' => $order->order_number,
                                                    'customer_name' => $resolvedCustomerName,
                                                    'total' => (int) $order->total,
                                                    'total_formatted' => number_format($order->total, 0, ',', '.'),
                                                    'payment_method' => $order->payment_method,
                                                    'action_url' => route('admin.orders.payment', $order),
                                                ]) }})">
                                            Terima bayar
                                        </button>
                                        @if($order->receivableReminderWhatsAppUrl())
                                            <a href="{{ $order->receivableReminderWhatsAppUrl() }}"
                                               target="_blank"
                                               rel="noopener"
                                               class="ord-btn-wa"
                                               title="Kirim pengingat tagihan piutang via WhatsApp">
                                                <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor">
                                                    <path d="M12.04 2c-5.46 0-9.91 4.45-9.91 9.91 0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.816 9.816 0 0 0 12.04 2zm.01 1.67c4.54 0 8.24 3.7 8.24 8.24 0 2.2-.86 4.28-2.42 5.84-1.56 1.56-3.64 2.42-5.84 2.42-1.44 0-2.86-.38-4.12-1.13l-.3-.18-3.06.8.82-2.98-.19-.31a8.18 8.18 0 0 1-1.25-4.46c0-4.54 3.7-8.24 8.24-8.24zm-3.61 4.15c-.2 0-.44.07-.67.33-.23.26-.88.86-.88 2.1s.9 2.44 1.02 2.61c.13.16 1.74 2.76 4.28 3.79.61.24 1.08.39 1.45.51.61.2 1.17.17 1.61.1.49-.07 1.52-.62 1.73-1.22.21-.6.21-1.12.15-1.22-.06-.11-.23-.17-.48-.3s-1.52-.75-1.75-.84c-.24-.08-.41-.13-.58.13-.17.26-.67.84-.82 1.01-.15.17-.3.19-.55.07-.25-.13-1.07-.39-2.03-1.25-.75-.67-1.26-1.5-1.41-1.75-.15-.26-.02-.39.11-.52.11-.11.25-.3.38-.44.13-.15.17-.26.25-.43.08-.17.04-.33-.02-.46-.06-.13-.58-1.41-.8-1.93-.21-.51-.43-.44-.59-.45l-.5-.01z"/>
                                                </svg>
                                                <span>Tagih WA</span>
                                            </a>
                                        @endif
                                    @endif

                                    @if($canEditOrder && $nextStatus)
                                        <form action="{{ route('admin.orders.quick-status', $order) }}" method="POST" style="margin:0;">
                                            @csrf
                                            <input type="hidden" name="status" value="{{ $nextStatus }}">
                                            <button type="submit"
                                                    class="ord-btn-advance ord-btn-advance-{{ $nextStatus }}"
                                                    title="{{ $nextLabel }}"
                                                    aria-label="{{ $nextLabel }}">
                                                @if($nextStatus === 'diproses')
                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <circle cx="12" cy="12" r="3"></circle>
                                                        <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
                                                    </svg>
                                                @elseif($nextStatus === 'dikirim')
                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <rect x="1" y="3" width="15" height="13"></rect>
                                                        <polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon>
                                                        <circle cx="5.5" cy="18.5" r="2.5"></circle>
                                                        <circle cx="18.5" cy="18.5" r="2.5"></circle>
                                                    </svg>
                                                @else
                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <polyline points="20 6 9 17 4 12"></polyline>
                                                    </svg>
                                                @endif
                                                <span class="sr-only">{{ $nextLabel }}</span>
                                            </button>
                                        </form>
                                    @endif

                                    <button type="button"
                                            class="ord-btn-receipt"
                                            title="Nota (Lihat & Cetak)"
                                            aria-label="Nota"
                                            onclick="openNotaModal({{ json_encode($notaData) }})">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <polyline points="6 9 6 2 18 2 18 9"></polyline>
                                            <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                                            <rect x="6" y="14" width="12" height="8"></rect>
                                        </svg>
                                        <span class="sr-only">Nota</span>
                                    </button>

                                    <a href="{{ route('admin.orders.show', $order) }}"
                                       class="ord-btn-icon ord-btn-icon-detail"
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

                                    @if($canEditOrder)
                                        <button type="button"
                                                class="ord-btn-icon ord-btn-icon-edit"
                                                onclick="toggleEditOrder({{ $order->id }})"
                                                title="Ubah"
                                                aria-label="Ubah">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M12 20h9"/>
                                                <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                                            </svg>
                                            <span class="sr-only">Ubah</span>
                                        </button>
                                    @endif

                                    @if($canDeleteOrder)
                                        <form id="deleteOrderForm-{{ $order->id }}" action="{{ route('admin.orders.destroy', $order) }}" method="POST" style="margin:0;display:inline-block;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button"
                                                    class="ord-btn-icon ord-btn-icon-delete"
                                                    title="Hapus"
                                                    aria-label="Hapus"
                                                    onclick="openConfirmModal(document.getElementById('deleteOrderForm-{{ $order->id }}'), 'Hapus Pesanan {{ $order->order_number }}?', 'Data pesanan a.n. {{ addslashes($order->customer_name) }} akan dihapus secara permanen dari database.')">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <polyline points="3 6 5 6 21 6"/>
                                                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                                    <line x1="10" y1="11" x2="10" y2="17"/>
                                                    <line x1="14" y1="11" x2="14" y2="17"/>
                                                </svg>
                                                <span class="sr-only">Hapus</span>
                                            </button>
                                        </form>
                                    @endif
                                </div>

                                {{-- Tombol Panah Expand Detail (hanya tampil di Mobile ≤768px) --}}
                                <button type="button"
                                        class="ord-mob-toggle-btn"
                                        onclick="toggleMobileOrderDetail({{ $order->id }}, this)"
                                        aria-expanded="false"
                                        aria-label="Lihat detail pesanan"
                                        title="Lihat detail">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <polyline points="6 9 12 15 18 9"></polyline>
                                    </svg>
                                </button>
                            </td>
                        </tr>

                        {{-- Baris Expand Detail Khusus Mobile (≤768px) --}}
                        <tr id="ordMobDetail-{{ $order->id }}" class="ord-mobile-detail-row">
                            <td colspan="10" class="ord-mobile-detail-cell">
                                <div class="ord-mob-detail-grid">
                                    <div>
                                        <div class="ord-mob-detail-lbl">No. Pesanan</div>
                                        <div class="ord-mob-detail-val">
                                            <a href="{{ route('admin.orders.show', $order) }}" class="ord-num-link">{{ $order->order_number }}</a>
                                        </div>
                                    </div>
                                    <div>
                                        <div class="ord-mob-detail-lbl">ID Pelanggan</div>
                                        <div class="ord-mob-detail-val">{{ $order->customer?->customer_code ?: '-' }}</div>
                                    </div>
                                    <div>
                                        <div class="ord-mob-detail-lbl">Antar / Ambil</div>
                                        <div class="ord-mob-detail-val">
                                            {{ $order->delivery_method === 'diantar' ? 'Antar' : 'Ambil' }}
                                            @if($order->delivery_method === 'diantar')
                                                <span style="color:#0284c7;font-weight:600;">({{ $order->courier_name && $order->courier_name !== 'Belum ditentukan' ? $order->courier_name : 'Belum ditentukan' }})</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div>
                                        <div class="ord-mob-detail-lbl">Pembayaran</div>
                                        <div class="ord-mob-detail-val">
                                            {{ $payShortLabel }} &middot;
                                            @if($order->payment_status !== 'lunas')
                                                <span style="color:#dc2626;">Piutang</span>
                                            @elseif($isOrderFree)
                                                <span style="color:#059669;">Gratis</span>
                                            @else
                                                <span style="color:#16a34a;">Lunas</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                                <div class="ord-mob-detail-actions">
                                    @if($canEditOrder && $order->payment_status !== 'lunas' && $order->status !== 'dibatalkan')
                                        <button type="button"
                                                class="ord-btn-pay"
                                                onclick="openReceivePaymentModal({{ json_encode([
                                                    'id' => $order->id,
                                                    'order_number' => $order->order_number,
                                                    'customer_name' => $resolvedCustomerName,
                                                    'total' => (int) $order->total,
                                                    'total_formatted' => number_format($order->total, 0, ',', '.'),
                                                    'payment_method' => $order->payment_method,
                                                    'action_url' => route('admin.orders.payment', $order),
                                                ]) }})">
                                            Terima bayar
                                        </button>
                                    @endif
                                    <button type="button"
                                            class="ord-btn-receipt"
                                            style="width:auto;padding:0 10px;gap:4px;font-size:11.5px;font-weight:600;"
                                            onclick="openNotaModal({{ json_encode($notaData) }})">
                                        Nota
                                    </button>
                                    <a href="{{ route('admin.orders.show', $order) }}"
                                       class="ord-btn-icon ord-btn-icon-detail"
                                       style="width:auto;padding:0 10px;gap:4px;font-size:11.5px;font-weight:600;">
                                        Detail
                                    </a>
                                    @if($canEditOrder)
                                        <button type="button"
                                                class="ord-btn-icon ord-btn-icon-edit"
                                                style="width:auto;padding:0 10px;gap:4px;font-size:11.5px;font-weight:600;"
                                                onclick="toggleEditOrder({{ $order->id }})">
                                            Ubah
                                        </button>
                                    @endif
                                    @if($canDeleteOrder)
                                        <button type="button"
                                                class="ord-btn-icon ord-btn-icon-delete"
                                                style="width:auto;padding:0 10px;gap:4px;font-size:11.5px;font-weight:600;"
                                                onclick="openConfirmModal(document.getElementById('deleteOrderForm-{{ $order->id }}'), 'Hapus Pesanan {{ $order->order_number }}?', 'Data pesanan a.n. {{ addslashes($order->customer_name) }} akan dihapus secara permanen dari database.')">
                                            Hapus
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>

                        {{-- Baris Edit Inline Saat Klik "Ubah" --}}
                        @if($canEditOrder)
                            <tr id="editOrderRow-{{ $order->id }}" style="display:none;background:#f8fafc;">
                                <td colspan="11" style="padding:16px 18px;">
                                    <form action="{{ route('admin.orders.update', $order) }}" method="POST">
                                        @csrf
                                        @method('PUT')

                                        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;margin-bottom:12px;">
                                            <div style="font-size:13.5px;font-weight:700;color:#0f172a;">
                                                Ubah Data Pesanan: {{ $order->order_number }}
                                            </div>
                                            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                                                <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-sm btn-outline" style="background:#ffffff;">
                                                    Detail & Nota
                                                </a>
                                                <a href="{{ $order->whatsappNotaUrl() }}" target="_blank" rel="noopener" class="btn btn-sm" style="background:#25D366;color:#ffffff;border-color:#25D366;">
                                                    Kirim Nota WA
                                                </a>
                                            </div>
                                        </div>

                                        <div class="grid-3" style="margin-bottom:8px;">
                                            <div>
                                                <label class="form-label">ID Pelanggan</label>
                                                <input type="text" name="customer_code" class="form-control" value="{{ $order->customer?->customer_code }}" placeholder="Mis. CU-10066">
                                            </div>
                                            <div>
                                                <label class="form-label">Nama Pelanggan *</label>
                                                <input type="text" name="customer_name" class="form-control" value="{{ $order->customer_name }}" required>
                                            </div>
                                            <div>
                                                <label class="form-label">Jenis Kelamin</label>
                                                <select name="customer_gender" class="form-control">
                                                    <option value="">-- Belum diisi --</option>
                                                    <option value="laki_laki" {{ $order->customer?->gender === 'laki_laki' ? 'selected' : '' }}>Laki-laki</option>
                                                    <option value="perempuan" {{ $order->customer?->gender === 'perempuan' ? 'selected' : '' }}>Perempuan</option>
                                                </select>
                                            </div>
                                        </div>

                                        <div class="grid-3" style="margin-bottom:8px;">
                                            <div>
                                                <label class="form-label">Nomor WhatsApp *</label>
                                                <input type="text" name="customer_phone" class="form-control" value="{{ $order->customer_phone }}" required>
                                            </div>
                                            <div>
                                                <label class="form-label">Jumlah Isi Ulang *</label>
                                                <input type="number" name="qty_isi_ulang" class="form-control" value="{{ $order->qty_isi_ulang }}" min="0" required>
                                            </div>
                                            <div>
                                                <label class="form-label">Jumlah Beli Kemasan *</label>
                                                <input type="number" name="qty_galon_baru" class="form-control" value="{{ $order->qty_galon_baru }}" min="0" required>
                                            </div>
                                        </div>

                                        <div class="grid-4" style="margin-bottom:8px;">
                                            <div>
                                                <label class="form-label">Metode Pengiriman *</label>
                                                <select name="delivery_method" class="form-control">
                                                    <option value="diantar" {{ $order->delivery_method === 'diantar' ? 'selected' : '' }}>Antar (Diantar Kurir)</option>
                                                    <option value="ambil_sendiri" {{ $order->delivery_method === 'ambil_sendiri' ? 'selected' : '' }}>Ambil Sendiri</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="form-label">Desa / Kecamatan</label>
                                                <select name="service_area" class="form-control">
                                                    <option value="">-- Pilih Area --</option>
                                                    @foreach($serviceAreas as $area)
                                                        <option value="{{ $area }}" {{ $order->service_area === $area ? 'selected' : '' }}>{{ $area }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div>
                                                <label class="form-label">Metode Pembayaran</label>
                                                <select name="payment_method" class="form-control" onchange="handleEditPayMethodChange(this)">
                                                    <option value="cod" {{ $order->payment_method === 'cod' ? 'selected' : '' }}>COD</option>
                                                    <option value="tunai" {{ $order->payment_method === 'tunai' ? 'selected' : '' }}>Tunai</option>
                                                    <option value="transfer" {{ $order->payment_method === 'transfer' ? 'selected' : '' }}>Transfer Bank</option>
                                                    <option value="qris" {{ $order->payment_method === 'qris' ? 'selected' : '' }}>QRIS</option>
                                                    <option value="piutang" {{ $order->payment_method === 'piutang' ? 'selected' : '' }}>Piutang</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="form-label">Status Pesanan</label>
                                                <select name="status" class="form-control">
                                                    @foreach(\App\Models\Order::STATUSES as $stKey => $stLabelOpt)
                                                        <option value="{{ $stKey }}" {{ $order->status === $stKey ? 'selected' : '' }}>{{ $stLabelOpt }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>

                                        <div class="grid-4" style="margin-bottom:10px;">
                                            <div>
                                                <label class="form-label">Kurir / Pengantar</label>
                                                <select name="courier_name" class="form-control">
                                                    <option value="">Belum ditentukan</option>
                                                    @foreach($courierOptions as $courierOpt)
                                                        <option value="{{ $courierOpt }}" {{ $order->courier_name === $courierOpt ? 'selected' : '' }}>{{ $courierOpt }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div>
                                                <label class="form-label">Alamat Pengantaran</label>
                                                <input type="text" name="address" class="form-control" value="{{ $order->address }}">
                                            </div>
                                            <div>
                                                <label class="form-label">Status Pembayaran</label>
                                                <select name="payment_status" class="form-control">
                                                    <option value="belum_dibayar" {{ $order->payment_status === 'belum_dibayar' ? 'selected' : '' }}>Piutang</option>
                                                    <option value="sebagian" {{ $order->payment_status === 'sebagian' ? 'selected' : '' }}>Piutang Sebagian</option>
                                                    <option value="lunas" {{ $order->payment_status === 'lunas' ? 'selected' : '' }}>Sudah Lunas</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="form-label">Catatan</label>
                                                <input type="text" name="notes" class="form-control" value="{{ $order->notes }}">
                                            </div>
                                        </div>

                                        <div style="display:flex;gap:8px;justify-content:flex-end;">
                                            <button type="button" class="btn btn-sm btn-outline" onclick="toggleEditOrder({{ $order->id }})">Batal</button>
                                            <button type="submit" class="btn btn-sm btn-primary">Simpan Perubahan</button>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        @endif
                    @endforeach
                </tbody>
            </table>
        </div>

        @if($orders->hasPages())
            <div style="padding:14px 18px;border-top:1px solid #f1f5f9;">
                {{ $orders->links() }}
            </div>
        @endif
    @endif
</div>

<script>
    function toggleEditOrder(orderId) {
        const row = document.getElementById('editOrderRow-' + orderId);
        if (!row) return;
        row.style.display = row.style.display === 'none' ? 'table-row' : 'none';
    }

    function toggleMobileOrderDetail(orderId, btn) {
        const detailRow = document.getElementById('ordMobDetail-' + orderId);
        if (!detailRow) return;
        const willOpen = !detailRow.classList.contains('is-open');
        detailRow.classList.toggle('is-open', willOpen);
        if (btn) {
            btn.classList.toggle('is-open', willOpen);
            btn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        }
    }

    function handleEditPayMethodChange(selectEl) {
        const form = selectEl.closest('form');
        if (!form) return;
        const statusSelect = form.querySelector('select[name="payment_status"]');
        if (!statusSelect) return;
        if (selectEl.value === 'piutang') {
            statusSelect.value = 'belum_dibayar';
        } else if (selectEl.value === 'cod') {
            if (statusSelect.value === 'lunas') {
                statusSelect.value = 'belum_dibayar';
            }
        }
    }

    function toggleNewOrderPanel(forceState, targetStatus) {
        const modal = document.getElementById('newOrderCard');
        if (!modal) return;
        const willOpen = typeof forceState === 'boolean' ? forceState : modal.style.display === 'none';
        modal.style.display = willOpen ? 'flex' : 'none';
        document.body.style.overflow = willOpen ? 'hidden' : '';
        if (willOpen && targetStatus) {
            setQuickOrderStatus(targetStatus);
        }
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const modal = document.getElementById('newOrderCard');
            if (modal && modal.style.display !== 'none') {
                toggleNewOrderPanel(false);
            }
        }
    });

    function setQuickOrderStatus(status) {
        const input = document.getElementById('qckOrderStatusInput');
        const btnSelesai = document.getElementById('qckBtnStatusSelesai');
        const btnProses = document.getElementById('qckBtnStatusProses');
        const checkSelesai = document.getElementById('qckStatusCheckSelesai');
        const checkProses = document.getElementById('qckStatusCheckProses');
        const hint = document.getElementById('qckStatusHint');
        const saveBtn = document.getElementById('qckSubmitBtn');
        const cardTitle = document.getElementById('qckCardTitle');

        if (!input) return;
        input.value = status;
        const isSelesai = status === 'selesai';

        if (btnSelesai) btnSelesai.classList.toggle('active', isSelesai);
        if (btnProses) btnProses.classList.toggle('active', !isSelesai);
        if (checkSelesai) checkSelesai.textContent = isSelesai ? '✓ ' : '';
        if (checkProses) checkProses.textContent = !isSelesai ? '✓ ' : '';

        if (hint) {
            if (isSelesai) {
                hint.style.color = '#059669';
                hint.innerHTML = '<b>Langsung Selesai:</b> Pesanan langsung berstatus Selesai tanpa antrean kirim. Cocok untuk input kemarin atau transaksi beres.';
            } else {
                hint.style.color = '#1d6fe8';
                hint.innerHTML = '<b>Masuk Antrean:</b> Pesanan masuk daftar kerja untuk diproses dan diantar oleh kurir.';
            }
        }

        if (saveBtn) {
            if (isSelesai) {
                saveBtn.textContent = '✓ Simpan (Langsung Selesai)';
                saveBtn.classList.add('is-completed');
            } else {
                saveBtn.textContent = 'Simpan & Masuk Antrean';
                saveBtn.classList.remove('is-completed');
            }
        }

        const subtitle = document.getElementById('qckStatusSubtitle');
        if (subtitle) {
            subtitle.textContent = isSelesai ? '(Langsung Selesai)' : '(Perlu Pengantaran)';
            subtitle.style.color = isSelesai ? '#059669' : '#1d6fe8';
        }
    }

    function setQuickCustomerMode(mode) {
        const modeInput = document.getElementById('qckCustomerModeInput');
        const paneExisting = document.getElementById('qckPaneExisting');
        const paneNew = document.getElementById('qckPaneNew');
        if (!modeInput || !paneExisting || !paneNew) return;

        modeInput.value = mode;
        paneExisting.style.display = mode === 'existing' ? 'block' : 'none';
        paneNew.style.display = mode === 'new' ? 'block' : 'none';

        document.querySelectorAll('[data-customer-mode]').forEach((btn) => {
            const btnMode = btn.getAttribute('data-customer-mode');
            const isActive = btnMode === mode;
            btn.classList.toggle('active', isActive);
            btn.textContent = (isActive ? '✓ ' : '') + (btnMode === 'existing' ? 'Pelanggan lama' : 'Pelanggan baru');
        });
    }

    function filterQuickCustomers() {
        const searchInput = document.getElementById('qckCustomerSearch');
        const query = searchInput ? searchInput.value.trim().toLowerCase() : '';
        const items = document.querySelectorAll('#qckCustomerList .qck-cust-item');
        let visibleCount = 0;

        items.forEach((item) => {
            const text = (item.getAttribute('data-name') || '') + ' '
                + (item.getAttribute('data-phone') || '') + ' '
                + (item.getAttribute('data-code') || '') + ' '
                + (item.getAttribute('data-gender') || '');
            const matches = query !== '' && text.includes(query);
            const showItem = matches || item.classList.contains('active');
            item.style.display = showItem ? 'block' : 'none';
            if (matches) visibleCount++;
        });

        const noMatchEl = document.getElementById('qckNoCustomerMatch');
        if (noMatchEl) {
            noMatchEl.style.display = (query !== '' && visibleCount === 0) ? 'block' : 'none';
        }
    }

    function setQuickCustomerGender(gender) {
        const input = document.getElementById('qckCustomerGenderInput');
        if (!input) return;

        const nextVal = input.value === gender ? '' : gender;
        input.value = nextVal;

        const labels = {
            laki_laki: 'Laki-laki',
            perempuan: 'Perempuan',
        };

        document.querySelectorAll('[data-customer-gender]').forEach((btn) => {
            const val = btn.getAttribute('data-customer-gender');
            const isActive = val === nextVal;
            btn.classList.toggle('active', isActive);
            btn.textContent = (isActive ? '✓ ' : '') + (labels[val] || val);
        });
    }

    function selectQuickCustomer(btn) {
        document.querySelectorAll('#qckCustomerList .qck-cust-item').forEach((item) => {
            item.classList.remove('active');
            item.style.display = 'none';
        });
        btn.classList.add('active');
        btn.style.display = 'block';

        const noMatchEl = document.getElementById('qckNoCustomerMatch');
        if (noMatchEl) {
            noMatchEl.style.display = 'none';
        }

        const searchInput = document.getElementById('qckCustomerSearch');
        const nameEl = btn.querySelector('.qck-cust-name');
        if (searchInput && nameEl) {
            searchInput.value = nameEl.textContent.trim();
        }

        const hiddenId = document.getElementById('qckSelectedCustomerIdInput');
        if (hiddenId) {
            hiddenId.value = btn.getAttribute('data-id') || '';
        }

        const areaSelect = document.getElementById('qckServiceArea');
        const addressInput = document.getElementById('qckAddress');
        const custArea = btn.getAttribute('data-area') || '';
        const custAddr = btn.getAttribute('data-address') || '';
        if (areaSelect && custArea !== '') {
            areaSelect.value = custArea;
        }
        if (addressInput && custAddr !== '') {
            addressInput.value = custAddr;
        }
    }

    function setQuickOrderDate(isoDate) {
        const input = document.getElementById('qckOrderDateInput');
        if (!input) return;
        input.value = isoDate;
        syncQuickDateButtons();
        if (isoDate === @json($yesterdayIso ?? now()->subDay()->toDateString())) {
            setQuickOrderStatus('selesai');
        }
    }

    function syncQuickDateButtons() {
        const input = document.getElementById('qckOrderDateInput');
        const btnToday = document.getElementById('qckBtnToday');
        const btnYesterday = document.getElementById('qckBtnYesterday');
        if (!input || !btnToday || !btnYesterday) return;

        btnToday.classList.toggle('active', input.value === @json($todayIso ?? now()->toDateString()));
        btnYesterday.classList.toggle('active', input.value === @json($yesterdayIso ?? now()->subDay()->toDateString()));
    }

    function stepQuickQty(delta) {
        const input = document.getElementById('qckQtyInput');
        if (!input) return;
        const current = parseInt(input.value || '1', 10) || 1;
        input.value = Math.max(1, Math.min(1000, current + delta));
        updateQuickTotal();
    }

    function toggleMoreInventoryPrices() {
        const drawer = document.getElementById('qckExtraPricesDrawer');
        const btn = document.getElementById('qckToggleMorePricesBtn');
        const label = document.getElementById('qckToggleMorePricesLabel');
        if (!drawer || !btn) return;

        const isHidden = drawer.style.display === 'none' || drawer.style.display === '';
        drawer.style.display = isHidden ? 'grid' : 'none';
        btn.classList.toggle('open', isHidden);
        btn.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
        if (label) {
            const count = drawer.getAttribute('data-extra-count') || '';
            label.textContent = isHidden
                ? 'Tutup harga lainnya'
                : ('Harga lainnya' + (count ? ' (' + count + ')' : ''));
        }
    }

    function syncPayMethodButtons(activeMethod) {
        const labels = {
            tunai: 'Cash',
            transfer: 'Transfer',
            qris: 'QRIS',
            piutang: 'Piutang',
        };

        document.querySelectorAll('[data-pay-method]').forEach((btn) => {
            const val = btn.getAttribute('data-pay-method');
            const isActive = activeMethod !== null && val === activeMethod;
            btn.classList.toggle('active', isActive);
            btn.textContent = (isActive ? '✓ ' : '') + (labels[val] || val);
        });
    }

    function syncFreePriceButton(isActive) {
        const freeBtn = document.getElementById('qckFreePriceBtn');
        const freeInput = document.getElementById('qckIsFreeInput');
        if (freeInput) freeInput.value = isActive ? '1' : '0';
        if (!freeBtn) return;
        freeBtn.classList.toggle('active', isActive);
        freeBtn.style.background = isActive ? '#ecfdf5' : '#f0fdf4';
        freeBtn.style.borderColor = isActive ? '#10b981' : '#a7f3d0';
        freeBtn.style.color = '#047857';
        freeBtn.textContent = isActive ? '✓ Free' : 'Free';
    }

    function clearStandardPriceSelections() {
        document.querySelectorAll('[data-item-code]').forEach((btn) => {
            const btnPrice = parseInt(btn.getAttribute('data-item-price') || '0', 10);
            btn.classList.remove('active');
            const mainPriceEl = btn.querySelector('.qck-price-main');
            if (mainPriceEl) {
                mainPriceEl.textContent = 'Rp ' + btnPrice.toLocaleString('id-ID');
            }
        });
        document.querySelectorAll('[data-unit-price]').forEach((btn) => {
            const btnPrice = parseInt(btn.getAttribute('data-unit-price') || '0', 10);
            btn.classList.remove('active');
            btn.textContent = 'Rp ' + btnPrice.toLocaleString('id-ID');
        });
    }

    function setQuickFreePrice() {
        const codeInput = document.getElementById('qckItemCodeInput');
        const priceInput = document.getElementById('qckUnitPriceInput');
        const payInput = document.getElementById('qckPaymentMethodInput');
        if (codeInput) codeInput.value = '';
        if (priceInput) priceInput.value = '0';
        if (payInput) payInput.value = 'tunai';

        clearStandardPriceSelections();
        syncPayMethodButtons(null);
        syncFreePriceButton(true);

        updateQuickTotal();
    }

    function setQuickInventoryItem(code, price) {
        const codeInput = document.getElementById('qckItemCodeInput');
        const priceInput = document.getElementById('qckUnitPriceInput');
        const payInput = document.getElementById('qckPaymentMethodInput');
        if (codeInput) codeInput.value = code;
        if (priceInput) priceInput.value = String(price);
        syncFreePriceButton(false);
        syncPayMethodButtons(payInput ? (payInput.value || 'tunai') : 'tunai');

        document.querySelectorAll('[data-item-code]').forEach((btn) => {
            const btnCode = btn.getAttribute('data-item-code') || '';
            const btnPrice = parseInt(btn.getAttribute('data-item-price') || '0', 10);
            const isActive = btnCode === code;
            btn.classList.toggle('active', isActive);
            const mainPriceEl = btn.querySelector('.qck-price-main');
            if (mainPriceEl) {
                mainPriceEl.textContent = (isActive ? '✓ ' : '') + 'Rp ' + btnPrice.toLocaleString('id-ID');
            }
        });

        updateQuickTotal();
    }

    function setQuickUnitPrice(price) {
        const input = document.getElementById('qckUnitPriceInput');
        const codeInput = document.getElementById('qckItemCodeInput');
        const payInput = document.getElementById('qckPaymentMethodInput');
        if (codeInput) codeInput.value = '';
        if (!input) return;
        input.value = String(price);
        syncFreePriceButton(false);
        syncPayMethodButtons(payInput ? (payInput.value || 'tunai') : 'tunai');

        document.querySelectorAll('[data-unit-price]').forEach((btn) => {
            const btnPrice = parseInt(btn.getAttribute('data-unit-price') || '0', 10);
            const isActive = btnPrice === price;
            btn.classList.toggle('active', isActive);
            btn.textContent = (isActive ? '✓ ' : '') + 'Rp ' + btnPrice.toLocaleString('id-ID');
        });

        updateQuickTotal();
    }

    function setQuickDeliveryMethod(method) {
        const input = document.getElementById('qckDeliveryMethodInput');
        const drawer = document.getElementById('qckDeliveryFields');
        const courierField = document.getElementById('qckCourierField');
        if (!input) return;
        input.value = method;
        if (drawer) {
            drawer.style.display = method === 'diantar' ? 'block' : 'none';
        }
        if (courierField) {
            courierField.style.display = method === 'diantar' ? 'block' : 'none';
        }

        document.querySelectorAll('[data-delivery]').forEach((btn) => {
            const val = btn.getAttribute('data-delivery');
            const isActive = val === method;
            btn.classList.toggle('active', isActive);
            btn.textContent = (isActive ? '✓ ' : '') + (val === 'diantar' ? 'Antar' : 'Ambil sendiri');
        });

        if (method === 'ambil_sendiri') {
            setQuickCourier('Belum ditentukan');
            setQuickOrderStatus('selesai');
        }
    }

    function setQuickCourier(name) {
        const input = document.getElementById('qckCourierInput');
        if (!input) return;
        input.value = name;

        document.querySelectorAll('[data-courier]').forEach((btn) => {
            const val = btn.getAttribute('data-courier');
            const isActive = val === name;
            btn.classList.toggle('active', isActive);
            btn.textContent = (isActive ? '✓ ' : '') + val;
        });
    }

    function setQuickPaymentMethod(method) {
        const input = document.getElementById('qckPaymentMethodInput');
        const priceInput = document.getElementById('qckUnitPriceInput');
        const codeInput = document.getElementById('qckItemCodeInput');
        if (!input) return;
        input.value = method;

        syncFreePriceButton(false);
        syncPayMethodButtons(method);

        if (priceInput && priceInput.value === '0' && (!codeInput || !codeInput.value)) {
            priceInput.value = '';
            updateQuickTotal();
        }
    }

    function updateQuickTotal() {
        const qtyInput = document.getElementById('qckQtyInput');
        const priceInput = document.getElementById('qckUnitPriceInput');
        const freeInput = document.getElementById('qckIsFreeInput');
        const totalEl = document.getElementById('quickOrderTotalText');
        if (!qtyInput || !priceInput || !totalEl) return;

        const isFree = freeInput?.value === '1';
        if (isFree) {
            totalEl.textContent = 'Free (Rp 0)';
            return;
        }

        const qty = Math.max(1, parseInt(qtyInput.value || '1', 10) || 1);
        const unitPrice = parseInt(priceInput.value || '0', 10);

        if (!unitPrice || unitPrice <= 0) {
            totalEl.textContent = 'pilih harga dulu';
            return;
        }

        totalEl.textContent = 'Rp ' + (qty * unitPrice).toLocaleString('id-ID');
    }

    document.addEventListener('DOMContentLoaded', () => {
        updateQuickTotal();
        syncQuickDateButtons();
    });

    let currentNotaData = null;

    function wrapNotaCanvasLines(ctx, text, maxWidth) {
        const clean = String(text || '').trim();
        if (!clean) return [];
        const words = clean.split(/\s+/);
        const lines = [];
        let current = '';
        words.forEach((w) => {
            const candidate = current ? (current + ' ' + w) : w;
            if (ctx.measureText(candidate).width > maxWidth && current) {
                lines.push(current);
                current = w;
            } else {
                current = candidate;
            }
        });
        if (current) lines.push(current);
        return lines;
    }

    function generateNotaCanvas(data) {
        const scale = 2; // High-DPI 2x scale
        const width = 360;
        const padX = 20;

        const itemCount = (data.items && data.items.length) ? data.items.length : 1;
        const hasShipping = Number(data.shipping_cost || 0) > 0;
        const hasPiutang = Number(data.remaining_receivable || 0) > 0;
        const isDiantar = data.delivery_method === 'diantar' || (data.delivery_method_label && data.delivery_method_label.toLowerCase().includes('antar'));
        const footerRaw = data.footer_text || 'Terimakasih telah memilih toya';

        const measureCanvas = document.createElement('canvas');
        const measureCtx = measureCanvas.getContext('2d');
        measureCtx.font = '400 11.5px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Inter", sans-serif';
        const footerLines = wrapNotaCanvasLines(measureCtx, footerRaw, width - padX * 2);

        let height = 462 + (itemCount * 40) + (isDiantar ? 24 : 0) + (hasShipping ? 18 : 0) + (hasPiutang ? 20 : 0) + (Math.max(1, footerLines.length) - 1) * 16;

        const canvas = document.createElement('canvas');
        canvas.width = width * scale;
        canvas.height = height * scale;
        const ctx = canvas.getContext('2d');
        ctx.scale(scale, scale);
        ctx.textBaseline = 'alphabetic';

        // Background Putih Bersih
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, width, height);

        let curY = 26;

        function drawDashedLine(y) {
            ctx.save();
            ctx.beginPath();
            ctx.setLineDash([4, 4]);
            ctx.strokeStyle = '#cbd5e1';
            ctx.lineWidth = 1;
            ctx.moveTo(padX, y);
            ctx.lineTo(width - padX, y);
            ctx.stroke();
            ctx.restore();
        }

        // 1. Header Logo TOYA+
        const logoImg = document.getElementById('notaThermalLogoImg');
        if (logoImg && logoImg.complete && logoImg.naturalWidth > 0) {
            const logoW = 92;
            const logoH = Math.round((logoImg.naturalHeight / logoImg.naturalWidth) * logoW);
            ctx.drawImage(logoImg, (width - logoW) / 2, curY, logoW, logoH);
            curY += logoH + 16;
        } else {
            ctx.fillStyle = '#0077cc';
            ctx.font = '700 20px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Inter", sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText('TOYA+', width / 2, curY + 12);
            curY += 24;

            ctx.fillStyle = '#475569';
            ctx.font = '500 11.5px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Inter", sans-serif';
            ctx.fillText('Mata Air Pegunungan', width / 2, curY);
            curY += 16;
        }

        // Alamat & No Telp (Selalu center di tengah struk)
        ctx.textAlign = 'center';
        ctx.fillStyle = '#475569';
        ctx.font = '400 11px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Inter", sans-serif';
        ctx.fillText(data.depot_address || 'Jl. Wayu, Tritih, Cilacap', width / 2, curY);
        curY += 15;
        ctx.fillText(data.store_phone || '0812-0000-0000', width / 2, curY);
        curY += 12;

        // Divider
        drawDashedLine(curY);
        curY += 18;

        // 2. Metadata Dua Kolom
        ctx.font = '400 12px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Inter", sans-serif';
        ctx.fillStyle = '#1e293b';

        // Tanggal & Jam
        ctx.textAlign = 'left';
        ctx.fillText(data.date_str || '-', padX, curY);
        ctx.textAlign = 'right';
        ctx.fillText(data.time_str || '', width - padX, curY);
        curY += 17;

        // Nomor Nota
        ctx.textAlign = 'left';
        ctx.fillText('Nomor Nota', padX, curY);
        ctx.textAlign = 'right';
        ctx.fillText(data.invoice_number || data.order_number || '-', width - padX, curY);
        curY += 17;

        // ID Pesanan
        ctx.textAlign = 'left';
        ctx.fillText('ID Pesanan', padX, curY);
        ctx.textAlign = 'right';
        ctx.fillText(data.order_number || '-', width - padX, curY);
        curY += 17;

        // Nama Pelanggan
        ctx.textAlign = 'left';
        ctx.fillText('Nama Pelanggan', padX, curY);
        ctx.textAlign = 'right';
        ctx.fillText(data.customer_name || 'Pelanggan', width - padX, curY);
        curY += 17;

        // Kasir
        ctx.textAlign = 'left';
        ctx.fillText('Kasir', padX, curY);
        ctx.textAlign = 'right';
        ctx.fillText(data.operator || 'Admin TOYA', width - padX, curY);
        curY += 17;

        // Pengantar
        ctx.textAlign = 'left';
        ctx.fillText('Pengantar', padX, curY);
        ctx.textAlign = 'right';
        ctx.fillText(data.courier_name || 'Belum ditentukan', width - padX, curY);
        curY += 12;

        // Divider
        drawDashedLine(curY);
        curY += 16;

        // 3. Pengantaran & Alamat (Tengah)
        ctx.textAlign = 'center';
        ctx.font = '600 12px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Inter", sans-serif';
        ctx.fillStyle = '#0f172a';
        const deliveryLabel = (data.delivery_method_label || (data.delivery_method === 'ambil_sendiri' ? 'Ambil Sendiri' : 'Diantar'));
        ctx.fillText(deliveryLabel, width / 2, curY);
        curY += 15;

        if (isDiantar && data.destination && data.destination !== '-') {
            ctx.font = '400 11px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Inter", sans-serif';
            ctx.fillStyle = '#475569';
            ctx.fillText('Antar ke: ' + data.destination, width / 2, curY);
            curY += 14;
        }
        curY += 4;

        // 4. Rincian Item
        ctx.fillStyle = '#0f172a';
        if (data.items && data.items.length > 0) {
            data.items.forEach((item) => {
                ctx.font = '500 12px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Inter", sans-serif';
                ctx.textAlign = 'left';
                ctx.fillText(item.name, padX, curY);
                curY += 16;

                ctx.font = '400 12px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Inter", sans-serif';
                ctx.textAlign = 'left';
                ctx.fillText(item.qty + 'x     @' + Number(item.price).toLocaleString('id-ID'), padX, curY);

                ctx.textAlign = 'right';
                ctx.fillText(Number(item.subtotal).toLocaleString('id-ID'), width - padX, curY);
                curY += 18;
            });
        }
        curY += 2;

        // Divider
        drawDashedLine(curY);
        curY += 18;

        // 5. Subtotal & Ongkir
        ctx.font = '400 12px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Inter", sans-serif';
        ctx.fillStyle = '#1e293b';
        ctx.textAlign = 'left';
        ctx.fillText('Subtotal', padX, curY);
        ctx.textAlign = 'right';
        ctx.fillText('Rp ' + Number(data.subtotal || data.total).toLocaleString('id-ID'), width - padX, curY);
        curY += 17;

        if (hasShipping) {
            ctx.textAlign = 'left';
            ctx.fillText('Ongkir antar', padX, curY);
            ctx.textAlign = 'right';
            ctx.fillText('Rp ' + Number(data.shipping_cost).toLocaleString('id-ID'), width - padX, curY);
            curY += 17;
        }

        // Divider
        drawDashedLine(curY);
        curY += 18;

        // 6. TOTAL
        ctx.font = '600 14px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Inter", sans-serif';
        ctx.fillStyle = '#0f172a';
        ctx.textAlign = 'left';
        ctx.fillText('Total', padX, curY);
        ctx.textAlign = 'right';
        ctx.fillText('Rp ' + Number(data.total).toLocaleString('id-ID'), width - padX, curY);
        curY += 14;

        // Divider
        drawDashedLine(curY);
        curY += 18;

        // 7. Cash & Kembali
        ctx.font = '400 12px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Inter", sans-serif';
        ctx.fillStyle = '#1e293b';
        ctx.textAlign = 'left';
        ctx.fillText(data.payment_method_label || 'Cash', padX, curY);
        ctx.textAlign = 'right';
        ctx.fillText('Rp ' + Number(data.paid_amount || data.total).toLocaleString('id-ID'), width - padX, curY);
        curY += 17;

        ctx.textAlign = 'left';
        ctx.fillText('Kembali', padX, curY);
        ctx.textAlign = 'right';
        ctx.fillText('Rp ' + Number(data.change_amount || 0).toLocaleString('id-ID'), width - padX, curY);
        curY += 17;

        if (hasPiutang) {
            ctx.fillStyle = '#b91c1c';
            ctx.font = '600 12px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Inter", sans-serif';
            ctx.textAlign = 'left';
            ctx.fillText('Sisa Piutang', padX, curY);
            ctx.textAlign = 'right';
            ctx.fillText('Rp ' + Number(data.remaining_receivable).toLocaleString('id-ID'), width - padX, curY);
            curY += 17;
            ctx.fillStyle = '#1e293b';
        }

        // Divider
        drawDashedLine(curY);
        curY += 20;

        // 8. Footer (Tengah)
        ctx.textAlign = 'center';
        ctx.font = '400 11.5px -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Inter", sans-serif';
        ctx.fillStyle = '#475569';
        footerLines.forEach((fLine) => {
            ctx.fillText(fLine, width / 2, curY);
            curY += 15;
        });

        return canvas;
    }

    async function shareNotaImageToWhatsApp() {
        if (!currentNotaData) return;
        const btn = document.getElementById('notaShareImgBtn');
        const origText = btn ? btn.textContent : '';
        if (btn) {
            btn.textContent = 'Menyiapkan gambar...';
            btn.disabled = true;
        }

        try {
            const canvas = generateNotaCanvas(currentNotaData);
            canvas.toBlob(async (blob) => {
                if (!blob) {
                    alert('Gagal membuat gambar nota.');
                    if (btn) { btn.textContent = origText; btn.disabled = false; }
                    return;
                }

                const safeOrderNum = (currentNotaData.order_number || 'TOYA').replace(/[^a-zA-Z0-9_-]/g, '');
                const fileName = `Nota-${safeOrderNum}.png`;
                const file = new File([blob], fileName, { type: 'image/png' });

                let phone = (currentNotaData.customer_phone || '').replace(/[^0-9]/g, '');
                if (phone.startsWith('0')) phone = '62' + phone.substring(1);
                const custName = currentNotaData.customer_name || 'Pelanggan';
                const shareText = `Halo ${custName}, berikut nota pembelian galon Anda dari TOYA+.`;
                const waUrl = phone
                    ? `https://wa.me/${phone}?text=${encodeURIComponent(shareText)}`
                    : (currentNotaData.wa_url || 'https://web.whatsapp.com/');

                // 1. Coba Web Share API (Mobile / Perangkat yang mendukung file share)
                if (navigator.canShare && navigator.canShare({ files: [file] })) {
                    try {
                        await navigator.share({
                            files: [file],
                            title: `Nota TOYA+ ${currentNotaData.order_number || ''}`,
                            text: shareText,
                        });
                        if (btn) { btn.textContent = origText; btn.disabled = false; }
                        return;
                    } catch (shareErr) {
                        if (shareErr.name === 'AbortError') {
                            if (btn) { btn.textContent = origText; btn.disabled = false; }
                            return;
                        }
                    }
                }

                // 2. Fallback Desktop / Browser Umum
                let copied = false;
                if (navigator.clipboard && window.ClipboardItem) {
                    try {
                        await navigator.clipboard.write([
                            new ClipboardItem({ 'image/png': blob })
                        ]);
                        copied = true;
                    } catch (e) {
                        console.log('Clipboard note:', e);
                    }
                }

                // Download gambar otomatis
                const dUrl = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = dUrl;
                a.download = fileName;
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
                setTimeout(() => URL.revokeObjectURL(dUrl), 3000);

                // Buka WhatsApp
                window.open(waUrl, '_blank');

                if (btn) { btn.textContent = origText; btn.disabled = false; }

                const alertMsg = copied
                    ? 'Gambar nota telah disalin ke clipboard dan diunduh ke folder Downloads!\n\nSilakan tekan Tempel (Ctrl + V) pada chat WhatsApp yang terbuka.'
                    : 'Gambar nota telah diunduh ke folder Downloads.\n\nSilakan lampirkan gambar tersebut pada chat WhatsApp yang terbuka.';
                alert(alertMsg);
            }, 'image/png');
        } catch (e) {
            console.error('Error share nota:', e);
            alert('Terjadi kesalahan: ' + e.message);
            if (btn) { btn.textContent = origText; btn.disabled = false; }
        }
    }

    function openNotaModal(data) {
        currentNotaData = data;
        const ordNum = data.order_number || data.invoice_number || '';
        document.getElementById('notaModalTitle').textContent = 'Nota ' + ordNum;

        if (document.getElementById('notaReceiptAddress')) {
            document.getElementById('notaReceiptAddress').textContent = data.depot_address || @json($notaDepotAddress);
        }
        if (document.getElementById('notaReceiptPhone')) {
            document.getElementById('notaReceiptPhone').textContent = data.store_phone || @json($notaStorePhone);
        }
        if (document.getElementById('notaReceiptFooter')) {
            document.getElementById('notaReceiptFooter').textContent = data.footer_text || @json($notaFooterText);
        }

        if (document.getElementById('notaReceiptQueue')) {
            document.getElementById('notaReceiptQueue').textContent = data.queue_no || '1';
        }
        if (document.getElementById('notaReceiptDate')) {
            document.getElementById('notaReceiptDate').textContent = data.date_str || '';
        }
        if (document.getElementById('notaReceiptTime')) {
            document.getElementById('notaReceiptTime').textContent = data.time_str || '';
        }
        if (document.getElementById('notaReceiptNo')) {
            document.getElementById('notaReceiptNo').textContent = data.invoice_number || ordNum;
        }
        if (document.getElementById('notaReceiptOrderId')) {
            document.getElementById('notaReceiptOrderId').textContent = data.order_number || ordNum;
        }

        const custName = data.customer_name || 'Pelanggan';
        if (document.getElementById('notaReceiptCustomer')) {
            document.getElementById('notaReceiptCustomer').textContent = custName;
        }
        if (document.getElementById('notaReceiptCashier')) {
            document.getElementById('notaReceiptCashier').textContent = data.operator || 'Admin TOYA';
        }
        if (document.getElementById('notaReceiptCourier')) {
            document.getElementById('notaReceiptCourier').textContent = data.courier_name || 'Belum ditentukan';
        }

        if (document.getElementById('notaReceiptDeliveryMode')) {
            document.getElementById('notaReceiptDeliveryMode').textContent = data.delivery_method_label || (data.delivery_method === 'ambil_sendiri' ? 'Ambil Sendiri' : 'Diantar');
        }

        const destWrap = document.getElementById('notaReceiptDestinationWrap');
        const destEl = document.getElementById('notaReceiptDestination');
        if (destWrap && destEl) {
            const isDiantar = data.delivery_method === 'diantar' || (data.delivery_method_label && data.delivery_method_label.toLowerCase().includes('antar'));
            if (isDiantar && data.destination && data.destination !== '-') {
                destEl.textContent = data.destination;
                destWrap.style.display = 'block';
            } else {
                destWrap.style.display = 'none';
            }
        }

        const itemsContainer = document.getElementById('notaReceiptItems');
        if (itemsContainer) {
            itemsContainer.innerHTML = '';
            if (data.items && data.items.length > 0) {
                data.items.forEach((item) => {
                    const itemDiv = document.createElement('div');
                    itemDiv.style.marginBottom = '5px';
                    itemDiv.innerHTML = `
                        <div style="font-weight:700;">${item.name}</div>
                        <div style="display:flex;justify-content:space-between;align-items:baseline;margin-top:1px;">
                            <span>${item.qty}x &nbsp; @${Number(item.price).toLocaleString('id-ID')}</span>
                            <span>${Number(item.subtotal).toLocaleString('id-ID')}</span>
                        </div>
                    `;
                    itemsContainer.appendChild(itemDiv);
                });
            }
        }

        if (document.getElementById('notaReceiptSubtotal')) {
            document.getElementById('notaReceiptSubtotal').textContent = Number(data.subtotal || data.total).toLocaleString('id-ID');
        }

        const shippingRow = document.getElementById('notaReceiptShippingRow');
        const shippingVal = document.getElementById('notaReceiptShippingVal');
        if (shippingRow && shippingVal) {
            if (Number(data.shipping_cost || 0) > 0) {
                shippingRow.style.display = 'flex';
                shippingVal.textContent = Number(data.shipping_cost).toLocaleString('id-ID');
            } else {
                shippingRow.style.display = 'none';
            }
        }

        if (document.getElementById('notaReceiptTotal')) {
            document.getElementById('notaReceiptTotal').textContent = Number(data.total).toLocaleString('id-ID');
        }

        if (document.getElementById('notaReceiptPayMethodLabel')) {
            document.getElementById('notaReceiptPayMethodLabel').textContent = data.payment_method_label || 'Cash';
        }

        if (document.getElementById('notaReceiptPaid')) {
            document.getElementById('notaReceiptPaid').textContent = Number(data.paid_amount || data.total).toLocaleString('id-ID');
        }

        if (document.getElementById('notaReceiptChange')) {
            document.getElementById('notaReceiptChange').textContent = Number(data.change_amount || 0).toLocaleString('id-ID');
        }

        const piutangRow = document.getElementById('notaReceiptPiutangRow');
        const piutangVal = document.getElementById('notaReceiptPiutang');
        if (piutangRow && piutangVal) {
            if (Number(data.remaining_receivable || 0) > 0) {
                piutangRow.style.display = 'flex';
                piutangVal.textContent = Number(data.remaining_receivable).toLocaleString('id-ID');
            } else {
                piutangRow.style.display = 'none';
            }
        }

        const chatBtn = document.getElementById('notaOpenChatBtn');
        const chatBtnLabel = document.getElementById('notaChatBtnLabel');
        if (chatBtn && chatBtnLabel) {
            chatBtnLabel.textContent = `Buka chat ${custName}`;
            let phone = (data.customer_phone || '').replace(/[^0-9]/g, '');
            if (phone.startsWith('0')) phone = '62' + phone.substring(1);
            if (phone) {
                chatBtn.href = `https://wa.me/${phone}`;
            } else {
                chatBtn.href = data.wa_url || '#';
            }
        }

        document.getElementById('orderNotaModal').style.display = 'flex';
    }

    function closeNotaModal() {
        document.getElementById('orderNotaModal').style.display = 'none';
    }

    function printNotaFromModal() {
        if (!currentNotaData) return;
        if (currentNotaData.print_url) {
            window.open(currentNotaData.print_url, '_blank');
        } else {
            window.print();
        }
    }

    function openReceivePaymentModal(data) {
        const form = document.getElementById('receivePaymentForm');
        form.action = data.action_url;
        document.getElementById('payOrderNumberText').textContent = data.order_number;
        document.getElementById('payCustomerNameText').textContent = data.customer_name;
        document.getElementById('payAmountText').textContent = data.total_formatted;

        const select = document.getElementById('payMethodSelect');
        if (select) {
            const m = (data.payment_method || '').toLowerCase();
            select.value = (m === 'transfer' || m === 'qris') ? m : 'tunai';
        }

        document.getElementById('receivePaymentModal').style.display = 'flex';
    }

    function closeReceivePaymentModal() {
        document.getElementById('receivePaymentModal').style.display = 'none';
    }
</script>

{{-- Modal Nota Penjualan Sesuai Mockup Referensi Pengguna --}}
<div id="orderNotaModal" class="ord-modal-backdrop" style="display:none;" onclick="if(event.target === this) closeNotaModal()">
    <div style="background:#ffffff;border-radius:14px;max-width:440px;width:100%;padding:22px;box-shadow:0 10px 25px rgba(0,0,0,0.15);position:relative;max-height:94vh;overflow-y:auto;">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;">
            <h3 id="notaModalTitle" style="font-size:16px;font-weight:700;color:#0f172a;margin:0;">Nota Penjualan</h3>
            <button type="button" onclick="closeNotaModal()" style="border:none;background:none;font-size:22px;color:#94a3b8;cursor:pointer;line-height:1;padding:0 4px;" title="Tutup">&times;</button>
        </div>

        {{-- Kartu Struk Penjualan Sesuai Mockup Referensi Pengguna --}}
        <div class="nota-receipt-card" id="notaThermalPaper" style="font-family:'Inter',-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:12.5px;color:#1e293b;letter-spacing:-0.01em;line-height:1.45;background:#ffffff;padding:20px 18px;border-radius:10px;border:1px solid #e2e8f0;box-shadow:0 4px 14px rgba(0,0,0,0.05);">
            {{-- Header Struk --}}
            <div style="text-align:center;margin-bottom:6px;">
                <img id="notaThermalLogoImg" src="{{ asset($notaLogoPath) }}" alt="TOYA+ Mata Air Pegunungan" style="max-height:46px;width:auto;margin:0 auto 10px;display:block;">
                <div style="font-size:11.5px;color:#475569;margin-top:2px;" id="notaReceiptAddress">{{ $notaDepotAddress }}</div>
                <div style="font-size:11.5px;color:#64748b;" id="notaReceiptPhone">{{ $notaStorePhone }}</div>
            </div>

            <div class="nota-receipt-divider" style="border-top:1px dashed #cbd5e1;margin:10px 0;"></div>

            {{-- Metadata Baris-baris Sesuai Mockup --}}
            <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:3px;">
                <span id="notaReceiptDate">-</span>
                <span id="notaReceiptTime">-</span>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:3px;">
                <span>Nomor Nota</span>
                <span id="notaReceiptNo">-</span>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:3px;">
                <span>ID Pesanan</span>
                <span id="notaReceiptOrderId">-</span>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:3px;">
                <span>Nama Pelanggan</span>
                <span id="notaReceiptCustomer">-</span>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:3px;">
                <span>Kasir</span>
                <span id="notaReceiptCashier">Admin TOYA</span>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:3px;">
                <span>Pengantar</span>
                <span id="notaReceiptCourier">Belum ditentukan</span>
            </div>

            <div class="nota-receipt-divider" style="border-top:1px dashed #cbd5e1;margin:10px 0;"></div>

            {{-- Pengantaran & Alamat --}}
            <div style="text-align:center;margin:4px 0 6px;">
                <div style="font-weight:600;font-size:12.5px;color:#0f172a;"><span id="notaReceiptDeliveryMode">Diantar</span></div>
                <div id="notaReceiptDestinationWrap" style="font-size:11.5px;color:#475569;margin-top:2px;display:none;">
                    Antar ke: <span id="notaReceiptDestination">-</span>
                </div>
            </div>

            {{-- Daftar Rincian Barang --}}
            <div id="notaReceiptItems">
                <!-- Rincian diisi via JS -->
            </div>

            <div class="nota-receipt-divider" style="border-top:1px dashed #cbd5e1;margin:10px 0;"></div>

            {{-- Subtotal & Ongkir --}}
            <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:3px;">
                <span>Subtotal</span>
                <span>Rp <span id="notaReceiptSubtotal">0</span></span>
            </div>
            <div id="notaReceiptShippingRow" style="display:none;justify-content:space-between;align-items:baseline;margin-bottom:3px;">
                <span>Ongkir antar</span>
                <span>Rp <span id="notaReceiptShippingVal">0</span></span>
            </div>

            <div class="nota-receipt-divider" style="border-top:1px dashed #cbd5e1;margin:10px 0;"></div>

            {{-- Total Besar --}}
            <div style="display:flex;justify-content:space-between;align-items:baseline;font-size:14px;font-weight:600;color:#0f172a;padding:2px 0;">
                <span>Total</span>
                <span>Rp <span id="notaReceiptTotal">0</span></span>
            </div>

            <div class="nota-receipt-divider" style="border-top:1px dashed #cbd5e1;margin:10px 0;"></div>

            {{-- Pembayaran & Kembalian --}}
            <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:3px;">
                <span id="notaReceiptPayMethodLabel">Cash</span>
                <span>Rp <span id="notaReceiptPaid">0</span></span>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:3px;">
                <span>Kembali</span>
                <span>Rp <span id="notaReceiptChange">0</span></span>
            </div>
            <div id="notaReceiptPiutangRow" style="display:none;justify-content:space-between;align-items:baseline;color:#b91c1c;font-weight:600;margin-top:2px;">
                <span>Sisa Piutang</span>
                <span>Rp <span id="notaReceiptPiutang">0</span></span>
            </div>

            <div class="nota-receipt-divider" style="border-top:1px dashed #cbd5e1;margin:10px 0;"></div>

            {{-- Footer Teks Sesuai Pengaturan Struk --}}
            <div id="notaReceiptFooter" style="text-align:center;font-size:11.5px;color:#475569;padding-top:4px;">
                {{ $notaFooterText }}
            </div>
        </div>

        {{-- Action Buttons Sesuai Mockup Referensi Pengguna --}}
        <div style="margin-top:18px;">
            {{-- Baris 1: Bagikan gambar ke WhatsApp & Buka chat Pelanggan --}}
            <div style="display:flex;gap:10px;flex-wrap:wrap;">
                <button type="button"
                        id="notaShareImgBtn"
                        class="btn-nota-action btn-nota-primary"
                        onclick="shareNotaImageToWhatsApp()">
                    Bagikan gambar ke WhatsApp
                </button>

                <a id="notaOpenChatBtn"
                   href="#"
                   target="_blank"
                   rel="noopener"
                   class="btn-nota-action btn-nota-chat">
                    <span id="notaChatBtnLabel">Buka chat Pelanggan</span>
                </a>
            </div>

            {{-- Baris 2: Cetak nota & Tutup --}}
            <div style="display:flex;gap:10px;margin-top:10px;flex-wrap:wrap;">
                <button type="button"
                        class="btn-nota-action btn-nota-outline"
                        onclick="printNotaFromModal()">
                    Cetak nota
                </button>

                <button type="button"
                        class="btn-nota-action btn-nota-outline"
                        onclick="closeNotaModal()">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>

{{-- Modal Terima Bayar (Pelunasan Piutang) --}}
<div id="receivePaymentModal" class="ord-modal-backdrop" style="display:none;" onclick="if(event.target === this) closeReceivePaymentModal()">
    <div style="background:#ffffff;border-radius:14px;max-width:420px;width:100%;padding:22px;box-shadow:0 10px 25px rgba(0,0,0,0.15);position:relative;">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">
            <h3 style="font-size:16px;font-weight:700;color:#0f172a;margin:0;">Terima Pembayaran</h3>
            <button type="button" onclick="closeReceivePaymentModal()" style="border:none;background:none;font-size:20px;color:#94a3b8;cursor:pointer;line-height:1;">&times;</button>
        </div>

        <p style="font-size:13px;color:#64748b;margin:0 0 14px 0;">
            Pesanan <strong id="payOrderNumberText" style="color:#0f172a;">-</strong> a.n. <strong id="payCustomerNameText" style="color:#0f172a;">-</strong>
        </p>

        <div style="background:#ecfdf5;border:1px solid #a7f3d0;border-radius:10px;padding:12px 14px;margin-bottom:16px;display:flex;justify-content:space-between;align-items:center;">
            <span style="font-size:12.5px;color:#065f46;font-weight:600;">Jumlah Tagihan:</span>
            <span style="font-size:16px;color:#047857;font-weight:800;">Rp <span id="payAmountText">0</span></span>
        </div>

        <form id="receivePaymentForm" method="POST" action="">
            @csrf
            <input type="hidden" name="payment_status" value="lunas">

            <div style="margin-bottom:12px;">
                <label class="qck-label" for="payMethodSelect">Metode Pembayaran Diterima</label>
                <select id="payMethodSelect" name="payment_method" class="qck-input" style="height:38px;">
                    <option value="tunai">Tunai (Cash)</option>
                    <option value="transfer">Transfer Bank</option>
                    <option value="qris">QRIS</option>
                </select>
            </div>

            <div style="margin-bottom:16px;">
                <label class="qck-label" for="payNotesInput">Catatan Pembayaran (opsional)</label>
                <input type="text" id="payNotesInput" name="payment_notes" class="qck-input" style="height:38px;" placeholder="Mis. Diterima lunas di depot">
            </div>

            <div style="display:flex;gap:8px;justify-content:flex-end;">
                <button type="button" class="btn btn-outline" onclick="closeReceivePaymentModal()">Batal</button>
                <button type="submit" class="btn" style="background:#059669;color:#ffffff;border-color:#059669;font-weight:600;">Konfirmasi Lunas</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Tolak Pesanan Masuk --}}
<div id="rejectOrderModal" class="ord-modal-backdrop" style="display:none;" onclick="if(event.target === this) closeRejectModal()">
    <div style="background:#ffffff;border-radius:14px;max-width:420px;width:100%;padding:22px;box-shadow:0 10px 25px rgba(0,0,0,0.15);position:relative;">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">
            <h3 id="rejectModalTitle" style="font-size:16px;font-weight:700;color:#0f172a;margin:0;">Tolak Pesanan</h3>
            <button type="button" onclick="closeRejectModal()" style="border:none;background:none;font-size:20px;color:#94a3b8;cursor:pointer;line-height:1;">&times;</button>
        </div>

        <p id="rejectModalDesc" style="font-size:13px;color:#64748b;margin:0 0 14px 0;">
            Pesanan ini akan ditolak dan statusnya menjadi Dibatalkan.
        </p>

        <form id="rejectOrderForm" method="POST" action="">
            @csrf
            <div style="margin-bottom:14px;">
                <label class="qck-label" for="cancelReasonSelect">Alasan Penolakan</label>
                <select id="cancelReasonSelect" name="cancel_reason" class="qck-input" style="height:38px;">
                    <option value="Stok air / galon saat ini sedang habis">Stok air / galon saat ini sedang habis</option>
                    <option value="Alamat pengantaran di luar jangkauan kurir">Alamat pengantaran di luar jangkauan kurir</option>
                    <option value="Antrean pengantaran hari ini sudah penuh">Antrean pengantaran hari ini sudah penuh</option>
                    <option value="Pesanan dibatalkan atas permintaan pelanggan">Pesanan dibatalkan atas permintaan pelanggan</option>
                    <option value="Data pesanan tidak lengkap atau salah input">Data pesanan tidak lengkap atau salah input</option>
                </select>
            </div>

            <div style="display:flex;gap:8px;justify-content:flex-end;">
                <button type="button" class="btn btn-outline" onclick="closeRejectModal()">Batal</button>
                <button type="submit" class="btn btn-danger" style="font-weight:700;">Konfirmasi Tolak</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openRejectModal(orderId, orderNum, customerName) {
        const form = document.getElementById('rejectOrderForm');
        form.action = '/admin/pesanan/' + orderId + '/tolak';
        document.getElementById('rejectModalTitle').textContent = 'Tolak Pesanan ' + orderNum;
        document.getElementById('rejectModalDesc').textContent = 'Pesanan a.n. ' + customerName + ' akan ditolak dan statusnya menjadi Dibatalkan.';
        document.getElementById('rejectOrderModal').style.display = 'flex';
    }
    function closeRejectModal() {
        document.getElementById('rejectOrderModal').style.display = 'none';
    }
</script>

@endsection
