@extends('admin.layout')

@section('title', 'Agen')

@section('content')
@php
    $isManagerReadOnly = auth()->user() && method_exists(auth()->user(), 'isManager') && auth()->user()->isManager();
    $canManageAgents = auth()->user() && method_exists(auth()->user(), 'canManageAgents') ? auth()->user()->canManageAgents() : ! $isManagerReadOnly;
@endphp

<style>
    .agent-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        flex-wrap: wrap;
        margin-bottom: 16px;
    }
    .agent-title {
        font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
        font-size: 24px;
        font-weight: 700;
        color: #0f172a;
        letter-spacing: -0.4px;
        margin: 0;
    }
    .agent-subtitle {
        font-size: 13.5px;
        color: #64748b;
        margin-top: 4px;
    }
    .agent-btn-add {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        height: 38px;
        padding: 0 18px;
        border-radius: 8px;
        background: #0d6efd;
        color: #ffffff;
        font-size: 13.5px;
        font-weight: 600;
        border: none;
        cursor: pointer;
        transition: background 0.15s ease;
        text-decoration: none;
    }
    .agent-btn-add:hover {
        background: #0b5ed7;
        color: #ffffff;
    }
    .agent-help-banner {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 12px 18px;
        margin-bottom: 18px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.02);
    }
    .agent-help-toggle {
        font-size: 13px;
        font-weight: 600;
        color: #0d6efd;
        text-decoration: none;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .agent-help-toggle:hover {
        text-decoration: underline;
    }
    .agent-help-content {
        margin-top: 10px;
        padding-top: 10px;
        border-top: 1px dashed #e2e8f0;
        font-size: 12.5px;
        color: #475569;
        line-height: 1.6;
    }
    .agent-kpi-row {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 16px;
        margin-bottom: 20px;
    }
    .agent-kpi-row-3 {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
    @media (max-width: 992px) {
        .agent-kpi-row,
        .agent-kpi-row-3 {
            grid-template-columns: repeat(2, 1fr);
        }
    }
    @media (max-width: 576px) {
        .agent-kpi-row,
        .agent-kpi-row-3 {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    /* Tabs Navigasi Agen */
    .agent-tabs-nav {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 18px;
        border-bottom: 1px solid #e2e8f0;
        padding-bottom: 2px;
    }
    .agent-tab-item {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 9px 16px;
        font-size: 13.5px;
        font-weight: 600;
        color: #64748b;
        text-decoration: none;
        border-bottom: 2px solid transparent;
        transition: all 0.15s ease;
        margin-bottom: -2px;
    }
    .agent-tab-item:hover {
        color: #0f172a;
    }
    .agent-tab-item.active {
        color: #0d6efd;
        border-bottom-color: #0d6efd;
    }
    .agent-tab-count {
        background: #f1f5f9;
        color: #475569;
        font-size: 11px;
        font-weight: 700;
        padding: 1px 7px;
        border-radius: 999px;
    }
    .agent-tab-item.active .agent-tab-count {
        background: #e0f2fe;
        color: #0369a1;
    }
    .agent-kpi-box {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 18px 22px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.02);
    }
    .agent-kpi-lbl {
        font-size: 12.5px;
        color: #64748b;
        font-weight: 500;
        margin-bottom: 6px;
    }
    .agent-kpi-val {
        font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
        font-size: 24px;
        font-weight: 700;
        color: #0f172a;
        font-variant-numeric: tabular-nums;
    }
    .agent-table-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 16px 18px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.02);
    }
    .agent-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 12px;
    }
    .agent-table th {
        font-weight: 600;
        color: #64748b;
        background: #f8fafc;
        text-align: left;
        padding: 9px 8px;
        border-bottom: 1px solid #e2e8f0;
        white-space: nowrap;
        font-size: 11px;
        letter-spacing: 0.2px;
    }
    .agent-table th.is-center,
    .agent-table td.is-center {
        text-align: center;
    }
    .agent-table th.is-right,
    .agent-table td.is-right {
        text-align: right;
    }
    .agent-table td {
        padding: 8px 8px;
        border-bottom: 1px solid #f1f5f9;
        color: #334155;
        vertical-align: middle;
        font-size: 12px;
    }
    .agent-table tr:last-child td {
        border-bottom: none;
    }
    .agent-table tr:hover td {
        background: #f8fafc;
    }
    .agent-actions-group {
        display: inline-flex;
        align-items: center;
        gap: 3px;
        justify-content: flex-end;
        white-space: nowrap;
        flex-wrap: nowrap;
    }
    .agent-btn-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 26px;
        height: 26px;
        min-width: 26px;
        border-radius: 6px;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        cursor: pointer;
        transition: all 0.15s ease;
        text-decoration: none;
        padding: 0;
        box-sizing: border-box;
        overflow: hidden;
    }
    .agent-btn-icon svg {
        width: 13px;
        height: 13px;
        display: block;
    }
    .agent-btn-wa {
        border-color: #86efac;
        color: #16a34a;
        background: #ffffff;
    }
    .agent-btn-wa:hover {
        background: #f0fdf4;
        border-color: #4ade80;
    }
    .agent-btn-edit {
        border-color: #cbd5e1;
        color: #334155;
        background: #ffffff;
    }
    .agent-btn-edit:hover {
        background: #f8fafc;
        border-color: #94a3b8;
    }
    .agent-btn-del {
        border-color: #fca5a5;
        color: #dc2626;
        background: #ffffff;
    }
    .agent-btn-del:hover {
        background: #fef2f2;
        border-color: #f87171;
    }
    .agent-btn-detail {
        border-color: #cbd5e1;
        color: #0284c7;
        background: #ffffff;
    }
    .agent-btn-detail:hover {
        background: #f0f9ff;
        border-color: #38bdf8;
        color: #0369a1;
    }
    .agent-btn-receipt {
        border-color: #cbd5e1;
        color: #0f172a;
        background: #ffffff;
    }
    .agent-btn-receipt:hover {
        background: #f8fafc;
        border-color: #94a3b8;
        color: #0f172a;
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
        border: 0;
    }
    .agent-modal-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.45);
        display: none;
        align-items: center;
        justify-content: center;
        z-index: 999;
        padding: 16px;
    }
    .agent-modal-box {
        background: #ffffff;
        border-radius: 12px;
        max-width: 520px;
        width: 100%;
        padding: 24px;
        box-shadow: 0 10px 25px rgba(0,0,0,0.15);
    }
    .agent-modal-box .form-select,
    .agent-modal-card .form-select,
    .form-select {
        display: block;
        width: 100%;
        height: 40px;
        padding: 0 32px 0 12px;
        font-family: inherit;
        font-size: 13.5px;
        color: #0f172a;
        background-color: #ffffff;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2.2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 10px center;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        appearance: none;
        -webkit-appearance: none;
        outline: none;
        box-sizing: border-box;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .agent-modal-box .form-select:focus,
    .agent-modal-card .form-select:focus,
    .form-select:focus {
        border-color: #1d6fe8;
        box-shadow: 0 0 0 3px rgba(29, 111, 232, 0.12);
    }
    .agent-mob-toggle-btn,
    .agent-mobile-detail-row {
        display: none;
    }
    .agent-search-form {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        margin: 0;
        flex-wrap: wrap;
    }
    .agent-search-input-cust {
        width: 240px;
    }
    .agent-search-input-ord {
        width: 200px;
    }

    @media (max-width: 768px) {
        .agent-title {
            font-size: 20px;
        }
        .agent-kpi-row,
        .agent-kpi-row-3 {
            grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
            gap: 8px;
            margin-bottom: 14px;
        }
        .agent-kpi-box {
            padding: 11px 12px;
        }
        .agent-kpi-lbl {
            font-size: 11px;
            margin-bottom: 4px;
        }
        .agent-kpi-val {
            font-size: 16.5px;
            line-height: 1.25;
        }
        .agent-tabs-nav {
            gap: 4px;
            overflow-x: auto;
            scrollbar-width: none;
            margin-bottom: 14px;
        }
        .agent-tabs-nav::-webkit-scrollbar {
            display: none;
        }
        .agent-tab-item {
            padding: 8px 10px;
            font-size: 12px;
            white-space: nowrap;
        }
        .agent-table-card {
            padding: 12px 10px;
        }
        .agent-search-form {
            width: 100%;
            display: flex;
            flex-wrap: wrap;
        }
        .agent-search-form select {
            flex: 1 1 100%;
            min-width: 0;
        }
        .agent-search-input-cust,
        .agent-search-input-ord {
            flex: 1 1 0;
            width: auto !important;
            min-width: 0;
        }
        .agent-table-scroll {
            overflow-x: visible !important;
        }
        table.agent-table-agen,
        table.agent-table-pelanggan,
        table.agent-table-pesanan {
            width: 100% !important;
            table-layout: fixed;
        }
        table.agent-table-agen thead th,
        table.agent-table-pelanggan thead th,
        table.agent-table-pesanan thead th {
            padding: 8px 4px !important;
            font-size: 10.5px;
            width: auto !important;
            min-width: 0 !important;
            white-space: normal !important;
        }
        table.agent-table-agen tbody tr.agent-data-row > td,
        table.agent-table-pelanggan tbody tr.agent-data-row > td,
        table.agent-table-pesanan tbody tr.agent-data-row > td {
            padding: 9px 4px !important;
            font-size: 11.5px !important;
            width: auto !important;
            min-width: 0 !important;
            white-space: normal !important;
            word-break: break-word;
            vertical-align: middle;
        }

        /* Tab 1: Daftar Agen (8 col -> tampil No, Nama Agen, Bulan Ini, Piutang, v) */
        table.agent-table-agen thead th:nth-child(3),
        table.agent-table-agen thead th:nth-child(4),
        table.agent-table-agen thead th:nth-child(5),
        table.agent-table-agen tbody tr.agent-data-row > td:nth-child(3),
        table.agent-table-agen tbody tr.agent-data-row > td:nth-child(4),
        table.agent-table-agen tbody tr.agent-data-row > td:nth-child(5) {
            display: none !important;
        }
        table.agent-table-agen thead th:nth-child(8) { font-size: 0 !important; text-align: center !important; }
        table.agent-table-agen thead th:nth-child(1),
        table.agent-table-agen tbody tr.agent-data-row > td:nth-child(1) { width: 9% !important; text-align: center !important; }
        table.agent-table-agen thead th:nth-child(2),
        table.agent-table-agen tbody tr.agent-data-row > td:nth-child(2) { width: 37% !important; }
        table.agent-table-agen thead th:nth-child(6),
        table.agent-table-agen tbody tr.agent-data-row > td:nth-child(6) { width: 20% !important; text-align: center !important; }
        table.agent-table-agen thead th:nth-child(7),
        table.agent-table-agen tbody tr.agent-data-row > td:nth-child(7) { width: 22% !important; text-align: right !important; }
        table.agent-table-agen thead th:nth-child(8),
        table.agent-table-agen tbody tr.agent-data-row > td:nth-child(8) { width: 12% !important; text-align: center !important; }

        /* Tab 2: Pelanggan Agen (8 col -> tampil No, Pelanggan, Pesanan, Total Belanja, v) */
        table.agent-table-pelanggan thead th:nth-child(2),
        table.agent-table-pelanggan thead th:nth-child(4),
        table.agent-table-pelanggan thead th:nth-child(5),
        table.agent-table-pelanggan tbody tr.agent-data-row > td:nth-child(2),
        table.agent-table-pelanggan tbody tr.agent-data-row > td:nth-child(4),
        table.agent-table-pelanggan tbody tr.agent-data-row > td:nth-child(5) {
            display: none !important;
        }
        table.agent-table-pelanggan thead th:nth-child(8) { font-size: 0 !important; text-align: center !important; }
        table.agent-table-pelanggan thead th:nth-child(1),
        table.agent-table-pelanggan tbody tr.agent-data-row > td:nth-child(1) { width: 9% !important; text-align: center !important; }
        table.agent-table-pelanggan thead th:nth-child(3),
        table.agent-table-pelanggan tbody tr.agent-data-row > td:nth-child(3) { width: 39% !important; }
        table.agent-table-pelanggan thead th:nth-child(6),
        table.agent-table-pelanggan tbody tr.agent-data-row > td:nth-child(6) { width: 16% !important; text-align: center !important; }
        table.agent-table-pelanggan thead th:nth-child(7),
        table.agent-table-pelanggan tbody tr.agent-data-row > td:nth-child(7) { width: 24% !important; text-align: right !important; }
        table.agent-table-pelanggan thead th:nth-child(8),
        table.agent-table-pelanggan tbody tr.agent-data-row > td:nth-child(8) { width: 12% !important; text-align: center !important; }

        /* Tab 3: Pesanan Agen (9 col -> tampil No, Pelanggan / Agen, Total, Status, v) */
        table.agent-table-pesanan thead th:nth-child(2),
        table.agent-table-pesanan thead th:nth-child(4),
        table.agent-table-pesanan thead th:nth-child(5),
        table.agent-table-pesanan thead th:nth-child(6),
        table.agent-table-pesanan tbody tr.agent-data-row > td:nth-child(2),
        table.agent-table-pesanan tbody tr.agent-data-row > td:nth-child(4),
        table.agent-table-pesanan tbody tr.agent-data-row > td:nth-child(5),
        table.agent-table-pesanan tbody tr.agent-data-row > td:nth-child(6) {
            display: none !important;
        }
        table.agent-table-pesanan thead th:nth-child(9) { font-size: 0 !important; text-align: center !important; }
        table.agent-table-pesanan thead th:nth-child(1),
        table.agent-table-pesanan tbody tr.agent-data-row > td:nth-child(1) { width: 9% !important; text-align: center !important; }
        table.agent-table-pesanan thead th:nth-child(3),
        table.agent-table-pesanan tbody tr.agent-data-row > td:nth-child(3) { width: 35% !important; }
        table.agent-table-pesanan thead th:nth-child(7),
        table.agent-table-pesanan tbody tr.agent-data-row > td:nth-child(7) { width: 24% !important; text-align: right !important; }
        table.agent-table-pesanan thead th:nth-child(8),
        table.agent-table-pesanan tbody tr.agent-data-row > td:nth-child(8) { width: 20% !important; text-align: center !important; }
        table.agent-table-pesanan thead th:nth-child(9),
        table.agent-table-pesanan tbody tr.agent-data-row > td:nth-child(9) { width: 12% !important; text-align: center !important; }

        .agent-actions-group {
            display: none !important;
        }
        .agent-mob-toggle-btn {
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
        .agent-mob-toggle-btn svg {
            transition: transform 0.2s ease;
        }
        .agent-mob-toggle-btn.is-open {
            background: #eff6ff;
            border-color: #93c5fd;
            color: #1d6fe8;
        }
        .agent-mob-toggle-btn.is-open svg {
            transform: rotate(180deg);
        }
        .agent-mobile-detail-row.is-open {
            display: table-row !important;
        }
        .agent-mobile-detail-cell {
            background: #f8fafc;
            padding: 10px 12px !important;
            border-bottom: 1px solid #e2e8f0;
        }
        .agent-mob-detail-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px 12px;
            margin-bottom: 10px;
            font-size: 11.5px;
        }
        .agent-mob-detail-lbl {
            font-size: 10px;
            font-weight: 600;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            margin-bottom: 2px;
        }
        .agent-mob-detail-val {
            font-size: 12px;
            font-weight: 600;
            color: #0f172a;
            word-break: break-word;
        }
        .agent-mob-detail-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            padding-top: 8px;
            border-top: 1px dashed #cbd5e1;
        }
        .agent-mob-action-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 4px;
            height: 30px;
            padding: 0 10px;
            border-radius: 7px;
            font-size: 11.5px;
            font-weight: 600;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #334155;
            text-decoration: none;
            cursor: pointer;
        }
        .agent-mob-action-wa {
            border-color: #86efac;
            color: #16a34a;
            background: #f0fdf4;
        }
        .agent-mob-action-detail {
            border-color: #bae6fd;
            color: #0369a1;
            background: #f0f9ff;
        }
        .agent-mob-action-del {
            border-color: #fca5a5;
            color: #dc2626;
            background: #fef2f2;
        }
    }
