@extends('admin.layout')

@section('title', 'Inventaris Galon & Produk')

@section('content')
@php
    $isManagerReadOnly = auth()->user() && method_exists(auth()->user(), 'isManager') && auth()->user()->isManager();
    $shortMonths = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
@endphp

<style>
    .ps-header {
        margin-bottom: 18px;
    }
    .ps-heading {
        font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
        font-size: 22px;
        font-weight: 700;
        color: #0f172a;
        letter-spacing: -0.4px;
        margin: 0;
    }
    .ps-subtitle {
        font-size: 13px;
        color: #64748b;
        margin-top: 4px;
    }
    .ps-top-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
        margin-bottom: 16px;
    }
    .ps-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 20px 22px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.02);
        margin-bottom: 16px;
    }
    .ps-top-grid .ps-card {
        margin-bottom: 0;
    }
    .ps-card-title {
        font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
        font-size: 15px;
        font-weight: 700;
        color: #0f172a;
        margin: 0 0 14px 0;
    }
    .ps-field {
        margin-bottom: 12px;
    }
    .ps-label {
        display: block;
        font-size: 12.5px;
        font-weight: 500;
        color: #475569;
        margin-bottom: 6px;
    }
    .ps-input, .ps-select {
        width: 100%;
        height: 40px;
        padding: 0 12px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-family: inherit;
        font-size: 13.5px;
        color: #0f172a;
        background: #ffffff;
        outline: none;
        box-sizing: border-box;
    }
    .ps-input:focus, .ps-select:focus {
        border-color: #1a6ee8;
        box-shadow: 0 0 0 3px rgba(26, 110, 232, 0.12);
    }
    .ps-btn-primary {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        height: 40px;
        padding: 0 18px;
        border: none;
        border-radius: 8px;
        background: #0d6efd;
        color: #ffffff;
        font-family: inherit;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        margin-top: 4px;
    }
    .ps-btn-primary:hover {
        background: #0b5ed7;
    }
    .ps-stock-stack {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    .ps-stock-box {
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 13px 16px;
        background: #ffffff;
    }
    .ps-stock-box-label {
        font-size: 12px;
        color: #64748b;
        margin-bottom: 4px;
    }
    .ps-stock-box-val {
        font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
        font-size: 19px;
        font-weight: 700;
        color: #0f172a;
        font-variant-numeric: tabular-nums;
    }
    .ps-mutasi-row {
        display: flex;
        align-items: flex-end;
        gap: 12px;
        flex-wrap: wrap;
        margin-bottom: 14px;
    }
    .ps-mutasi-select-wrap {
        flex: 1;
        min-width: 240px;
    }
    .ps-stepper {
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }
    .ps-step-btn {
        width: 40px;
        height: 40px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        background: #ffffff;
        color: #0f172a;
        font-size: 16px;
        font-weight: 600;
        cursor: pointer;
    }
    .ps-step-btn:hover {
        background: #f8fafc;
    }
    .ps-step-val {
        width: 68px;
        height: 40px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        text-align: center;
        font-family: inherit;
        font-size: 14.5px;
        font-weight: 700;
        color: #0f172a;
        background: #ffffff;
    }
    .ps-history-list {
        width: 100%;
    }
    .ps-history-row {
        display: grid;
        grid-template-columns: 160px 1fr 120px;
        align-items: center;
        gap: 12px;
        padding: 11px 0;
        border-bottom: 1px solid #f1f5f9;
        font-size: 13px;
        color: #1e293b;
    }
    .ps-history-row.has-action {
        grid-template-columns: 160px 1fr 110px 36px;
    }
    .ps-history-row:last-child {
        border-bottom: none;
    }
    .ps-history-date {
        color: #334155;
        font-weight: 500;
    }
    .ps-history-qty {
        text-align: right;
        font-weight: 500;
        color: #0f172a;
        font-variant-numeric: tabular-nums;
    }
    .ps-history-del {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 28px;
        height: 28px;
        border-radius: 6px;
        border: 1px solid #fecaca;
        background: #ffffff;
        color: #ef4444;
        cursor: pointer;
        padding: 0;
    }
    .ps-history-del:hover {
        background: #fef2f2;
        border-color: #dc2626;
        color: #dc2626;
    }
    @media (max-width: 820px) {
        .ps-top-grid {
            grid-template-columns: 1fr;
        }
        .ps-history-row {
            grid-template-columns: 95px 1fr 85px;
        }
        .ps-history-row.has-action {
            grid-template-columns: 85px 1fr 78px 30px;
        }
    }

    .ps-card-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        margin-bottom: 16px;
    }

    .ps-card-head .ps-card-title {
        margin-bottom: 0;
    }

    .ps-btn-sm {
        height: 34px;
        padding: 0 12px;
        font-size: 13px;
        border-radius: 7px;
    }

    .ps-btn-secondary {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        height: 38px;
        padding: 0 16px;
        border-radius: 8px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #1e293b;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
        transition: background 0.15s ease, border-color 0.15s ease;
    }

    .ps-btn-secondary:hover {
        background: #f8fafc;
        border-color: #94a3b8;
    }

    .ps-btn-danger-outline {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        height: 32px;
        padding: 0 10px;
        border-radius: 7px;
        border: 1px solid #fecaca;
        background: #ffffff;
        color: #b91c1c;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        transition: background 0.15s ease, border-color 0.15s ease;
    }

    .ps-btn-danger-outline:hover {
        background: #fef2f2;
        border-color: #fca5a5;
    }

    .ps-btn-edit {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        height: 32px;
        padding: 0 12px;
        border-radius: 7px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #0f172a;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        transition: background 0.15s ease, border-color 0.15s ease;
    }

    .ps-btn-edit:hover {
        background: #f8fafc;
        border-color: #94a3b8;
    }

    .ps-btn-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        min-width: 32px;
        border-radius: 7px;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        cursor: pointer;
        transition: all 0.15s ease;
        padding: 0;
        box-sizing: border-box;
    }

    .ps-btn-icon-edit {
        border-color: #cbd5e1;
        color: #334155;
        background: #ffffff;
    }

    .ps-btn-icon-edit:hover {
        background: #f8fafc;
        border-color: #94a3b8;
    }

    .ps-btn-icon-del {
        border-color: #fca5a5;
        color: #dc2626;
        background: #ffffff;
    }

    .ps-btn-icon-del:hover {
        background: #fef2f2;
        border-color: #f87171;
    }

    .ps-table-wrap {
        width: 100%;
        overflow-x: auto;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
    }

    .ps-table {
        width: 100%;
        border-collapse: collapse;
        min-width: 760px;
        font-size: 14px;
    }

    .ps-table thead th {
        background: #0d6efd;
        color: #ffffff;
        font-weight: 700;
        text-align: left;
        padding: 11px 12px;
        white-space: nowrap;
    }

    .ps-table thead th.is-num,
    .ps-table tbody td.is-num {
        text-align: right;
    }

    .ps-table thead th.is-center,
    .ps-table tbody td.is-center {
        text-align: center;
    }

    .ps-table tbody td {
        padding: 11px 12px;
        border-bottom: 1px solid #eef2f7;
        color: #0f172a;
        vertical-align: middle;
    }

    .ps-table tbody tr:last-child td {
        border-bottom: none;
    }

    .ps-table tbody tr.ps-item-row:hover {
        background: #f8fafc;
    }

    .ps-code-badge {
        display: inline-block;
        font-weight: 700;
        color: #0b2545;
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
    }

    .ps-profit-text {
        font-weight: 700;
        color: #15803d;
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
    }

    .ps-profit-text.is-negative {
        color: #b91c1c;
    }

    .ps-actions-cell {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        white-space: nowrap;
    }

    .ps-edit-drawer,
    .ps-add-drawer {
        background: #f8fafc;
        border: 1px solid #dbe4f0;
        border-radius: 10px;
        padding: 14px;
        margin-bottom: 16px;
    }

    .ps-edit-row td {
        background: #f8fafc;
        padding: 14px !important;
        border-bottom: 1px solid #dbe4f0 !important;
    }

    .ps-item-form-grid {
        display: grid;
        grid-template-columns: 110px minmax(180px, 1.8fr) 100px 130px 130px 120px;
        gap: 10px;
        align-items: end;
    }

    .ps-item-form-grid .ps-field {
        margin-bottom: 0;
    }

    .ps-item-form-grid .ps-input {
        height: 38px;
        font-size: 13.5px;
        padding: 0 10px;
    }

    .ps-profit-preview-box {
        height: 38px;
        display: flex;
        align-items: center;
        padding: 0 10px;
        border-radius: 8px;
        background: #ecfdf5;
        border: 1px solid #bbf7d0;
        font-size: 13.5px;
        font-weight: 700;
        color: #15803d;
        white-space: nowrap;
    }

    .ps-profit-preview-box.is-negative {
        background: #fef2f2;
        border-color: #fecaca;
        color: #b91c1c;
    }

    .ps-item-form-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-top: 12px;
    }

    .ps-physical-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
        gap: 12px;
    }
    .ps-mob-toggle-btn,
    .ps-mobile-detail-row {
        display: none;
    }
    @media (max-width: 960px) {
        .ps-item-form-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    @media (max-width: 768px) {
        .ps-card {
            padding: 14px 12px;
        }
        .ps-physical-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
            gap: 8px !important;
        }
        .ps-stock-box {
            padding: 10px 12px;
        }
        .ps-stock-box-label {
            font-size: 11px;
        }
        .ps-stock-box-val {
            font-size: 16px;
        }
        .ps-table-wrap {
            overflow-x: visible !important;
        }
        .ps-table {
            min-width: 0 !important;
            width: 100% !important;
            table-layout: fixed;
            font-size: 11.5px;
        }
        .ps-table thead th:nth-child(2),
        .ps-table thead th:nth-child(4),
        .ps-table thead th:nth-child(5),
        .ps-table tbody tr.ps-item-row > td:nth-child(2),
        .ps-table tbody tr.ps-item-row > td:nth-child(4),
        .ps-table tbody tr.ps-item-row > td:nth-child(5) {
            display: none !important;
        }
        .ps-table thead th {
            padding: 8px 4px !important;
            font-size: 10.5px;
            width: auto !important;
            min-width: 0 !important;
            white-space: normal !important;
        }
        .ps-table thead th:nth-child(8) {
            font-size: 0 !important;
            text-align: center !important;
        }
        .ps-table tbody tr.ps-item-row > td {
            padding: 9px 4px !important;
            font-size: 11.5px !important;
            width: auto !important;
            min-width: 0 !important;
            white-space: normal !important;
            word-break: break-word;
        }
        .ps-table thead th:nth-child(1),
        .ps-table tbody tr.ps-item-row > td:nth-child(1) { width: 8% !important; text-align: center !important; }
        .ps-table thead th:nth-child(3),
        .ps-table tbody tr.ps-item-row > td:nth-child(3) { width: 35% !important; }
        .ps-table thead th:nth-child(6),
        .ps-table tbody tr.ps-item-row > td:nth-child(6) { width: 24% !important; }
        .ps-table thead th:nth-child(7),
        .ps-table tbody tr.ps-item-row > td:nth-child(7) { width: 22% !important; }
        .ps-table thead th:nth-child(8),
        .ps-table tbody tr.ps-item-row > td:nth-child(8) { width: 11% !important; text-align: center !important; }

        .ps-table tbody tr.ps-item-row > td:nth-child(8) .ps-actions-cell {
            display: none !important;
        }
        .ps-mob-toggle-btn {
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
        .ps-mob-toggle-btn svg {
            transition: transform 0.2s ease;
        }
        .ps-mob-toggle-btn.is-open {
            background: #eff6ff;
            border-color: #93c5fd;
            color: #1d6fe8;
        }
        .ps-mob-toggle-btn.is-open svg {
            transform: rotate(180deg);
        }
        .ps-mobile-detail-row.is-open {
            display: table-row !important;
        }
        .ps-mobile-detail-cell {
            background: #f8fafc;
            padding: 10px 12px !important;
            border-bottom: 1px solid #e2e8f0;
        }
        .ps-mob-detail-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 8px;
            margin-bottom: 10px;
            font-size: 11.5px;
        }
        .ps-mob-detail-lbl {
            font-size: 10px;
            font-weight: 600;
            color: #64748b;
            margin-bottom: 2px;
        }
        .ps-mob-detail-val {
            font-weight: 600;
            color: #0f172a;
            word-break: break-word;
        }
        .ps-mob-detail-actions {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
            padding-top: 8px;
            border-top: 1px dashed #cbd5e1;
        }
    }