</style>

<div class="agent-header">
    <div>
        <h1 class="agent-title">Agen</h1>
        <p class="agent-subtitle" style="font-size:13px;color:#64748b;margin-top:4px;">Daftar agen (pengecer) dengan harga khusus per galon.</p>
    </div>
    @if($canManageAgents)
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <button type="button"
                    class="agent-btn-add"
                    style="height:36px;padding:0 12px;border-radius:8px;font-size:12.5px;font-weight:600;background:#ffffff;color:#64748b;border:1px solid #cbd5e1;"
                    onclick="openResetAgentsModal()"
                    title="Kosongkan daftar agen atau reset hitungan bulanan">
                Reset agen
            </button>
            <button type="button"
                    class="agent-btn-add"
                    style="height:36px;padding:0 14px;border-radius:8px;font-size:12.5px;font-weight:600;background:#ffffff;color:#334155;border:1px solid #cbd5e1;"
                    onclick="openAgentOrderModal()">
                + Pesanan agen
            </button>
            <button type="button"
                    class="agent-btn-add"
                    style="height:36px;padding:0 14px;border-radius:8px;font-size:12.5px;font-weight:600;background:#1d6fe8;color:#ffffff;border:1px solid #1d6fe8;"
                    onclick="openAddAgentModal()">
                + Tambah agen
            </button>
        </div>
    @endif
</div>

{{-- Tab Navigasi Menu Agen --}}
<div class="agent-tabs-nav">
    <a href="{{ route('admin.agents.index', ['tab' => 'agen']) }}"
       class="agent-tab-item {{ $activeTab === 'agen' ? 'active' : '' }}">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
            <circle cx="8.5" cy="7" r="4"></circle>
            <line x1="20" y1="8" x2="20" y2="14"></line>
            <line x1="23" y1="11" x2="17" y2="11"></line>
        </svg>
        <span>Daftar Agen</span>
        <span class="agent-tab-count">{{ $stats['total_agents'] }}</span>
    </a>

    <a href="{{ route('admin.agents.index', ['tab' => 'pelanggan']) }}"
       class="agent-tab-item {{ $activeTab === 'pelanggan' ? 'active' : '' }}">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
            <circle cx="9" cy="7" r="4"></circle>
            <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
            <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
        </svg>
        <span>Pelanggan Agen</span>
        <span class="agent-tab-count">{{ $agentCustomers->total() }}</span>
    </a>

    <a href="{{ route('admin.agents.index', ['tab' => 'pesanan']) }}"
       class="agent-tab-item {{ $activeTab === 'pesanan' ? 'active' : '' }}">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
            <line x1="3" y1="6" x2="21" y2="6"></line>
            <path d="M16 10a4 4 0 0 1-8 0"></path>
        </svg>
        <span>Pesanan Agen</span>
        <span class="agent-tab-count">{{ $agentOrderStats['total_orders'] }}</span>
    </a>
</div>

@if($activeTab === 'agen')
{{-- ========================================================================= --}}
{{-- TAB 1: DAFTAR AGEN                                                        --}}
{{-- ========================================================================= --}}
{{-- 4 Kartu Ringkasan (KPI) --}}
<div class="agent-kpi-row">
    <div class="agent-kpi-box">
        <div class="agent-kpi-lbl">Jumlah agen</div>
        <div class="agent-kpi-val">{{ $stats['total_agents'] }}</div>
    </div>
    <div class="agent-kpi-box" style="border-left: 3px solid #0284c7;">
        <div class="agent-kpi-lbl" title="Total botol wadah galon fisik TOYA yang standby di seluruh warung agen">Galon dititipkan</div>
        <div class="agent-kpi-val" style="color:#0284c7;">{{ number_format($stats['total_loaned_gallons'] ?? 0, 0, ',', '.') }} galon</div>
    </div>
    <div class="agent-kpi-box">
        <div class="agent-kpi-lbl">Galon bulan ini</div>
        <div class="agent-kpi-val">{{ number_format($stats['total_gallons'], 0, ',', '.') }} galon</div>
    </div>
    <div class="agent-kpi-box">
        <div class="agent-kpi-lbl">Piutang agen</div>
        <div class="agent-kpi-val">Rp {{ number_format($stats['total_debt'], 0, ',', '.') }}</div>
    </div>
</div>