</style>

<div class="ps-header">
    <h1 class="ps-heading">Inventaris Galon & Produk</h1>
    <p class="ps-subtitle">Pencatatan inventaris fisik galon depot dan kelola data barang.</p>
</div>

@php
    $hasStockErrors = $errors->hasAny(['stock_water_ready', 'stock_empty_gallons', 'stock_damaged_gallons']);
    $hasMutateErrors = $errors->hasAny(['event_type', 'quantity', 'agent_id']);
    $totalLoanedOutside = $totalBorrowedGallons + ($totalAgentLoanedGallons ?? 0);
    $totalPhysicalGallons = $stockWaterReady + $stockEmptyGallons + $totalLoanedOutside + ($stockDamagedGallons ?? 0);
@endphp

{{-- Kartu Gabungan Inventaris Galon Fisik (+ Catat Mutasi & Perbarui Fisik dalam Pop-up) --}}
<div class="ps-card" style="margin-bottom:18px;">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;flex-wrap:wrap;gap:10px;">
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
            <h2 class="ps-card-title" style="margin:0;">Inventaris Galon Fisik</h2>
            <span style="display:inline-flex;align-items:center;font-size:12px;font-weight:600;color:#0284c7;background:#e0f2fe;border:1px solid #bae6fd;padding:2px 10px;border-radius:20px;">
                Total Aset: {{ number_format($totalPhysicalGallons, 0, ',', '.') }} galon
            </span>
        </div>

        @if(! $isManagerReadOnly)
            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                <button type="button"
                        onclick="toggleResetStockModal(true)"
                        class="ps-btn-danger-outline"
                        style="height:34px;padding:0 12px;font-size:12.5px;border-radius:8px;">
                    Reset
                </button>
                <button type="button"
                        id="btnToggleEditStock"
                        onclick="toggleEditStockModal(true)"
                        class="ps-btn-edit"
                        style="height:34px;padding:0 12px;font-size:12.5px;border-radius:8px;gap:5px;">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                    </svg>
                    <span>Perbarui Fisik</span>
                </button>
                <button type="button"
                        onclick="toggleMutateGallonModal(true)"
                        class="ps-btn-primary ps-btn-sm"
                        style="height:34px;">
                    + Catat Mutasi
                </button>
            </div>
        @endif
    </div>

    {{-- 4 Ringkasan Fisik Galon Sejajar --}}
    <div class="ps-physical-grid">
        <div class="ps-stock-box">
            <div class="ps-stock-box-label">Galon Kosong (Siap Diisi)</div>
            <div class="ps-stock-box-val">{{ number_format($stockEmptyGallons, 0, ',', '.') }} galon</div>
        </div>

        <div class="ps-stock-box">
            <div class="ps-stock-box-label">Galon Terisi (Siap Antar)</div>
            <div class="ps-stock-box-val" style="color:#0284c7;">{{ number_format($stockWaterReady, 0, ',', '.') }} galon</div>
        </div>

        <div class="ps-stock-box">
            <div class="ps-stock-box-label">Dipinjam / Dititipkan</div>
            <div class="ps-stock-box-val">{{ number_format($totalLoanedOutside, 0, ',', '.') }} galon</div>
            <div style="font-size:11px;color:#64748b;margin-top:2px;">
                {{ number_format($totalBorrowedGallons, 0, ',', '.') }} pelanggan &bull; {{ number_format($totalAgentLoanedGallons, 0, ',', '.') }} agen
            </div>
        </div>

        <div class="ps-stock-box" style="border-left: 3px solid #f87171;">
            <div class="ps-stock-box-label">Galon Rusak / Afkir</div>
            <div class="ps-stock-box-val" style="color: #ef4444;">{{ number_format($stockDamagedGallons ?? 0, 0, ',', '.') }} galon</div>
        </div>
    </div>