{{-- Tabel Data Agen --}}
<div class="agent-table-card">
    <div class="agent-table-scroll" style="overflow-x:auto;">
        <table class="agent-table agent-table-agen">
            <thead>
                <tr>
                    <th style="width:34px;text-align:center;">No</th>
                    <th>Nama Agen / Mitra</th>
                    <th>Area</th>
                    <th>Harga Khusus</th>
                    <th class="is-center">Galon Dititipkan</th>
                    <th class="is-center">Bulan Ini</th>
                    <th class="is-right">Piutang</th>
                    <th class="is-right" style="width:115px;text-align:right;">Tindakan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($agents as $agent)
                    @php
                        $agentDisplayDebt = (int) ($agent->calculated_debt ?? $agent->debt);
                    @endphp
                    <tr class="agent-data-row">
                        <td style="text-align:center;color:#64748b;font-weight:600;font-size:11.5px;padding:8px 4px;width:34px;">{{ $loop->iteration }}</td>
                        <td>
                            <div style="font-weight:600;color:#0f172a;font-size:12px;line-height:1.25;">{{ $agent->name }}</div>
                            @if($agent->phone)
                                <div style="font-size:10.5px;color:#64748b;margin-top:2px;">{{ $agent->phone }}</div>
                            @endif
                        </td>
                        <td style="color:#334155;font-size:11.5px;">
                            {{ $agent->service_area ?: '-' }}
                        </td>
                        <td style="color:#0f172a;font-weight:600;font-size:11.5px;white-space:nowrap;">
                            Rp {{ number_format($agent->special_price, 0, ',', '.') }}
                        </td>
                        <td class="is-center" style="font-weight:600;color:#0284c7;white-space:nowrap;">
                            <span class="badge" style="background:#e0f2fe;color:#0369a1;padding:2px 7px;font-size:10.5px;border-radius:6px;font-weight:700;" title="Wadah botol galon fisik TOYA yang standby di warung agen">
                                {{ (int) $agent->loaned_gallons }} galon
                            </span>
                        </td>
                        <td class="is-center" style="font-weight:700;color:#0f172a;font-size:11.5px;white-space:nowrap;">
                            {{ $agent->monthly_gallons }} galon
                        </td>
                        <td class="is-right" style="white-space:nowrap;">
                            @if($agentDisplayDebt > 0)
                                <span style="font-weight:700;color:#b91c1c;font-size:11.5px;">
                                    Rp {{ number_format($agentDisplayDebt, 0, ',', '.') }}
                                </span>
                            @else
                                <span style="color:#64748b;font-size:11.5px;">-</span>
                            @endif
                        </td>
                        <td class="is-right" style="text-align:right;white-space:nowrap;">
                            <div class="agent-actions-group">
                                {{-- 1. Tombol WhatsApp --}}
                                <a href="{{ $agent->whatsappUrl() }}"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="agent-btn-icon agent-btn-wa"
                                   title="Chat WhatsApp: {{ $agent->name }}"
                                   aria-label="WhatsApp">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor" style="display:block;">
                                        <path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.816 9.816 0 0 0 12.04 2zm.01 1.67c4.54 0 8.24 3.7 8.24 8.24 0 2.2-.86 4.28-2.42 5.84-1.56 1.56-3.64 2.42-5.84 2.42-1.44 0-2.86-.38-4.12-1.13l-.3-.18-3.06.8.82-2.98-.19-.31a8.18 8.18 0 0 1-1.25-4.46c0-4.54 3.7-8.24 8.24-8.24zm-3.61 4.15c-.2 0-.44.07-.67.33-.23.26-.88.86-.88 2.1s.9 2.44 1.02 2.61c.13.16 1.74 2.76 4.28 3.79.61.24 1.08.39 1.45.51.61.2 1.17.17 1.61.1.49-.07 1.52-.62 1.73-1.22.21-.6.21-1.12.15-1.22-.06-.11-.23-.17-.48-.3s-1.52-.75-1.75-.84c-.24-.08-.41-.13-.58.13-.17.26-.67.84-.82 1.01-.15.17-.3.19-.55.07-.25-.13-1.07-.39-2.03-1.25-.75-.67-1.26-1.5-1.41-1.75-.15-.26-.02-.39.11-.52.11-.11.25-.3.38-.44.13-.15.17-.26.25-.43.08-.17.04-.33-.02-.46-.06-.13-.58-1.41-.8-1.93-.21-.51-.43-.44-.59-.45l-.5-.01z"/>
                                    </svg>
                                </a>

                                @if($canManageAgents)
                                    {{-- 2. Tombol Ubah (Pensil) --}}
                                    <button type="button"
                                            class="agent-btn-icon agent-btn-edit"
                                            onclick="openEditAgentModal({{ json_encode($agent) }})"
                                            title="Ubah Agen"
                                            aria-label="Ubah">
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="display:block;">
                                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                        </svg>
                                    </button>

                                    {{-- 3. Tombol Hapus (Tempat Sampah) --}}
                                    <form id="formDeleteAgent-{{ $agent->id }}" action="{{ route('admin.agents.destroy', $agent) }}" method="POST" style="margin:0;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="button"
                                                class="agent-btn-icon agent-btn-del"
                                                onclick="confirmDeleteAgent({{ $agent->id }}, '{{ addslashes($agent->name) }}')"
                                                title="Hapus Agen"
                                                aria-label="Hapus">
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="display:block;">
                                                <polyline points="3 6 5 6 21 6"></polyline>
                                                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                                <line x1="10" y1="11" x2="10" y2="17"></line>
                                                <line x1="14" y1="11" x2="14" y2="17"></line>
                                            </svg>
                                        </button>
                                    </form>
                                @endif
                            </div>

                            <button type="button"
                                    class="agent-mob-toggle-btn"
                                    onclick="toggleAgentMobDetail('agentMobDetail-{{ $agent->id }}', this)"
                                    aria-expanded="false"
                                    aria-label="Lihat detail agen"
                                    title="Lihat detail">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <polyline points="6 9 12 15 18 9"></polyline>
                                </svg>
                            </button>
                        </td>
                    </tr>

                    <tr id="agentMobDetail-{{ $agent->id }}" class="agent-mobile-detail-row">
                        <td colspan="8" class="agent-mobile-detail-cell">
                            <div class="agent-mob-detail-grid">
                                <div>
                                    <div class="agent-mob-detail-lbl">Area</div>
                                    <div class="agent-mob-detail-val">{{ $agent->service_area ?: '-' }}</div>
                                </div>
                                <div>
                                    <div class="agent-mob-detail-lbl">Harga Khusus</div>
                                    <div class="agent-mob-detail-val">Rp {{ number_format($agent->special_price, 0, ',', '.') }}</div>
                                </div>
                                <div>
                                    <div class="agent-mob-detail-lbl">Galon Dititipkan</div>
                                    <div class="agent-mob-detail-val" style="color:#0284c7;">{{ (int) $agent->loaned_gallons }} galon</div>
                                </div>
                                <div>
                                    <div class="agent-mob-detail-lbl">Piutang</div>
                                    <div class="agent-mob-detail-val" style="color:{{ $agentDisplayDebt > 0 ? '#b91c1c' : '#64748b' }};">
                                        {{ $agentDisplayDebt > 0 ? 'Rp '.number_format($agentDisplayDebt, 0, ',', '.') : '-' }}
                                    </div>
                                </div>
                                @if($agent->address || $agent->notes)
                                    <div style="grid-column:1 / -1;">
                                        <div class="agent-mob-detail-lbl">Alamat / Catatan</div>
                                        <div class="agent-mob-detail-val" style="font-weight:500;color:#475569;">{{ $agent->address ?: $agent->notes }}</div>
                                    </div>
                                @endif
                            </div>
                            <div class="agent-mob-detail-actions">
                                <a href="{{ $agent->whatsappUrl() }}" target="_blank" rel="noopener noreferrer" class="agent-mob-action-btn agent-mob-action-wa">
                                    Chat WA
                                </a>
                                @if($canManageAgents)
                                    <button type="button" class="agent-mob-action-btn" onclick="openEditAgentModal({{ json_encode($agent) }})">
                                        Ubah
                                    </button>
                                    <button type="button" class="agent-mob-action-btn agent-mob-action-del" onclick="confirmDeleteAgent({{ $agent->id }}, '{{ addslashes($agent->name) }}')">
                                        Hapus
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="text-align:center;padding:24px;color:#64748b;">
                            Belum ada data agen.@if($canManageAgents) Silakan klik tombol <strong>+ Tambah agen</strong> di atas.@endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Bagian Calon Agen / Permohonan Pendaftaran Online (Jika ada) --}}
@if($registrations->isNotEmpty())
    <div style="margin-top:24px;" class="agent-table-card">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">
            <h3 style="font-size:15px;font-weight:700;color:#0f172a;margin:0;">
                Permohonan Calon Agen Online ({{ $registrations->count() }})
            </h3>
            <span style="font-size:12px;color:#64748b;">Pendaftaran masuk dari website / form publik</span>
        </div>

        <div style="overflow-x:auto;">
            <table class="agent-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Usaha</th>
                        <th>Pemohon</th>
                        <th>WhatsApp</th>
                        <th>Area</th>
                        <th>Status</th>
                        <th class="is-right">Aksi Verifikasi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($registrations as $reg)
                        <tr>
                            <td><span style="font-family:monospace;font-weight:700;">{{ $reg->registration_code }}</span></td>
                            <td style="font-weight:600;">{{ $reg->business_name }}</td>
                            <td>{{ $reg->applicant_name }}</td>
                            <td>{{ $reg->phone }}</td>
                            <td>{{ $reg->service_area ?: '-' }}</td>
                            <td>
                                @if($reg->status === 'disetujui')
                                    <span class="badge badge-selesai">Disetujui</span>
                                @elseif($reg->status === 'ditolak')
                                    <span class="badge badge-batal">Ditolak</span>
                                @else
                                    <span class="badge badge-baru">Menunggu</span>
                                @endif
                            </td>
                            <td class="is-right">
                                <div style="display:inline-flex;align-items:center;justify-content:flex-end;gap:6px;flex-wrap:wrap;">
                                    @if($canManageAgents && $reg->status === 'menunggu_verifikasi')
                                        <form action="{{ route('admin.agents.status', $reg) }}" method="POST" style="margin:0;">
                                            @csrf
                                            <input type="hidden" name="status" value="disetujui">
                                            <button type="submit" class="btn btn-sm btn-primary" style="height:28px;padding:0 10px;font-size:11.5px;">Setujui</button>
                                        </form>
                                        <form action="{{ route('admin.agents.status', $reg) }}" method="POST" style="margin:0;">
                                            @csrf
                                            <input type="hidden" name="status" value="ditolak">
                                            <button type="submit" class="btn btn-sm btn-secondary" style="height:28px;padding:0 8px;font-size:11.5px;color:#dc2626;">Tolak</button>
                                        </form>
                                    @else
                                        <span style="font-size:12px;color:#64748b;margin-right:4px;">{{ $reg->statusLabel() }}</span>
                                    @endif

                                    @if($canManageAgents)
                                        <button type="button"
                                                class="btn-table-action btn-table-edit"
                                                style="width:28px;height:28px;padding:0;display:inline-flex;align-items:center;justify-content:center;border-radius:7px;"
                                                onclick="openEditRegistrationModal({{ json_encode([
                                                    'id' => $reg->id,
                                                    'code' => $reg->registration_code,
                                                    'business_name' => $reg->business_name,
                                                    'applicant_name' => $reg->applicant_name,
                                                    'phone' => $reg->phone,
                                                    'service_area' => $reg->service_area ?? '',
                                                    'address' => $reg->address ?? '',
                                                    'status' => $reg->status,
                                                    'update_url' => route('admin.agents.registrations.update', $reg),
                                                ]) }})"
                                                title="Edit Permohonan"
                                                aria-label="Edit">
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M12 20h9"></path>
                                                <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path>
                                            </svg>
                                        </button>
                                        <form id="formDeleteReg-{{ $reg->id }}" action="{{ route('admin.agents.registrations.destroy', $reg) }}" method="POST" style="margin:0;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button"
                                                    class="btn-table-action btn-table-delete"
                                                    style="width:28px;height:28px;padding:0;display:inline-flex;align-items:center;justify-content:center;border-radius:7px;border:1px solid #fca5a5;color:#dc2626;background:#ffffff;"
                                                    onclick="confirmDeleteRegistration({{ $reg->id }}, {{ json_encode($reg->registration_code) }}, {{ json_encode($reg->business_name) }})"
                                                    title="Hapus Permohonan"
                                                    aria-label="Hapus">
                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                    <polyline points="3 6 5 6 21 6"></polyline>
                                                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                                </svg>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

@elseif($activeTab === 'pelanggan')
{{-- ========================================================================= --}}
{{-- TAB 2: PELANGGAN AGEN                                                     --}}
{{-- ========================================================================= --}}
<div class="agent-table-card">
    <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:14px;">
        <div>
            <h3 style="font-size:15px;font-weight:700;color:#0f172a;margin:0;">Daftar Pelanggan Agen</h3>
            <p style="font-size:12.5px;color:#64748b;margin:3px 0 0;">Daftar akun pelanggan toko/warung mitra agen yang terhubung di sistem database.</p>
        </div>
        <form method="GET" action="{{ route('admin.agents.index') }}" class="agent-search-form">
            <input type="hidden" name="tab" value="pelanggan">
            <input type="text" name="q_customer" value="{{ request('q_customer') }}" placeholder="Cari nama, nomor HP, kode..." class="form-control agent-search-input-cust" style="height:34px;font-size:12.5px;padding:0 10px;border:1px solid #cbd5e1;border-radius:6px;">
            <button type="submit" class="btn btn-sm btn-primary" style="height:34px;padding:0 12px;font-size:12.5px;border-radius:6px;">Cari</button>
            @if(request('q_customer'))
                <a href="{{ route('admin.agents.index', ['tab' => 'pelanggan']) }}" class="btn btn-sm btn-outline" style="height:34px;padding:0 10px;font-size:12px;border-radius:6px;">Reset</a>
            @endif
        </form>
    </div>

    <div class="agent-table-scroll" style="overflow-x:auto;">
        <table class="agent-table agent-table-pelanggan">
            <thead>
                <tr>
                    <th style="width:34px;text-align:center;">No</th>
                    <th style="width:85px;">ID Pelanggan</th>
                    <th>Pelanggan</th>
                    <th>Area Layanan</th>
                    <th>Catatan Khusus</th>
                    <th class="is-center" style="width:80px;">Pesanan</th>
                    <th class="is-right" style="width:105px;">Total Belanja</th>
                    <th class="is-right" style="width:120px;text-align:right;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($agentCustomers as $cust)
                    <tr class="agent-data-row">
                        <td style="text-align:center;color:#64748b;font-weight:600;font-size:11.5px;padding:8px 4px;width:34px;">{{ $loop->iteration + ($agentCustomers->currentPage() - 1) * $agentCustomers->perPage() }}</td>
                        <td style="white-space:nowrap;">
                            <span style="font-size:10.5px;padding:2px 6px;font-family:monospace;font-weight:700;color:#0284c7;background:#f0f9ff;border:1px solid #bae6fd;border-radius:4px;">
                                {{ $cust->customer_code ?: '-' }}
                            </span>
                        </td>
                        <td>
                            <div style="font-weight:600;color:#0f172a;font-size:12px;line-height:1.3;">{{ $cust->name }}</div>
                            @if($cust->phone)
                                <div style="font-size:10.5px;color:#64748b;margin-top:2px;">{{ $cust->phone }}</div>
                            @endif
                        </td>
                        <td style="color:#334155;font-size:11.5px;">{{ $cust->service_area ?: '-' }}</td>
                        <td style="color:#64748b;font-size:11.5px;line-height:1.3;">{{ $cust->special_notes ?: '-' }}</td>
                        <td class="is-center" style="font-weight:700;color:#0f172a;font-size:11.5px;white-space:nowrap;">{{ number_format($cust->total_orders, 0, ',', '.') }} kali</td>
                        <td class="is-right" style="font-weight:700;color:#059669;font-size:12px;white-space:nowrap;">Rp {{ number_format($cust->total_spent, 0, ',', '.') }}</td>
                        <td class="is-right" style="text-align:right;white-space:nowrap;">
                            <div class="agent-actions-group">
                                @if($cust->phone)
                                    <a href="https://wa.me/{{ preg_replace('/^0/', '62', preg_replace('/[^\d]/', '', $cust->phone)) }}"
                                       target="_blank"
                                       rel="noopener"
                                       class="agent-btn-icon agent-btn-wa"
                                       title="Chat WhatsApp {{ $cust->name }}"
                                       aria-label="WhatsApp">
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor">
                                            <path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.816 9.816 0 0 0 12.04 2zm.01 1.67c4.54 0 8.24 3.7 8.24 8.24 0 2.2-.86 4.28-2.42 5.84-1.56 1.56-3.64 2.42-5.84 2.42-1.44 0-2.86-.38-4.12-1.13l-.3-.18-3.06.8.82-2.98-.19-.31a8.18 8.18 0 0 1-1.25-4.46c0-4.54 3.7-8.24 8.24-8.24zm-3.61 4.15c-.2 0-.44.07-.67.33-.23.26-.88.86-.88 2.1s.9 2.44 1.02 2.61c.13.16 1.74 2.76 4.28 3.79.61.24 1.08.39 1.45.51.61.2 1.17.17 1.61.1.49-.07 1.52-.62 1.73-1.22.21-.6.21-1.12.15-1.22-.06-.11-.23-.17-.48-.3s-1.52-.75-1.75-.84c-.24-.08-.41-.13-.58.13-.17.26-.67.84-.82 1.01-.15.17-.3.19-.55.07-.25-.13-1.07-.39-2.03-1.25-.75-.67-1.26-1.5-1.41-1.75-.15-.26-.02-.39.11-.52.11-.11.25-.3.38-.44.13-.15.17-.26.25-.43.08-.17.04-.33-.02-.46-.06-.13-.58-1.41-.8-1.93-.21-.51-.43-.44-.59-.45l-.5-.01z"/>
                                        </svg>
                                    </a>
                                @endif

                                {{-- Lihat di Menu Pelanggan --}}
                                <a href="{{ route('admin.customers.index', ['customer_id' => $cust->id]) }}"
                                   class="agent-btn-icon agent-btn-detail"
                                   title="Lihat Detail di Menu Pelanggan"
                                   aria-label="Detail">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                        <polyline points="14 2 14 8 20 8"></polyline>
                                        <line x1="16" y1="13" x2="8" y2="13"></line>
                                        <line x1="16" y1="17" x2="8" y2="17"></line>
                                    </svg>
                                </a>

                                @if($canManageAgents)
                                    {{-- Edit Pelanggan (Pensil) --}}
                                    <button type="button"
                                            class="agent-btn-icon agent-btn-edit"
                                            onclick="openEditCustomerModal({{ json_encode($cust) }})"
                                            title="Ubah Data Pelanggan Agen"
                                            aria-label="Ubah">
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                        </svg>
                                    </button>

                                    {{-- Hapus Pelanggan (Tong Sampah) --}}
                                    <form id="formDeleteCustomer-{{ $cust->id }}" action="{{ route('admin.customers.destroy', $cust) }}" method="POST" style="margin:0;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="button"
                                                class="agent-btn-icon agent-btn-del"
                                                onclick="confirmDeleteCustomer({{ $cust->id }}, '{{ addslashes($cust->name) }}')"
                                                title="Hapus Pelanggan Agen"
                                                aria-label="Hapus">
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                <polyline points="3 6 5 6 21 6"></polyline>
                                                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                                <line x1="10" y1="11" x2="10" y2="17"></line>
                                                <line x1="14" y1="11" x2="14" y2="17"></line>
                                            </svg>
                                        </button>
                                    </form>
                                @endif
                            </div>

                            <button type="button"
                                    class="agent-mob-toggle-btn"
                                    onclick="toggleAgentMobDetail('agentCustMobDetail-{{ $cust->id }}', this)"
                                    aria-expanded="false"
                                    aria-label="Lihat detail pelanggan agen"
                                    title="Lihat detail">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <polyline points="6 9 12 15 18 9"></polyline>
                                </svg>
                            </button>
                        </td>
                    </tr>

                    <tr id="agentCustMobDetail-{{ $cust->id }}" class="agent-mobile-detail-row">
                        <td colspan="8" class="agent-mobile-detail-cell">
                            <div class="agent-mob-detail-grid">
                                <div>
                                    <div class="agent-mob-detail-lbl">ID Pelanggan</div>
                                    <div class="agent-mob-detail-val">{{ $cust->customer_code ?: '-' }}</div>
                                </div>
                                <div>
                                    <div class="agent-mob-detail-lbl">Area Layanan</div>
                                    <div class="agent-mob-detail-val">{{ $cust->service_area ?: '-' }}</div>
                                </div>
                                @if($cust->special_notes)
                                    <div style="grid-column:1 / -1;">
                                        <div class="agent-mob-detail-lbl">Catatan Khusus</div>
                                        <div class="agent-mob-detail-val" style="font-weight:500;color:#475569;">{{ $cust->special_notes }}</div>
                                    </div>
                                @endif
                            </div>
                            <div class="agent-mob-detail-actions">
                                @if($cust->phone)
                                    <a href="https://wa.me/{{ preg_replace('/^0/', '62', preg_replace('/[^\d]/', '', $cust->phone)) }}" target="_blank" rel="noopener" class="agent-mob-action-btn agent-mob-action-wa">
                                        Chat WA
                                    </a>
                                @endif
                                <a href="{{ route('admin.customers.index', ['customer_id' => $cust->id]) }}" class="agent-mob-action-btn agent-mob-action-detail">
                                    Detail
                                </a>
                                @if($canManageAgents)
                                    <button type="button" class="agent-mob-action-btn" onclick="openEditCustomerModal({{ json_encode($cust) }})">
                                        Ubah
                                    </button>
                                    <button type="button" class="agent-mob-action-btn agent-mob-action-del" onclick="confirmDeleteCustomer({{ $cust->id }}, '{{ addslashes($cust->name) }}')">
                                        Hapus
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="text-align:center;padding:24px;color:#64748b;">
                            Tidak ditemukan data pelanggan untuk agen.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($agentCustomers->hasPages())
        <div style="margin-top:14px;">
            {{ $agentCustomers->appends(['tab' => 'pelanggan', 'q_customer' => request('q_customer')])->links() }}
        </div>
    @endif
</div>

@elseif($activeTab === 'pesanan')
{{-- ========================================================================= --}}
{{-- TAB 3: PESANAN AGEN                                                       --}}
{{-- ========================================================================= --}}
{{-- 3 KPI Singkat Pesanan Agen --}}
<div class="agent-kpi-row agent-kpi-row-3">
    <div class="agent-kpi-box">
        <div class="agent-kpi-lbl">Total pesanan agen</div>
        <div class="agent-kpi-val">{{ number_format($agentOrderStats['total_orders'], 0, ',', '.') }}</div>
    </div>
    <div class="agent-kpi-box" style="border-left: 3px solid #10b981;">
        <div class="agent-kpi-lbl">Total nominal transaksi</div>
        <div class="agent-kpi-val" style="color:#059669;">Rp {{ number_format($agentOrderStats['total_sales'], 0, ',', '.') }}</div>
    </div>
    <div class="agent-kpi-box">
        <div class="agent-kpi-lbl">Total galon terkirim</div>
        <div class="agent-kpi-val">{{ number_format($agentOrderStats['total_gallons'], 0, ',', '.') }} galon</div>
    </div>
</div>