</div>

@if(! $isManagerReadOnly)
    {{-- Pop-up Modal: Reset Inventaris Galon Fisik --}}
    <div id="resetGallonStockModal" class="ps-modal-backdrop" style="display:none;" onclick="if (event.target === this) toggleResetStockModal(false);">
        <div class="ps-modal-box" style="max-width:420px;">
            <div class="ps-modal-header">
                <h2 class="ps-card-title" style="margin:0;color:#991b1b;">Reset Inventaris Galon Fisik</h2>
                <button type="button" class="ps-modal-close" onclick="toggleResetStockModal(false)" aria-label="Tutup">&times;</button>
            </div>

            <form action="{{ route('admin.products-stock.reset-physical') }}" method="POST" style="margin:0;">
                @csrf
                <p style="font-size:13px;color:#475569;line-height:1.5;margin:0 0 12px 0;">
                    Tindakan ini akan mengatur ulang <strong>Galon Kosong</strong>, <strong>Galon Terisi</strong>, dan <strong>Galon Rusak</strong> menjadi <strong>0 galon</strong>.
                </p>

                <div class="ps-field" style="margin-bottom:14px;">
                    <label class="ps-label" for="resetStockConfirmInput">Ketik <code style="color:#dc2626;font-weight:700;">RESET</code> untuk konfirmasi</label>
                    <input id="resetStockConfirmInput" type="text" name="confirm_text" class="ps-input" placeholder="RESET" autocomplete="off" required>
                </div>

                <div style="display:flex;justify-content:flex-end;gap:8px;padding-top:10px;border-top:1px solid #e2e8f0;">
                    <button type="button" class="ps-btn-edit" style="height:36px;padding:0 14px;" onclick="toggleResetStockModal(false)">Batal</button>
                    <button type="submit" class="ps-btn-primary" style="height:36px;padding:0 16px;background:#dc2626;border-color:#dc2626;">Reset ke 0</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Pop-up Modal 1: Catat Mutasi Galon (Tambah / Kurang / Pengisian) --}}
    <div id="mutateGallonModal"
         style="display: {{ $hasMutateErrors ? 'flex' : 'none' }};position:fixed;inset:0;background:rgba(15,23,42,0.48);backdrop-filter:blur(2px);align-items:center;justify-content:center;z-index:1200;padding:16px;"
         onclick="if (event.target === this) toggleMutateGallonModal(false);">
        <div style="background:#ffffff;border:1px solid #e2e8f0;border-radius:14px;width:100%;max-width:460px;max-height:90vh;overflow-y:auto;padding:20px 22px;box-shadow:0 20px 45px rgba(15,23,42,0.22);">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:14px;">
                <h3 style="margin:0;font-size:16px;font-weight:700;color:#0f172a;">Catat Mutasi Galon</h3>
                <button type="button" onclick="toggleMutateGallonModal(false)" aria-label="Tutup" style="background:transparent;border:none;font-size:20px;line-height:1;color:#94a3b8;cursor:pointer;padding:2px 6px;">&times;</button>
            </div>

            <form action="{{ route('admin.products-stock.mutate') }}" method="POST">
                @csrf
                <div class="ps-field" style="margin-bottom:12px;">
                    <label class="ps-label" for="psEventType">Aktivitas / Mutasi Galon</label>
                    <select id="psEventType" name="event_type" class="ps-select" onchange="toggleAgentSelectVisibility()">
                        <option value="beli_galon_baru" {{ old('event_type') === 'beli_galon_baru' ? 'selected' : '' }}>Beli Galon Baru (Tambah Aset Depot)</option>
                        <option value="galon_diisi" {{ old('event_type', 'galon_diisi') === 'galon_diisi' ? 'selected' : '' }}>Pengisian Galon di Depot (Kosong → Terisi Siap Antar)</option>
                        <option value="galon_keluar" {{ old('event_type') === 'galon_keluar' ? 'selected' : '' }}>Galon Terisi Diantar / Keluar</option>
                        <option value="kembali_pelanggan" {{ old('event_type') === 'kembali_pelanggan' ? 'selected' : '' }}>Galon Kosong Kembali dari Pelanggan</option>
                        @if($agents->isNotEmpty())
                            <option value="kirim_agen" {{ old('event_type') === 'kirim_agen' ? 'selected' : '' }}>Kirim / Penjualan Galon ke Agen</option>
                            <option value="titip_galon_agen" {{ old('event_type') === 'titip_galon_agen' ? 'selected' : '' }}>Titip Wadah Galon ke Mitra Agen</option>
                            <option value="tarik_galon_agen" {{ old('event_type') === 'tarik_galon_agen' ? 'selected' : '' }}>Tarik Wadah Galon dari Mitra Agen</option>
                            <option value="update_galon_agen" {{ old('event_type') === 'update_galon_agen' ? 'selected' : '' }}>Ubah Galon Agen Bulan Ini</option>
                        @endif
                        <option value="galon_rusak" {{ old('event_type') === 'galon_rusak' ? 'selected' : '' }}>Galon Rusak / Pecah / Afkir</option>
                        <option value="penyesuaian_kosong" {{ old('event_type') === 'penyesuaian_kosong' ? 'selected' : '' }}>Penyesuaian Galon Kosong di Depot (Opname)</option>
                        <option value="penyesuaian_siap" {{ old('event_type') === 'penyesuaian_siap' ? 'selected' : '' }}>Penyesuaian Galon Terisi di Depot (Opname)</option>
                    </select>
                </div>

                @if($agents->isNotEmpty())
                    <div class="ps-field" id="psAgentField" style="margin-bottom:12px;display: {{ in_array(old('event_type'), ['kirim_agen', 'titip_galon_agen', 'tarik_galon_agen', 'update_galon_agen'], true) ? 'block' : 'none' }};">
                        <label class="ps-label" for="psAgentId">Pilih Agen</label>
                        <select id="psAgentId" name="agent_id" class="ps-select">
                            <option value="">-- Pilih Mitra Agen --</option>
                            @foreach($agents as $ag)
                                <option value="{{ $ag->id }}" {{ (string) old('agent_id') === (string) $ag->id ? 'selected' : '' }}>
                                    {{ $ag->name }} (Galon bulan ini: {{ $ag->monthly_gallons }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="ps-field" style="margin-bottom:18px;">
                    <label class="ps-label" for="psQtyInput">Jumlah galon</label>
                    <div class="ps-stepper">
                        <button type="button" class="ps-step-btn" onclick="stepPsQty(-1)">−</button>
                        <input type="number" id="psQtyInput" name="quantity" class="ps-step-val" min="1" max="10000" value="{{ max(1, (int) old('quantity', 1)) }}" required>
                        <button type="button" class="ps-step-btn" onclick="stepPsQty(1)">+</button>
                    </div>
                </div>

                <div style="display:flex;justify-content:flex-end;gap:8px;">
                    <button type="button" class="ps-btn-secondary ps-btn-sm" onclick="toggleMutateGallonModal(false)">Batal</button>
                    <button type="submit" class="ps-btn-primary ps-btn-sm">Simpan Mutasi</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Pop-up Modal 2: Perbarui Fisik Galon Langsung (Edit) --}}
    <div id="editStockModal"
         style="display: {{ $hasStockErrors ? 'flex' : 'none' }};position:fixed;inset:0;background:rgba(15,23,42,0.48);backdrop-filter:blur(2px);align-items:center;justify-content:center;z-index:1200;padding:16px;"
         onclick="if (event.target === this) toggleEditStockModal(false);">
        <div style="background:#ffffff;border:1px solid #e2e8f0;border-radius:14px;width:100%;max-width:460px;max-height:90vh;overflow-y:auto;padding:20px 22px;box-shadow:0 20px 45px rgba(15,23,42,0.22);">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:14px;">
                <h3 style="margin:0;font-size:16px;font-weight:700;color:#0f172a;">Perbarui Fisik Galon</h3>
                <button type="button" onclick="toggleEditStockModal(false)" aria-label="Tutup" style="background:transparent;border:none;font-size:20px;line-height:1;color:#94a3b8;cursor:pointer;padding:2px 6px;">&times;</button>
            </div>

            <form id="stockEditForm" action="{{ route('admin.products-stock.direct-update') }}" method="POST">
                @csrf
                <div class="ps-field" style="margin-bottom:12px;">
                    <label class="ps-label" for="editEmptyStock">Galon Kosong di Depot (galon)</label>
                    <input type="number" id="editEmptyStock" name="stock_empty_gallons" class="ps-input" min="0" max="100000" value="{{ old('stock_empty_gallons', $stockEmptyGallons) }}" required>
                </div>

                <div class="ps-field" style="margin-bottom:12px;">
                    <label class="ps-label" for="editReadyStock">Galon Terisi di Depot (galon)</label>
                    <input type="number" id="editReadyStock" name="stock_water_ready" class="ps-input" min="0" max="100000" value="{{ old('stock_water_ready', $stockWaterReady) }}" required>
                </div>

                <div class="ps-field" style="margin-bottom:12px;">
                    <label class="ps-label" for="editDamagedStock">Galon Rusak / Afkir (galon)</label>
                    <input type="number" id="editDamagedStock" name="stock_damaged_gallons" class="ps-input" min="0" max="100000" value="{{ old('stock_damaged_gallons', $stockDamagedGallons ?? 0) }}">
                </div>

                <div class="ps-field" style="margin-bottom:14px;">
                    <div class="ps-label" style="margin-bottom:2px;">Dipinjam / Dititipkan di Luar</div>
                    <div style="font-size:12px;color:#64748b;">{{ number_format($totalLoanedOutside, 0, ',', '.') }} galon <span style="font-size:11px;color:#94a3b8;">(otomatis dari data pinjaman)</span></div>
                </div>

                @if($agents->isNotEmpty())
                    <div style="margin-top:12px;padding-top:12px;border-top:1px dashed #cbd5e1;margin-bottom:14px;">
                        <label class="ps-label" style="margin-bottom:6px;">Ubah Galon Agen:</label>
                        <div style="display:flex;flex-direction:column;gap:8px;">
                            @foreach($agents as $ag)
                                <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:6px;padding:8px 10px;">
                                    <div style="font-size:12px;font-weight:600;color:#1e293b;margin-bottom:4px;">{{ $ag->name }}</div>
                                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
                                        <div>
                                            <label style="font-size:11px;color:#64748b;display:block;margin-bottom:2px;">Galon Bulan Ini</label>
                                            <input type="number" name="agent_gallons[{{ $ag->id }}]" class="ps-input" min="0" max="100000" value="{{ $ag->monthly_gallons }}" style="height:32px;font-size:12.5px;">
                                        </div>
                                        <div>
                                            <label style="font-size:11px;color:#64748b;display:block;margin-bottom:2px;">Wadah Dititipkan</label>
                                            <input type="number" name="agent_loaned_gallons[{{ $ag->id }}]" class="ps-input" min="0" max="100000" value="{{ (int) $ag->loaned_gallons }}" style="height:32px;font-size:12.5px;">
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:14px;">
                    <button type="button" class="ps-btn-secondary ps-btn-sm" onclick="toggleEditStockModal(false)">Batal</button>
                    <button type="submit" class="ps-btn-primary ps-btn-sm">Simpan Fisik Galon</button>
                </div>
            </form>
        </div>
    </div>