<div class="agent-table-card">
    <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:14px;">
        <div>
            <h3 style="font-size:15px;font-weight:700;color:#0f172a;margin:0;">Riwayat Pesanan Agen</h3>
            <p style="font-size:12.5px;color:#64748b;margin:3px 0 0;">Daftar seluruh transaksi pemesanan galon oleh agen atau melalui agen.</p>
        </div>
        <form method="GET" action="{{ route('admin.agents.index') }}" class="agent-search-form">
            <input type="hidden" name="tab" value="pesanan">
            <select name="order_status" class="form-control" style="height:34px;font-size:12px;padding:0 8px;border:1px solid #cbd5e1;border-radius:6px;" onchange="this.form.submit()">
                <option value="">Semua Status</option>
                <option value="selesai" {{ request('order_status') === 'selesai' ? 'selected' : '' }}>Selesai</option>
                <option value="diproses" {{ request('order_status') === 'diproses' ? 'selected' : '' }}>Diproses</option>
                <option value="menunggu" {{ request('order_status') === 'menunggu' ? 'selected' : '' }}>Menunggu</option>
                <option value="dibatalkan" {{ request('order_status') === 'dibatalkan' ? 'selected' : '' }}>Dibatalkan</option>
            </select>
            <input type="text" name="q_order" value="{{ request('q_order') }}" placeholder="Cari no. order / nama..." class="form-control agent-search-input-ord" style="height:34px;font-size:12.5px;padding:0 10px;border:1px solid #cbd5e1;border-radius:6px;">
            <button type="submit" class="btn btn-sm btn-primary" style="height:34px;padding:0 12px;font-size:12.5px;border-radius:6px;">Cari</button>
            @if(request('q_order') || request('order_status'))
                <a href="{{ route('admin.agents.index', ['tab' => 'pesanan']) }}" class="btn btn-sm btn-outline" style="height:34px;padding:0 10px;font-size:12px;border-radius:6px;">Reset</a>
            @endif
        </form>
    </div>

    <div class="agent-table-scroll" style="overflow-x:auto;">
        <table class="agent-table agent-table-pesanan">
            <thead>
                <tr>
                    <th style="width:34px;text-align:center;">No</th>
                    <th style="width:125px;">No. Pesanan</th>
                    <th>Pelanggan / Agen</th>
                    <th>Pesanan</th>
                    <th style="width:90px;">Antar / ambil</th>
                    <th style="width:75px;">Bayar</th>
                    <th style="width:85px;">Total</th>
                    <th style="width:75px;">Status</th>
                    <th class="is-right" style="width:120px;text-align:right;">Tindakan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($agentOrders as $ord)
                    <tr class="agent-data-row">
                        <td style="text-align:center;color:#64748b;font-weight:600;font-size:11.5px;padding:8px 4px;width:34px;">{{ $loop->iteration + ($agentOrders->currentPage() - 1) * $agentOrders->perPage() }}</td>
                        <td style="white-space:nowrap;">
                            <a href="{{ route('admin.orders.show', $ord) }}" style="font-family:ui-monospace,SFMono-Regular,Menlo,Monaco,Consolas,monospace;font-weight:700;color:#0284c7;text-decoration:none;font-size:11.5px;" title="Lihat detail pesanan">
                                {{ $ord->order_number }}
                            </a>
                            <div style="color:#64748b;font-size:10.5px;margin-top:2px;">
                                {{ $ord->created_at ? $ord->created_at->format('d/m/Y H:i') : '-' }}
                            </div>
                        </td>
                        <td>
                            <div style="font-weight:600;color:#0f172a;font-size:12px;line-height:1.25;">{{ $ord->customer_name }}</div>
                            @if($ord->customer_phone)
                                <div style="font-size:10.5px;color:#64748b;margin-top:2px;">{{ $ord->customer_phone }}</div>
                            @endif
                        </td>
                        <td>
                            <div style="font-size:11.5px;font-weight:600;color:#0f172a;">
                                Isi Ulang × {{ (int) ($ord->qty_isi_ulang ?: $ord->quantity) }}
                            </div>
                            @if($ord->qty_galon_baru > 0)
                                <div style="font-size:10px;color:#64748b;margin-top:1px;">+ Beli Baru × {{ $ord->qty_galon_baru }}</div>
                            @endif
                        </td>
                        <td>
                            <div style="font-size:11.5px;font-weight:600;color:#0f172a;">{{ $ord->delivery_method === 'diantar' ? 'Antar' : 'Ambil' }}</div>
                            @if($ord->delivery_method === 'diantar')
                                <div style="font-size:10px;color:#0284c7;font-weight:500;margin-top:1px;">
                                    {{ ($ord->courier_name && $ord->courier_name !== 'Belum ditentukan') ? $ord->courier_name : 'Belum ditentukan' }}
                                </div>
                            @endif
                        </td>
                        <td style="white-space:nowrap;">
                            <div style="font-size:11.5px;font-weight:600;color:#334155;">{{ strtoupper($ord->payment_method ?: 'Tunai') }}</div>
                            @if($ord->payment_status === 'lunas')
                                <span style="font-size:10px;color:#16a34a;font-weight:600;">Lunas</span>
                            @else
                                <span style="font-size:10px;color:#dc2626;font-weight:600;">Piutang</span>
                            @endif
                        </td>
                        <td style="font-weight:700;color:#0f172a;font-size:12px;white-space:nowrap;">
                            Rp {{ number_format($ord->total, 0, ',', '.') }}
                        </td>
                        <td style="white-space:nowrap;">
                            @if($ord->status === 'selesai')
                                <span class="badge badge-selesai" style="font-size:10px;padding:2px 6px;">Selesai</span>
                            @elseif($ord->status === 'dibatalkan')
                                <span class="badge badge-batal" style="font-size:10px;padding:2px 6px;">Batal</span>
                            @elseif($ord->status === 'dikirim' || $ord->status === 'diantar')
                                <span class="badge badge-antar" style="font-size:10px;padding:2px 6px;">Diantar</span>
                            @else
                                <span class="badge badge-baru" style="font-size:10px;padding:2px 6px;">{{ ucfirst($ord->status) }}</span>
                            @endif
                        </td>
                        <td class="is-right" style="text-align:right;white-space:nowrap;">
                            <div class="agent-actions-group">
                                {{-- 1. Cetak Nota --}}
                                <a href="{{ route('admin.orders.print-invoice', ['order' => $ord->id, 'format' => 'thermal58']) }}"
                                   target="_blank"
                                   rel="noopener"
                                   class="agent-btn-icon agent-btn-receipt"
                                   title="Cetak Struk / Nota Termal"
                                   aria-label="Nota">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                        <polyline points="6 9 6 2 18 2 18 9"></polyline>
                                        <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                                        <rect x="6" y="14" width="12" height="8"></rect>
                                    </svg>
                                </a>

                                {{-- 2. Detail Pesanan --}}
                                <a href="{{ route('admin.orders.show', $ord) }}"
                                   class="agent-btn-icon agent-btn-detail"
                                   title="Lihat Detail Pesanan & Faktur Resmi"
                                   aria-label="Detail">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                        <polyline points="14 2 14 8 20 8"></polyline>
                                        <line x1="16" y1="13" x2="8" y2="13"></line>
                                        <line x1="16" y1="17" x2="8" y2="17"></line>
                                    </svg>
                                </a>

                                @if($canManageAgents)
                                    {{-- 3. Ubah Pesanan (Pensil) --}}
                                    <button type="button"
                                            class="agent-btn-icon agent-btn-edit"
                                            onclick="openEditOrderModal({{ json_encode([
                                                'id' => $ord->id,
                                                'order_number' => $ord->order_number,
                                                'customer_name' => $ord->customer_name,
                                                'customer_phone' => $ord->customer_phone,
                                                'qty_isi_ulang' => (int) ($ord->qty_isi_ulang ?: $ord->quantity),
                                                'unit_price' => (int) ($ord->unit_price ?: 6000),
                                                'qty_galon_baru' => (int) ($ord->qty_galon_baru ?: 0),
                                                'delivery_method' => $ord->delivery_method ?: 'diantar',
                                                'courier_name' => $ord->courier_name ?: 'Belum ditentukan',
                                                'payment_method' => $ord->payment_method ?: 'tunai',
                                                'payment_status' => $ord->payment_status ?: 'lunas',
                                                'status' => $ord->status ?: 'selesai',
                                                'notes' => $ord->notes ?: '',
                                                'delivery_date' => $ord->delivery_date ? $ord->delivery_date->format('Y-m-d') : ($ord->created_at ? $ord->created_at->format('Y-m-d') : now()->toDateString()),
                                            ]) }})"
                                            title="Ubah Pesanan Agen"
                                            aria-label="Ubah">
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                        </svg>
                                    </button>

                                    {{-- 4. Hapus Pesanan (Tong Sampah) --}}
                                    <form id="formDeleteOrder-{{ $ord->id }}" action="{{ route('admin.orders.destroy', $ord) }}" method="POST" style="margin:0;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="button"
                                                class="agent-btn-icon agent-btn-del"
                                                onclick="confirmDeleteOrder({{ $ord->id }}, '{{ addslashes($ord->order_number) }}', '{{ addslashes($ord->customer_name) }}')"
                                                title="Hapus Pesanan Agen"
                                                aria-label="Hapus">
                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                <polyline points="3 6 5 6 21 6"></polyline>
                                                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                                <line x1="10" y1="11" x2="10" y2="17"></line>
                                                <line x1="14" y1="11" x2="14" y2="17"></line>
                                            </svg>
                                        </button>
                                    </form>
                                @endif
                            </div>

                            <button type="button"
                                    class="agent-mob-toggle-btn"
                                    onclick="toggleAgentMobDetail('agentOrdMobDetail-{{ $ord->id }}', this)"
                                    aria-expanded="false"
                                    aria-label="Lihat detail pesanan agen"
                                    title="Lihat detail">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <polyline points="6 9 12 15 18 9"></polyline>
                                </svg>
                            </button>
                        </td>
                    </tr>

                    <tr id="agentOrdMobDetail-{{ $ord->id }}" class="agent-mobile-detail-row">
                        <td colspan="9" class="agent-mobile-detail-cell">
                            <div class="agent-mob-detail-grid">
                                <div>
                                    <div class="agent-mob-detail-lbl">No. Pesanan &amp; Waktu</div>
                                    <div class="agent-mob-detail-val">{{ $ord->order_number }}</div>
                                    <div style="font-size:10.5px;color:#64748b;">{{ $ord->created_at ? $ord->created_at->format('d/m/Y H:i') : '-' }}</div>
                                </div>
                                <div>
                                    <div class="agent-mob-detail-lbl">Pesanan</div>
                                    <div class="agent-mob-detail-val">
                                        Isi Ulang &times; {{ (int) ($ord->qty_isi_ulang ?: $ord->quantity) }}
                                        @if($ord->qty_galon_baru > 0)
                                            <span style="font-weight:500;color:#64748b;">(+ Baru &times; {{ $ord->qty_galon_baru }})</span>
                                        @endif
                                    </div>
                                </div>
                                <div>
                                    <div class="agent-mob-detail-lbl">Pengiriman</div>
                                    <div class="agent-mob-detail-val">
                                        {{ $ord->delivery_method === 'diantar' ? 'Antar' : 'Ambil Sendiri' }}
                                        @if($ord->delivery_method === 'diantar')
                                            &middot; {{ ($ord->courier_name && $ord->courier_name !== 'Belum ditentukan') ? $ord->courier_name : 'Belum ditentukan' }}
                                        @endif
                                    </div>
                                </div>
                                <div>
                                    <div class="agent-mob-detail-lbl">Pembayaran</div>
                                    <div class="agent-mob-detail-val">
                                        {{ strtoupper($ord->payment_method ?: 'Tunai') }} &middot;
                                        <span style="color:{{ $ord->payment_status === 'lunas' ? '#16a34a' : '#dc2626' }};">
                                            {{ $ord->payment_status === 'lunas' ? 'Lunas' : 'Piutang' }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <div class="agent-mob-detail-actions">
                                <a href="{{ route('admin.orders.print-invoice', ['order' => $ord->id, 'format' => 'thermal58']) }}" target="_blank" rel="noopener" class="agent-mob-action-btn">
                                    Nota
                                </a>
                                <a href="{{ route('admin.orders.show', $ord) }}" class="agent-mob-action-btn agent-mob-action-detail">
                                    Detail
                                </a>
                                @if($canManageAgents)
                                    <button type="button"
                                            class="agent-mob-action-btn"
                                            onclick="openEditOrderModal({{ json_encode([
                                                'id' => $ord->id,
                                                'order_number' => $ord->order_number,
                                                'customer_name' => $ord->customer_name,
                                                'customer_phone' => $ord->customer_phone,
                                                'qty_isi_ulang' => (int) ($ord->qty_isi_ulang ?: $ord->quantity),
                                                'unit_price' => (int) ($ord->unit_price ?: 6000),
                                                'qty_galon_baru' => (int) ($ord->qty_galon_baru ?: 0),
                                                'delivery_method' => $ord->delivery_method ?: 'diantar',
                                                'courier_name' => $ord->courier_name ?: 'Belum ditentukan',
                                                'payment_method' => $ord->payment_method ?: 'tunai',
                                                'payment_status' => $ord->payment_status ?: 'lunas',
                                                'status' => $ord->status ?: 'selesai',
                                                'notes' => $ord->notes ?: '',
                                                'delivery_date' => $ord->delivery_date ? $ord->delivery_date->format('Y-m-d') : ($ord->created_at ? $ord->created_at->format('Y-m-d') : now()->toDateString()),
                                            ]) }})">
                                        Ubah
                                    </button>
                                    <button type="button" class="agent-mob-action-btn agent-mob-action-del" onclick="confirmDeleteOrder({{ $ord->id }}, '{{ addslashes($ord->order_number) }}', '{{ addslashes($ord->customer_name) }}')">
                                        Hapus
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" style="text-align:center;padding:24px;color:#64748b;">
                            Tidak ditemukan transaksi pesanan untuk agen.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($agentOrders->hasPages())
        <div style="margin-top:14px;">
            {{ $agentOrders->appends(['tab' => 'pesanan', 'q_order' => request('q_order'), 'order_status' => request('order_status')])->links() }}
        </div>
    @endif
</div>
@endif

{{-- Modal Tambah / Edit Agen --}}
@if($canManageAgents)
<div id="agentModal" class="agent-modal-backdrop">
    <div class="agent-modal-box">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;">
            <h3 id="agentModalTitle" style="font-size:16px;font-weight:700;color:#0f172a;margin:0;">Tambah Agen</h3>
            <button type="button" onclick="closeAgentModal()" style="border:none;background:none;font-size:18px;color:#64748b;cursor:pointer;">&times;</button>
        </div>

        <form id="agentForm" action="{{ route('admin.agents.store') }}" method="POST">
            @csrf
            <input type="hidden" id="agentFormMethod" name="_method" value="POST">

            <div style="margin-bottom:12px;">
                <label class="form-label" for="agentName">Nama Agen</label>
                <input type="text"
                       id="agentName"
                       name="name"
                       class="form-control"
                       required
                       placeholder="Contoh: Warung Asep / Toko Berkah">
            </div>

            <div style="margin-bottom:12px;">
                <label class="form-label" for="agentPhone">Nomor WhatsApp / HP</label>
                <input type="text"
                       id="agentPhone"
                       name="phone"
                       class="form-control"
                       required
                       placeholder="Contoh: 0857-1010-3345">
            </div>

            <input type="hidden" id="agentArea" name="service_area" value="">

            <div style="margin-bottom:12px;">
                <label class="form-label" for="agentSpecialPrice">Harga Khusus / Galon (Rp)</label>
                <input type="text"
                       inputmode="numeric"
                       id="agentSpecialPrice"
                       name="special_price"
                       class="form-control"
                       required
                       placeholder="Contoh: 6.000"
                       oninput="formatRupiahInput(this)"
                       value="6.000">
            </div>

            <div id="agentEditStatsWrap" style="display:none;grid-template-columns:1fr 1fr 1fr;gap:10px;margin-bottom:12px;">
                <div>
                    <label class="form-label" for="agentLoanedGallons" title="Wadah botol galon fisik TOYA yang standby di warung agen">Galon Dititipkan</label>
                    <input type="text"
                           inputmode="numeric"
                           id="agentLoanedGallons"
                           name="loaned_gallons"
                           class="form-control"
                           placeholder="0"
                           oninput="formatRupiahInput(this)"
                           value="0">
                </div>
                <div>
                    <label class="form-label" for="agentMonthlyGallons">Galon Bulan Ini</label>
                    <input type="text"
                           inputmode="numeric"
                           id="agentMonthlyGallons"
                           name="monthly_gallons"
                           class="form-control"
                           placeholder="0"
                           oninput="formatRupiahInput(this)"
                           value="0">
                </div>
                <div>
                    <label class="form-label" for="agentDebt">Piutang (Rp)</label>
                    <input type="text"
                           inputmode="numeric"
                           id="agentDebt"
                           name="debt"
                           class="form-control"
                           placeholder="0"
                           oninput="formatRupiahInput(this)"
                           value="0">
                </div>
            </div>

            <div style="margin-bottom:16px;">
                <label class="form-label" for="agentNotes">Catatan / Alamat</label>
                <input type="text"
                       id="agentNotes"
                       name="notes"
                       class="form-control"
                       placeholder="Contoh: Patokan dekat pos kamling">
            </div>

            <div style="display:flex;align-items:center;justify-content:flex-end;gap:8px;">
                <button type="button" class="btn btn-secondary" onclick="closeAgentModal()">Batal</button>
                <button type="submit" id="agentBtnSubmit" class="btn btn-primary">Simpan Agen</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Input Pesanan Agen --}}
<div id="agentOrderModal" class="agent-modal-backdrop">
    <div class="agent-modal-box" style="max-width:540px;">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;">
            <h3 style="margin:0;font-size:17px;font-weight:700;color:#0f172a;">Input Pesanan Agen</h3>
            <button type="button" onclick="closeAgentOrderModal()" style="background:transparent;border:none;font-size:18px;color:#94a3b8;cursor:pointer;">✕</button>
        </div>

        <form id="agentOrderForm" action="{{ route('admin.agents.orders.store') }}" method="POST">
            @csrf
            <div style="margin-bottom:12px;">
                <label class="form-label" for="ordAgentSelect">Pilih Mitra Agen <span style="color:#ef4444;">*</span></label>
                <select id="ordAgentSelect" name="agent_id" class="form-select" required onchange="onSelectAgentOrder(this)">
                    <option value="">-- Pilih Agen --</option>
                    @foreach($agents as $ag)
                        <option value="{{ $ag->id }}"
                                data-price="{{ (int) $ag->special_price }}"
                                data-area="{{ $ag->service_area }}"
                                data-phone="{{ $ag->phone }}">
                            {{ $ag->name }} ({{ $ag->service_area ?: 'Area -' }} · Harga: Rp {{ number_format($ag->special_price, 0, ',', '.') }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px;">
                <div>
                    <label class="form-label" for="ordQtyIsi">Jumlah Isi Ulang (Galon) <span style="color:#ef4444;">*</span></label>
                    <input type="number" id="ordQtyIsi" name="qty_isi_ulang" class="form-control" min="0" value="10" required oninput="calcAgentOrderTotal()">
                </div>
                <div>
                    <label class="form-label" for="ordUnitPrice">Harga Khusus per Galon (Rp) <span style="color:#ef4444;">*</span></label>
                    <input type="number" id="ordUnitPrice" name="unit_price" class="form-control" min="1000" value="6000" required oninput="calcAgentOrderTotal()">
                </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px;">
                <div>
                    <label class="form-label" for="ordQtyBaru">Beli Kemasan Galon Baru</label>
                    <input type="number" id="ordQtyBaru" name="qty_galon_baru" class="form-control" min="0" value="0" oninput="calcAgentOrderTotal()">
                    <span style="font-size:11px;color:#64748b;">@ Rp 45.000 / galon baru</span>
                </div>
                <div>
                    <label class="form-label" for="ordOrderDate">Tanggal Pesanan</label>
                    <input type="date" id="ordOrderDate" name="order_date" class="form-control" value="{{ now()->toDateString() }}">
                </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px;">
                <div>
                    <label class="form-label" for="ordDeliveryMethod">Metode Pengiriman</label>
                    <select id="ordDeliveryMethod" name="delivery_method" class="form-select" onchange="toggleAgentCourier(this)">
                        <option value="diantar" selected>Diantar Kurir</option>
                        <option value="ambil_sendiri">Ambil Sendiri di Depot</option>
                    </select>
                </div>
                <div id="ordCourierWrap">
                    <label class="form-label" for="ordCourierName">Nama Kurir</label>
                    <select id="ordCourierName" name="courier_name" class="form-select">
                        <option value="Belum ditentukan">Belum ditentukan</option>
                        @foreach($couriers ?? [] as $cr)
                            <option value="{{ $cr->name }}">{{ $cr->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px;">
                <div>
                    <label class="form-label" for="ordPaymentMethod">Cara Bayar</label>
                    <select id="ordPaymentMethod" name="payment_method" class="form-select">
                        <option value="tunai" selected>Tunai / Cash</option>
                        <option value="transfer">Transfer Bank</option>
                        <option value="qris">QRIS</option>
                        <option value="piutang">Piutang (Nota Gantung)</option>
                    </select>
                </div>
                <div>
                    <label class="form-label" for="ordPaymentStatus">Status Bayar</label>
                    <select id="ordPaymentStatus" name="payment_status" class="form-select" onchange="toggleAgentPaidAmount(this)">
                        <option value="lunas" selected>Lunas</option>
                        <option value="belum_dibayar">Belum Dibayar (Piutang)</option>
                        <option value="sebagian">Sebagian (DP/Cicil)</option>
                    </select>
                </div>
            </div>

            <div id="ordPaidAmountWrap" style="margin-bottom:12px;display:none;">
                <label class="form-label" for="ordPaidAmount">Nominal yang Sudah Dibayar (Rp)</label>
                <input type="number" id="ordPaidAmount" name="paid_amount" class="form-control" min="0" value="0">
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px;">
                <div>
                    <label class="form-label" for="ordStatus">Status Pesanan</label>
                    <select id="ordStatus" name="status" class="form-select">
                        <option value="selesai" selected>Langsung Selesai</option>
                        <option value="diproses">Diproses</option>
                        <option value="dikirim">Diantar / Dikirim</option>
                    </select>
                </div>
                <div>
                    <label class="form-label" for="ordNotes">Catatan</label>
                    <input type="text" id="ordNotes" name="notes" class="form-control" placeholder="Contoh: Titip galon pinjaman">
                </div>
            </div>

            {{-- Ringkasan Total --}}
            <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:12px 14px;margin-bottom:14px;display:flex;align-items:center;justify-content:space-between;">
                <span style="font-size:13px;font-weight:600;color:#475569;">Total Tagihan:</span>
                <span id="ordTotalDisplay" style="font-size:18px;font-weight:800;color:#059669;">Rp 60.000</span>
            </div>

            <div style="display:flex;align-items:center;justify-content:flex-end;gap:8px;">
                <button type="button" class="btn btn-secondary" onclick="closeAgentOrderModal()">Batal</button>
                <button type="submit" class="btn btn-primary" style="background:#059669;border-color:#059669;">Simpan Pesanan Agen</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Ubah Pelanggan Agen --}}
<div id="editCustomerModal" class="agent-modal-backdrop">
    <div class="agent-modal-box" style="max-width:500px;">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;">
            <h3 id="editCustomerModalTitle" style="margin:0;font-size:16px;font-weight:700;color:#0f172a;">Ubah Pelanggan Agen</h3>
            <button type="button" onclick="closeEditCustomerModal()" style="border:none;background:none;font-size:18px;color:#64748b;cursor:pointer;">&times;</button>
        </div>

        <form id="editCustomerForm" action="" method="POST">
            @csrf
            @method('PUT')

            <div style="margin-bottom:12px;">
                <label class="form-label" for="editCustName">Nama Pelanggan <span style="color:#ef4444;">*</span></label>
                <input type="text" id="editCustName" name="name" class="form-control" required placeholder="Nama Toko / Warung / Pelanggan">
            </div>

            <div style="margin-bottom:12px;">
                <label class="form-label" for="editCustPhone">Nomor WhatsApp / HP</label>
                <input type="text" id="editCustPhone" name="phone" class="form-control" placeholder="08xxxxxxxxxx">
            </div>

            <div style="margin-bottom:12px;">
                <label class="form-label" for="editCustArea">Area Layanan</label>
                <input type="text" id="editCustArea" name="service_area" class="form-control" placeholder="Contoh: Dusun 1 / Cilacap Kota">
            </div>

            <div style="margin-bottom:12px;">
                <label class="form-label" for="editCustNotes">Catatan Khusus</label>
                <input type="text" id="editCustNotes" name="special_notes" class="form-control" placeholder="Contoh: Agen (Harga khusus Rp 6.000)">
            </div>

            <div style="margin-bottom:16px;">
                <label class="form-label" for="editCustAddress">Alamat Lengkap</label>
                <textarea id="editCustAddress" name="address" class="form-control" rows="2" placeholder="Alamat lengkap toko / warung"></textarea>
            </div>

            <div style="display:flex;align-items:center;justify-content:flex-end;gap:8px;">
                <button type="button" class="btn btn-secondary" onclick="closeEditCustomerModal()">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Ubah Pesanan Agen --}}