@endif

{{-- Kartu Data barang --}}
<div class="ps-card">
    <div class="ps-card-head">
        <div>
            <h2 class="ps-card-title">Data barang</h2>
            <p class="ps-subtitle" style="margin-top: 2px;">Daftar kode barang, satuan, harga beli, harga jual, dan keuntungan per item.</p>
        </div>
        @if (! $isManagerReadOnly)
            <button type="button" class="ps-btn-primary ps-btn-sm" onclick="toggleAddItemCard()">+ Tambah barang</button>
        @endif
    </div>

    @if (! $isManagerReadOnly)
        @php
            $openAddItemModal = $errors->hasAny(['code', 'name', 'unit', 'purchase_price', 'selling_price']) && old('_editing_item_id') === '__add__';
        @endphp
        <div
            id="addInventoryItemCard"
            style="display: {{ $openAddItemModal ? 'flex' : 'none' }};position:fixed;inset:0;background:rgba(15,23,42,0.48);backdrop-filter:blur(2px);align-items:center;justify-content:center;z-index:1200;padding:16px;"
            onclick="if (event.target === this) toggleAddItemCard(false);"
        >
            <div style="background:#ffffff;border:1px solid #e2e8f0;border-radius:14px;width:100%;max-width:480px;max-height:90vh;overflow-y:auto;padding:20px 22px;box-shadow:0 20px 45px rgba(15,23,42,0.22);">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:16px;">
                    <h3 style="margin:0;font-size:16px;font-weight:700;color:#0f172a;">Tambah Barang Baru</h3>
                    <button type="button" onclick="toggleAddItemCard(false)" aria-label="Tutup" style="background:transparent;border:none;font-size:20px;line-height:1;color:#94a3b8;cursor:pointer;padding:2px 6px;">&times;</button>
                </div>

                <form action="{{ route('admin.products-stock.items.store') }}" method="POST">
                    @csrf
                    <input type="hidden" name="_editing_item_id" value="__add__">

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px;">
                        <div class="ps-field">
                            <label class="ps-label" for="addItemCode">Kode Barang</label>
                            <input
                                id="addItemCode"
                                type="text"
                                name="code"
                                class="ps-input"
                                placeholder="TY-106"
                                value="{{ old('_editing_item_id') === '__add__' ? old('code') : '' }}"
                                required
                            >
                        </div>
                        <div class="ps-field">
                            <label class="ps-label" for="addItemUnit">Satuan</label>
                            <input
                                id="addItemUnit"
                                type="text"
                                name="unit"
                                class="ps-input"
                                placeholder="Galon / Pcs"
                                value="{{ old('_editing_item_id') === '__add__' ? old('unit', 'Galon') : 'Galon' }}"
                                required
                            >
                        </div>
                    </div>

                    <div class="ps-field" style="margin-bottom:12px;">
                        <label class="ps-label" for="addItemName">Nama Barang</label>
                        <input
                            id="addItemName"
                            type="text"
                            name="name"
                            class="ps-input"
                            placeholder="Galon Isi Ulang Toya+"
                            value="{{ old('_editing_item_id') === '__add__' ? old('name') : '' }}"
                            required
                        >
                    </div>

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px;">
                        <div class="ps-field">
                            <label class="ps-label" for="addItemPurchase">Harga Beli (Rp)</label>
                            <input
                                id="addItemPurchase"
                                type="number"
                                name="purchase_price"
                                min="0"
                                step="1"
                                class="ps-input"
                                value="{{ old('_editing_item_id') === '__add__' ? old('purchase_price', 0) : 0 }}"
                                oninput="updateItemProfitPreview('addItemPurchase', 'addItemSelling', 'addItemProfitPreview')"
                                required
                            >
                        </div>
                        <div class="ps-field">
                            <label class="ps-label" for="addItemSelling">Harga Jual (Rp)</label>
                            <input
                                id="addItemSelling"
                                type="number"
                                name="selling_price"
                                min="0"
                                step="1"
                                class="ps-input"
                                value="{{ old('_editing_item_id') === '__add__' ? old('selling_price', 0) : 0 }}"
                                oninput="updateItemProfitPreview('addItemPurchase', 'addItemSelling', 'addItemProfitPreview')"
                                required
                            >
                        </div>
                    </div>

                    <div class="ps-field" style="margin-bottom:16px;">
                        <label class="ps-label">Keuntungan</label>
                        <div id="addItemProfitPreview" class="ps-profit-preview-box">Rp 0</div>
                    </div>

                    <div style="display:flex;justify-content:flex-end;gap:8px;">
                        <button type="button" class="ps-btn-secondary ps-btn-sm" onclick="toggleAddItemCard(false)">Batal</button>
                        <button type="submit" class="ps-btn-primary ps-btn-sm">Simpan barang</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <div class="ps-table-wrap">
        <table class="ps-table">
            <thead>
                <tr>
                    <th class="is-center" style="width: 56px;">No</th>
                    <th>Kode Barang</th>
                    <th>Nama Barang</th>
                    <th class="is-center">Satuan</th>
                    <th class="is-num">Harga Beli</th>
                    <th class="is-num">Harga Jual</th>
                    <th class="is-num">Keuntungan</th>
                    @if (! $isManagerReadOnly)
                        <th class="is-center" style="width: 150px;">Tindakan</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse ($inventoryItems as $index => $item)
                    @php
                        $profit = $item->profit();
                        $isEditingCurrent = (string) old('_editing_item_id') === (string) $item->id;
                    @endphp
                    <tr class="ps-item-row">
                        <td class="is-center">{{ $index + 1 }}</td>
                        <td><span class="ps-code-badge">{{ $item->code }}</span></td>
                        <td>{{ $item->name }}</td>
                        <td class="is-center">{{ $item->unit }}</td>
                        <td class="is-num">Rp {{ number_format($item->purchase_price, 0, ',', '.') }}</td>
                        <td class="is-num">Rp {{ number_format($item->selling_price, 0, ',', '.') }}</td>
                        <td class="is-num">
                            <span class="ps-profit-text {{ $profit < 0 ? 'is-negative' : '' }}">
                                Rp {{ number_format($profit, 0, ',', '.') }}
                            </span>
                        </td>
                        @if (! $isManagerReadOnly)
                            <td class="is-center">
                                <div class="ps-actions-cell">
                                    {{-- 1. Pensil (Ubah) --}}
                                    <button
                                        type="button"
                                        class="ps-btn-icon ps-btn-icon-edit"
                                        onclick="toggleEditInventoryItem({{ $item->id }})"
                                        title="Ubah Barang {{ $item->name }}"
                                        aria-label="Ubah"
                                    >
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="display:block;">
                                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                        </svg>
                                    </button>

                                    {{-- 2. Tong Sampah (Hapus) --}}
                                    <form
                                        id="deleteInventoryItemForm-{{ $item->id }}"
                                        action="{{ route('admin.products-stock.items.destroy', $item) }}"
                                        method="POST"
                                        style="display: inline; margin: 0;"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="button"
                                            class="ps-btn-icon ps-btn-icon-del"
                                            onclick="openConfirmModal(document.getElementById('deleteInventoryItemForm-{{ $item->id }}'), 'Hapus barang {{ addslashes($item->code . ' - ' . $item->name) }}?', 'Data barang ini akan dihapus dari daftar produk dan stok.')"
                                            title="Hapus Barang {{ $item->name }}"
                                            aria-label="Hapus"
                                        >
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="display:block;">
                                                <polyline points="3 6 5 6 21 6"></polyline>
                                                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                                <line x1="10" y1="11" x2="10" y2="17"></line>
                                                <line x1="14" y1="11" x2="14" y2="17"></line>
                                            </svg>
                                        </button>
                                    </form>
                                </div>

                                {{-- Tombol Panah Expand Detail (hanya tampil di Mobile ≤768px) --}}
                                <button type="button"
                                        class="ps-mob-toggle-btn"
                                        onclick="toggleMobileInventoryDetail({{ $item->id }}, this)"
                                        aria-expanded="false"
                                        aria-label="Lihat detail barang"
                                        title="Lihat detail">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <polyline points="6 9 12 15 18 9"></polyline>
                                    </svg>
                                </button>
                            </td>
                        @endif
                    </tr>

                    {{-- Baris Expand Detail Khusus Mobile (≤768px) --}}
                    @if (! $isManagerReadOnly)
                        <tr id="psMobDetail-{{ $item->id }}" class="ps-mobile-detail-row">
                            <td colspan="8" class="ps-mobile-detail-cell">
                                <div class="ps-mob-detail-grid">
                                    <div>
                                        <div class="ps-mob-detail-lbl">Kode Barang</div>
                                        <div class="ps-mob-detail-val">{{ $item->code }}</div>
                                    </div>
                                    <div>
                                        <div class="ps-mob-detail-lbl">Satuan</div>
                                        <div class="ps-mob-detail-val">{{ $item->unit }}</div>
                                    </div>
                                    <div>
                                        <div class="ps-mob-detail-lbl">Harga Beli</div>
                                        <div class="ps-mob-detail-val">Rp {{ number_format($item->purchase_price, 0, ',', '.') }}</div>
                                    </div>
                                </div>
                                <div class="ps-mob-detail-actions">
                                    <button type="button"
                                            class="ps-btn-edit"
                                            style="height:30px;padding:0 12px;font-size:12px;"
                                            onclick="toggleEditInventoryItem({{ $item->id }})">
                                        Ubah
                                    </button>
                                    <button type="button"
                                            class="ps-btn-danger-outline"
                                            style="height:30px;padding:0 12px;font-size:12px;"
                                            onclick="openConfirmModal(document.getElementById('deleteInventoryItemForm-{{ $item->id }}'), 'Hapus barang {{ addslashes($item->code . ' - ' . $item->name) }}?', 'Data barang ini akan dihapus dari daftar produk dan stok.')">
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endif

                    @if (! $isManagerReadOnly)
                        <tr id="editInventoryRow-{{ $item->id }}" class="ps-edit-row" @if (! $isEditingCurrent) hidden @endif>
                            <td colspan="8">
                                <form action="{{ route('admin.products-stock.items.update', $item) }}" method="POST">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="_editing_item_id" value="{{ $item->id }}">

                                    <div class="ps-item-form-grid">
                                        <div class="ps-field">
                                            <label class="ps-label" for="editCode-{{ $item->id }}">Kode Barang</label>
                                            <input
                                                id="editCode-{{ $item->id }}"
                                                type="text"
                                                name="code"
                                                class="ps-input"
                                                value="{{ $isEditingCurrent ? old('code', $item->code) : $item->code }}"
                                                required
                                            >
                                        </div>
                                        <div class="ps-field">
                                            <label class="ps-label" for="editName-{{ $item->id }}">Nama Barang</label>
                                            <input
                                                id="editName-{{ $item->id }}"
                                                type="text"
                                                name="name"
                                                class="ps-input"
                                                value="{{ $isEditingCurrent ? old('name', $item->name) : $item->name }}"
                                                required
                                            >
                                        </div>
                                        <div class="ps-field">
                                            <label class="ps-label" for="editUnit-{{ $item->id }}">Satuan</label>
                                            <input
                                                id="editUnit-{{ $item->id }}"
                                                type="text"
                                                name="unit"
                                                class="ps-input"
                                                value="{{ $isEditingCurrent ? old('unit', $item->unit) : $item->unit }}"
                                                required
                                            >
                                        </div>
                                        <div class="ps-field">
                                            <label class="ps-label" for="editPurchase-{{ $item->id }}">Harga Beli (Rp)</label>
                                            <input
                                                id="editPurchase-{{ $item->id }}"
                                                type="number"
                                                name="purchase_price"
                                                min="0"
                                                step="1"
                                                class="ps-input"
                                                value="{{ $isEditingCurrent ? old('purchase_price', $item->purchase_price) : $item->purchase_price }}"
                                                oninput="updateItemProfitPreview('editPurchase-{{ $item->id }}', 'editSelling-{{ $item->id }}', 'editProfitPreview-{{ $item->id }}')"
                                                required
                                            >
                                        </div>
                                        <div class="ps-field">
                                            <label class="ps-label" for="editSelling-{{ $item->id }}">Harga Jual (Rp)</label>
                                            <input
                                                id="editSelling-{{ $item->id }}"
                                                type="number"
                                                name="selling_price"
                                                min="0"
                                                step="1"
                                                class="ps-input"
                                                value="{{ $isEditingCurrent ? old('selling_price', $item->selling_price) : $item->selling_price }}"
                                                oninput="updateItemProfitPreview('editPurchase-{{ $item->id }}', 'editSelling-{{ $item->id }}', 'editProfitPreview-{{ $item->id }}')"
                                                required
                                            >
                                        </div>
                                        <div class="ps-field">
                                            <label class="ps-label">Keuntungan</label>
                                            <div id="editProfitPreview-{{ $item->id }}" class="ps-profit-preview-box {{ $profit < 0 ? 'is-negative' : '' }}">
                                                Rp {{ number_format($profit, 0, ',', '.') }}
                                            </div>
                                        </div>
                                    </div>

                                    <div class="ps-item-form-actions">
                                        <button type="submit" class="ps-btn-primary ps-btn-sm">Simpan</button>
                                        <button type="button" class="ps-btn-secondary ps-btn-sm" onclick="toggleEditInventoryItem({{ $item->id }}, false)">Batal</button>
                                    </div>
                                </form>
                            </td>
                        </tr>
                    @endif
                @empty
                    <tr>
                        <td colspan="{{ $isManagerReadOnly ? 7 : 8 }}" class="is-center" style="padding: 20px; color: #64748b;">
                            Belum ada data barang.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<script>
    function toggleAgentSelectVisibility() {
        const eventSelect = document.getElementById('psEventType');
        const agentField = document.getElementById('psAgentField');
        if (!eventSelect || !agentField) return;
        const val = eventSelect.value;
        if (['kirim_agen', 'titip_galon_agen', 'tarik_galon_agen', 'update_galon_agen'].includes(val)) {
            agentField.style.display = 'block';
        } else {
            agentField.style.display = 'none';
        }
    }

    function stepPsQty(delta) {
        const input = document.getElementById('psQtyInput');
        if (!input || input.disabled) return;
        const current = parseInt(input.value || '1', 10) || 1;
        input.value = Math.max(1, Math.min(10000, current + delta));
    }

    function toggleEditStockCard(forceState) {
        const displayView = document.getElementById('stockDisplayView');
        const editForm = document.getElementById('stockEditForm');
        const toggleBtn = document.getElementById('btnToggleEditStock');
        if (!displayView || !editForm) return;

        const isEditing = typeof forceState === 'boolean' ? forceState : editForm.style.display === 'none';
        if (isEditing) {
            displayView.style.display = 'none';
            editForm.style.display = 'block';
            if (toggleBtn) toggleBtn.style.display = 'none';
            const readyInput = document.getElementById('editReadyStock');
            if (readyInput) {
                readyInput.focus();
                readyInput.select();
            }
        } else {
            displayView.style.display = 'flex';
            editForm.style.display = 'none';
            if (toggleBtn) toggleBtn.style.display = 'inline-flex';
        }
    }

    function toggleAddItemCard(forceState) {
        const modal = document.getElementById('addInventoryItemCard');
        if (!modal) return;
        const show = typeof forceState === 'boolean' ? forceState : modal.style.display === 'none';
        modal.style.display = show ? 'flex' : 'none';
        document.body.style.overflow = show ? 'hidden' : '';
        if (show) {
            updateItemProfitPreview('addItemPurchase', 'addItemSelling', 'addItemProfitPreview');
            const codeInput = document.getElementById('addItemCode');
            if (codeInput) codeInput.focus();
        }
    }

    function toggleMutateGallonModal(forceState) {
        const modal = document.getElementById('mutateGallonModal');
        if (!modal) return;
        const show = typeof forceState === 'boolean' ? forceState : modal.style.display === 'none';
        modal.style.display = show ? 'flex' : 'none';
        document.body.style.overflow = show ? 'hidden' : '';
    }

    function toggleEditStockModal(forceState) {
        const modal = document.getElementById('editStockModal');
        if (!modal) return;
        const show = typeof forceState === 'boolean' ? forceState : modal.style.display === 'none';
        modal.style.display = show ? 'flex' : 'none';
        document.body.style.overflow = show ? 'hidden' : '';
    }

    function toggleResetStockModal(forceState) {
        const modal = document.getElementById('resetGallonStockModal');
        if (!modal) return;
        const show = typeof forceState === 'boolean' ? forceState : modal.style.display === 'none';
        modal.style.display = show ? 'flex' : 'none';
        document.body.style.overflow = show ? 'hidden' : '';
        if (show) {
            const inp = document.getElementById('resetStockConfirmInput');
            if (inp) {
                inp.value = '';
                inp.focus();
            }
        }
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            ['addInventoryItemCard', 'mutateGallonModal', 'editStockModal', 'resetGallonStockModal'].forEach(function(id) {
                const m = document.getElementById(id);
                if (m && m.style.display !== 'none') {
                    m.style.display = 'none';
                    document.body.style.overflow = '';
                }
            });
        }
    });

    function toggleEditInventoryItem(itemId, forceState) {
        const row = document.getElementById('editInventoryRow-' + itemId);
        if (!row) return;
        const show = typeof forceState === 'boolean' ? forceState : row.hasAttribute('hidden');
        if (show) {
            document.querySelectorAll('.ps-edit-row').forEach((other) => {
                if (other.id !== row.id) other.setAttribute('hidden', 'hidden');
            });
            row.removeAttribute('hidden');
            updateItemProfitPreview('editPurchase-' + itemId, 'editSelling-' + itemId, 'editProfitPreview-' + itemId);
        } else {
            row.setAttribute('hidden', 'hidden');
        }
    }

    function toggleMobileInventoryDetail(itemId, btn) {
        const detailRow = document.getElementById('psMobDetail-' + itemId);
        if (!detailRow) return;
        const willOpen = !detailRow.classList.contains('is-open');
        detailRow.classList.toggle('is-open', willOpen);
        if (btn) {
            btn.classList.toggle('is-open', willOpen);
            btn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        }
    }

    function updateItemProfitPreview(purchaseId, sellingId, previewId) {
        const purchaseEl = document.getElementById(purchaseId);
        const sellingEl = document.getElementById(sellingId);
        const previewEl = document.getElementById(previewId);
        if (!purchaseEl || !sellingEl || !previewEl) return;

        const purchase = parseInt(purchaseEl.value || '0', 10) || 0;
        const selling = parseInt(sellingEl.value || '0', 10) || 0;
        const profit = selling - purchase;
        const prefix = profit < 0 ? '-Rp ' : 'Rp ';
        previewEl.textContent = prefix + Math.abs(profit).toLocaleString('id-ID');
        previewEl.classList.toggle('is-negative', profit < 0);
    }
</script>
@endsection