<div id="editOrderModal" class="agent-modal-backdrop">
    <div class="agent-modal-box" style="max-width:540px;">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;">
            <div>
                <h3 id="editOrderModalTitle" style="margin:0;font-size:16px;font-weight:700;color:#0f172a;">Ubah Pesanan Agen</h3>
                <span id="editOrderModalSubtitle" style="font-size:12px;color:#64748b;">No. Order: -</span>
            </div>
            <button type="button" onclick="closeEditOrderModal()" style="border:none;background:none;font-size:18px;color:#64748b;cursor:pointer;">&times;</button>
        </div>

        <form id="editOrderForm" action="" method="POST">
            @csrf
            @method('PUT')

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px;">
                <div>
                    <label class="form-label" for="editOrdCustName">Nama Pemesan <span style="color:#ef4444;">*</span></label>
                    <input type="text" id="editOrdCustName" name="customer_name" class="form-control" required>
                </div>
                <div>
                    <label class="form-label" for="editOrdCustPhone">No. WhatsApp <span style="color:#ef4444;">*</span></label>
                    <input type="text" id="editOrdCustPhone" name="customer_phone" class="form-control" required>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px;">
                <div>
                    <label class="form-label" for="editOrdQtyIsi">Jumlah Isi Ulang (Galon) <span style="color:#ef4444;">*</span></label>
                    <input type="number" id="editOrdQtyIsi" name="qty_isi_ulang" class="form-control" min="0" required oninput="calcEditOrderTotal()">
                </div>
                <div>
                    <label class="form-label" for="editOrdUnitPrice">Harga per Galon (Rp) <span style="color:#ef4444;">*</span></label>
                    <input type="number" id="editOrdUnitPrice" name="unit_price" class="form-control" min="0" required oninput="calcEditOrderTotal()">
                </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px;">
                <div>
                    <label class="form-label" for="editOrdQtyBaru">Beli Galon Baru</label>
                    <input type="number" id="editOrdQtyBaru" name="qty_galon_baru" class="form-control" min="0" value="0" oninput="calcEditOrderTotal()">
                </div>
                <div>
                    <label class="form-label" for="editOrdDeliveryDate">Tanggal Pesanan</label>
                    <input type="date" id="editOrdDeliveryDate" name="delivery_date" class="form-control">
                </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px;">
                <div>
                    <label class="form-label" for="editOrdDeliveryMethod">Metode Pengiriman</label>
                    <select id="editOrdDeliveryMethod" name="delivery_method" class="form-select" onchange="toggleEditOrderCourier(this)">
                        <option value="diantar">Diantar Kurir</option>
                        <option value="ambil_sendiri">Ambil Sendiri di Depot</option>
                    </select>
                </div>
                <div id="editOrdCourierWrap">
                    <label class="form-label" for="editOrdCourierName">Nama Kurir</label>
                    <select id="editOrdCourierName" name="courier_name" class="form-select">
                        <option value="Belum ditentukan">Belum ditentukan</option>
                        @foreach($couriers ?? [] as $cr)
                            <option value="{{ $cr->name }}">{{ $cr->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px;">
                <div>
                    <label class="form-label" for="editOrdPaymentMethod">Cara Bayar</label>
                    <select id="editOrdPaymentMethod" name="payment_method" class="form-select">
                        <option value="tunai">Tunai / Cash</option>
                        <option value="transfer">Transfer Bank</option>
                        <option value="qris">QRIS</option>
                        <option value="piutang">Piutang</option>
                    </select>
                </div>
                <div>
                    <label class="form-label" for="editOrdPaymentStatus">Status Bayar</label>
                    <select id="editOrdPaymentStatus" name="payment_status" class="form-select">
                        <option value="lunas">Lunas</option>
                        <option value="belum_dibayar">Belum Dibayar (Piutang)</option>
                        <option value="sebagian">Sebagian</option>
                    </select>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px;">
                <div>
                    <label class="form-label" for="editOrdStatus">Status Pesanan</label>
                    <select id="editOrdStatus" name="status" class="form-select">
                        <option value="selesai">Selesai</option>
                        <option value="diproses">Diproses</option>
                        <option value="dikirim">Diantar / Dikirim</option>
                        <option value="dibatalkan">Dibatalkan</option>
                    </select>
                </div>
                <div>
                    <label class="form-label" for="editOrdNotes">Catatan</label>
                    <input type="text" id="editOrdNotes" name="notes" class="form-control" placeholder="Catatan pesanan">
                </div>
            </div>

            <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:12px 14px;margin-bottom:14px;display:flex;align-items:center;justify-content:space-between;">
                <span style="font-size:13px;font-weight:600;color:#475569;">Perkiraan Total:</span>
                <span id="editOrdTotalDisplay" style="font-size:18px;font-weight:800;color:#059669;">Rp 0</span>
            </div>

            <div style="display:flex;align-items:center;justify-content:flex-end;gap:8px;">
                <button type="button" class="btn btn-secondary" onclick="closeEditOrderModal()">Batal</button>
                <button type="submit" class="btn btn-primary" style="background:#0284c7;border-color:#0284c7;">Simpan Perubahan Pesanan</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openAgentOrderModal() {
        document.getElementById('agentOrderModal').style.display = 'flex';
        calcAgentOrderTotal();
    }

    function closeAgentOrderModal() {
        document.getElementById('agentOrderModal').style.display = 'none';
    }

    function onSelectAgentOrder(el) {
        if (!el) return;
        const opt = el.options[el.selectedIndex];
        if (opt && opt.dataset.price) {
            document.getElementById('ordUnitPrice').value = opt.dataset.price;
        }
        calcAgentOrderTotal();
    }

    function toggleAgentCourier(el) {
        const wrap = document.getElementById('ordCourierWrap');
        if (!wrap) return;
        wrap.style.display = (el.value === 'diantar') ? 'block' : 'none';
    }

    function toggleAgentPaidAmount(el) {
        const wrap = document.getElementById('ordPaidAmountWrap');
        if (!wrap) return;
        wrap.style.display = (el.value === 'sebagian') ? 'block' : 'none';
    }

    function calcAgentOrderTotal() {
        const qtyIsi = parseInt(document.getElementById('ordQtyIsi')?.value || 0, 10);
        const priceIsi = parseInt(document.getElementById('ordUnitPrice')?.value || 0, 10);
        const qtyBaru = parseInt(document.getElementById('ordQtyBaru')?.value || 0, 10);
        const priceBaru = 45000;

        const total = (qtyIsi * priceIsi) + (qtyBaru * priceBaru);
        const disp = document.getElementById('ordTotalDisplay');
        if (disp) {
            disp.textContent = 'Rp ' + new Intl.NumberFormat('id-ID').format(total);
        }
    }
    function formatRupiahInput(el) {
        if (!el) return;
        let raw = el.value.replace(/[^\d]/g, '');
        if (!raw) {
            el.value = '';
            return;
        }
        el.value = new Intl.NumberFormat('id-ID').format(raw);
    }

    function toggleAgentHelp() {
        const c = document.getElementById('agentHelpContent');
        const arrow = document.getElementById('agentHelpArrow');
        if (!c) return;
        const isHidden = c.style.display === 'none';
        c.style.display = isHidden ? 'block' : 'none';
        if (arrow) arrow.style.transform = isHidden ? 'rotate(180deg)' : 'rotate(0deg)';
    }

    function openAddAgentModal() {
        document.getElementById('agentModalTitle').textContent = 'Tambah Agen';
        document.getElementById('agentFormMethod').value = 'POST';
        document.getElementById('agentForm').action = "{{ route('admin.agents.store') }}";
        document.getElementById('agentName').value = '';
        document.getElementById('agentPhone').value = '';
        document.getElementById('agentArea').value = '';
        document.getElementById('agentSpecialPrice').value = '6.000';
        document.getElementById('agentLoanedGallons').value = '0';
        document.getElementById('agentMonthlyGallons').value = '0';
        document.getElementById('agentDebt').value = '0';
        document.getElementById('agentNotes').value = '';
        const editStatsWrap = document.getElementById('agentEditStatsWrap');
        if (editStatsWrap) editStatsWrap.style.display = 'none';
        document.getElementById('agentBtnSubmit').textContent = 'Simpan Agen';
        document.getElementById('agentModal').style.display = 'flex';
        document.getElementById('agentName').focus();
    }

    function openEditAgentModal(agent) {
        document.getElementById('agentModalTitle').textContent = 'Ubah Agen: ' + agent.name;
        document.getElementById('agentFormMethod').value = 'PUT';
        document.getElementById('agentForm').action = "{{ url('admin/agen-toya') }}/" + agent.id;
        document.getElementById('agentName').value = agent.name || '';
        document.getElementById('agentPhone').value = agent.phone || '';
        document.getElementById('agentArea').value = agent.service_area || '';
        document.getElementById('agentSpecialPrice').value = new Intl.NumberFormat('id-ID').format(agent.special_price || 6000);
        document.getElementById('agentLoanedGallons').value = new Intl.NumberFormat('id-ID').format(agent.loaned_gallons || 0);
        document.getElementById('agentMonthlyGallons').value = new Intl.NumberFormat('id-ID').format(agent.monthly_gallons || 0);
        document.getElementById('agentDebt').value = new Intl.NumberFormat('id-ID').format(agent.debt || 0);
        document.getElementById('agentNotes').value = agent.notes || '';
        const editStatsWrap = document.getElementById('agentEditStatsWrap');
        if (editStatsWrap) editStatsWrap.style.display = 'grid';
        document.getElementById('agentBtnSubmit').textContent = 'Perbarui Agen';
        document.getElementById('agentModal').style.display = 'flex';
        document.getElementById('agentName').focus();
    }

    function closeAgentModal() {
        document.getElementById('agentModal').style.display = 'none';
    }

    function confirmDeleteAgent(id, name) {
        if (confirm('Hapus agen "' + name + '" dari daftar agen?')) {
            document.getElementById('formDeleteAgent-' + id).submit();
        }
    }

    function openEditCustomerModal(cust) {
        document.getElementById('editCustomerModalTitle').textContent = 'Ubah Pelanggan: ' + cust.name;
        document.getElementById('editCustomerForm').action = "{{ url('admin/pelanggan') }}/" + cust.id;
        document.getElementById('editCustName').value = cust.name || '';
        document.getElementById('editCustPhone').value = cust.phone || '';
        document.getElementById('editCustArea').value = cust.service_area || '';
        document.getElementById('editCustNotes').value = cust.special_notes || '';
        document.getElementById('editCustAddress').value = cust.address || '';
        document.getElementById('editCustomerModal').style.display = 'flex';
        document.getElementById('editCustName').focus();
    }

    function closeEditCustomerModal() {
        document.getElementById('editCustomerModal').style.display = 'none';
    }

    function confirmDeleteCustomer(id, name) {
        if (confirm('Hapus pelanggan agen "' + name + '" dari daftar pelanggan?')) {
            document.getElementById('formDeleteCustomer-' + id).submit();
        }
    }

    function openEditOrderModal(ord) {
        document.getElementById('editOrderModalTitle').textContent = 'Ubah Pesanan: ' + ord.order_number;
        document.getElementById('editOrderModalSubtitle').textContent = 'Pemesan: ' + ord.customer_name;
        document.getElementById('editOrderForm').action = "{{ url('admin/pesanan') }}/" + ord.id;
        document.getElementById('editOrdCustName').value = ord.customer_name || '';
        document.getElementById('editOrdCustPhone').value = ord.customer_phone || '';
        document.getElementById('editOrdQtyIsi').value = ord.qty_isi_ulang || 0;
        document.getElementById('editOrdUnitPrice').value = ord.unit_price || 6000;
        document.getElementById('editOrdQtyBaru').value = ord.qty_galon_baru || 0;
        document.getElementById('editOrdDeliveryDate').value = ord.delivery_date || '';
        document.getElementById('editOrdDeliveryMethod').value = ord.delivery_method || 'diantar';
        document.getElementById('editOrdCourierName').value = ord.courier_name || 'Belum ditentukan';
        document.getElementById('editOrdPaymentMethod').value = ord.payment_method || 'tunai';
        document.getElementById('editOrdPaymentStatus').value = ord.payment_status || 'lunas';
        document.getElementById('editOrdStatus').value = ord.status || 'selesai';
        document.getElementById('editOrdNotes').value = ord.notes || '';
        toggleEditOrderCourier(document.getElementById('editOrdDeliveryMethod'));
        calcEditOrderTotal();
        document.getElementById('editOrderModal').style.display = 'flex';
    }

    function closeEditOrderModal() {
        document.getElementById('editOrderModal').style.display = 'none';
    }

    function toggleEditOrderCourier(el) {
        const wrap = document.getElementById('editOrdCourierWrap');
        if (!wrap) return;
        wrap.style.display = (el.value === 'diantar') ? 'block' : 'none';
    }

    function calcEditOrderTotal() {
        const qtyIsi = parseInt(document.getElementById('editOrdQtyIsi')?.value || 0, 10);
        const priceIsi = parseInt(document.getElementById('editOrdUnitPrice')?.value || 0, 10);
        const qtyBaru = parseInt(document.getElementById('editOrdQtyBaru')?.value || 0, 10);
        const priceBaru = 45000;
        const total = (qtyIsi * priceIsi) + (qtyBaru * priceBaru);
        const disp = document.getElementById('editOrdTotalDisplay');
        if (disp) {
            disp.textContent = 'Rp ' + new Intl.NumberFormat('id-ID').format(total);
        }
    }

    function confirmDeleteOrder(id, orderNumber, custName) {
        if (confirm('Hapus pesanan agen ' + orderNumber + ' a.n. "' + custName + '" secara permanen?')) {
            document.getElementById('formDeleteOrder-' + id).submit();
        }
    }

    function openEditRegistrationModal(data) {
        const modal = document.getElementById('editRegistrationModal');
        const form = document.getElementById('editRegistrationForm');
        if (!modal || !form) return;

        form.action = data.update_url;
        document.getElementById('editRegModalTitle').textContent = 'Edit Permohonan ' + data.code;
        document.getElementById('editRegBusinessName').value = data.business_name || '';
        document.getElementById('editRegApplicantName').value = data.applicant_name || '';
        document.getElementById('editRegPhone').value = data.phone || '';
        document.getElementById('editRegArea').value = data.service_area || '';
        document.getElementById('editRegAddress').value = data.address || '';
        document.getElementById('editRegStatus').value = data.status || 'menunggu_verifikasi';
        modal.style.display = 'flex';
    }

    function closeEditRegistrationModal() {
        const modal = document.getElementById('editRegistrationModal');
        if (modal) modal.style.display = 'none';
    }

    function confirmDeleteRegistration(id, code, businessName) {
        if (confirm('Hapus permohonan calon agen ' + code + ' ("' + businessName + '") secara permanen?')) {
            document.getElementById('formDeleteReg-' + id).submit();
        }
    }
</script>

{{-- Modal Edit Permohonan Calon Agen Online --}}
<div id="editRegistrationModal" class="agent-modal-backdrop" style="display:none;">
    <div class="agent-modal-box" style="max-width:500px;">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;">
            <h3 id="editRegModalTitle" style="margin:0;font-size:16px;font-weight:700;color:#0f172a;">Edit Permohonan Calon Agen</h3>
            <button type="button" onclick="closeEditRegistrationModal()" style="border:none;background:none;font-size:18px;color:#64748b;cursor:pointer;">&times;</button>
        </div>

        <form id="editRegistrationForm" action="" method="POST">
            @csrf
            @method('PUT')

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px;">
                <div>
                    <label class="form-label" for="editRegBusinessName">Nama Usaha *</label>
                    <input type="text" id="editRegBusinessName" name="business_name" class="form-control" required>
                </div>
                <div>
                    <label class="form-label" for="editRegApplicantName">Nama Pemohon *</label>
                    <input type="text" id="editRegApplicantName" name="applicant_name" class="form-control" required>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px;">
                <div>
                    <label class="form-label" for="editRegPhone">Nomor WhatsApp *</label>
                    <input type="text" id="editRegPhone" name="phone" class="form-control" required>
                </div>
                <div>
                    <label class="form-label" for="editRegStatus">Status</label>
                    <select id="editRegStatus" name="status" class="form-select">
                        <option value="menunggu_verifikasi">Menunggu Verifikasi</option>
                        <option value="disetujui">Disetujui (Agen Aktif)</option>
                        <option value="ditolak">Ditolak</option>
                    </select>
                </div>
            </div>

            <div style="margin-bottom:12px;">
                <label class="form-label" for="editRegArea">Area</label>
                <input type="text" id="editRegArea" name="service_area" class="form-control" placeholder="Contoh: Dusun 1 / Cilacap Kota">
            </div>

            <div style="margin-bottom:16px;">
                <label class="form-label" for="editRegAddress">Alamat</label>
                <input type="text" id="editRegAddress" name="address" class="form-control" placeholder="Alamat lengkap usaha">
            </div>

            <div style="display:flex;align-items:center;justify-content:flex-end;gap:8px;">
                <button type="button" class="btn btn-secondary" onclick="closeEditRegistrationModal()">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Reset Data Agen (dengan konfirmasi ketik RESET) --}}
<div id="resetAgentsModal" class="agent-modal-overlay" style="display:none;" onclick="if(event.target === this) closeResetAgentsModal()">
    <div class="agent-modal-card" style="max-width:460px;">
        <div class="agent-modal-header">
            <h3 style="margin:0;font-size:15.5px;font-weight:700;color:#0f172a;">Reset Data Menu Agen</h3>
            <button type="button" class="agent-modal-close" onclick="closeResetAgentsModal()">&times;</button>
        </div>

        <form method="POST" action="{{ route('admin.agents.reset') }}">
            @csrf
            <p style="font-size:12.5px;color:#64748b;margin:0 0 12px 0;line-height:1.45;">
                Pilih jenis reset yang diinginkan. Data pesanan &amp; laporan keuangan utama tetap aman tidak terhapus.
            </p>

            <div style="display:flex;flex-direction:column;gap:8px;margin-bottom:14px;">
                <label style="display:flex;align-items:flex-start;gap:9px;padding:10px 12px;border:1.5px solid #fecaca;background:#fff5f5;border-radius:8px;cursor:pointer;">
                    <input type="radio" name="scope" value="all_agents" checked style="margin-top:3px;">
                    <span>
                        <strong style="display:block;font-size:12.5px;color:#991b1b;">Kosongkan daftar agen &amp; permohonan calon agen</strong>
                        <span style="display:block;font-size:11.5px;color:#7f1d1d;">Menghapus daftar agen dan permohonan calon agen agar menu Agen kosong dan siap diisi mulai bulan baru.</span>
                    </span>
                </label>

                <label style="display:flex;align-items:flex-start;gap:9px;padding:10px 12px;border:1.5px solid #dbeafe;background:#f8fbff;border-radius:8px;cursor:pointer;">
                    <input type="radio" name="scope" value="monthly_only" style="margin-top:3px;">
                    <span>
                        <strong style="display:block;font-size:12.5px;color:#1e3a8a;">Reset hitungan galon bulanan agen ke 0 saja</strong>
                        <span style="display:block;font-size:11.5px;color:#475569;">Daftar agen tetap tersimpan, hanya kolom galon/bulan yang direset ke 0 untuk awal bulan baru.</span>
                    </span>
                </label>
            </div>

            <div style="margin-bottom:14px;padding:10px 12px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;">
                <label for="resetAgentsConfirmInput" style="display:block;font-size:12px;font-weight:600;color:#334155;margin-bottom:6px;">
                    Ketik <strong style="color:#dc2626;font-family:monospace;">RESET</strong> untuk konfirmasi:
                </label>
                <input type="text"
                       id="resetAgentsConfirmInput"
                       autocomplete="off"
                       placeholder="Ketik RESET"
                       oninput="syncResetAgentsBtn()"
                       class="form-control"
                       style="font-weight:600;">
            </div>

            <div style="display:flex;align-items:center;justify-content:flex-end;gap:8px;">
                <button type="button" class="btn btn-secondary" onclick="closeResetAgentsModal()">Batal</button>
                <button type="submit" id="btnSubmitResetAgents" class="btn btn-danger" disabled style="opacity:0.45;cursor:not-allowed;">Reset Sekarang</button>
            </div>
        </form>
    </div>
</div>

<script>
    function syncResetAgentsBtn() {
        const inp = document.getElementById('resetAgentsConfirmInput');
        const btn = document.getElementById('btnSubmitResetAgents');
        if (!inp || !btn) return;
        const ok = inp.value.trim().toUpperCase() === 'RESET';
        btn.disabled = !ok;
        btn.style.opacity = ok ? '1' : '0.45';
        btn.style.cursor = ok ? 'pointer' : 'not-allowed';
    }

    function openResetAgentsModal() {
        const modal = document.getElementById('resetAgentsModal');
        const inp = document.getElementById('resetAgentsConfirmInput');
        if (inp) inp.value = '';
        syncResetAgentsBtn();
        if (modal) modal.style.display = 'flex';
    }

    function closeResetAgentsModal() {
        const modal = document.getElementById('resetAgentsModal');
        if (modal) modal.style.display = 'none';
    }
</script>
@endif

<script>
    function toggleAgentMobDetail(rowId, btn) {
        const row = document.getElementById(rowId);
        if (!row) return;
        const isOpen = row.classList.toggle('is-open');
        if (btn) {
            btn.classList.toggle('is-open', isOpen);
            btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        }
    }
</script>
@endsection
