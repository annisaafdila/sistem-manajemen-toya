@extends('admin.layout')

@section('title', 'Kasir Depot TOYA+')

@section('content')
<style>
    /* Styling Modern POS Kasir TOYA+ */
    .kasir-container {
        display: grid;
        grid-template-columns: minmax(0, 1.25fr) minmax(360px, 0.95fr);
        gap: 18px;
        align-items: start;
        margin-top: 4px;
    }

    @media (max-width: 980px) {
        .kasir-container {
            grid-template-columns: 1fr;
        }
    }

    .kasir-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 16px 18px;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03);
        margin-bottom: 16px;
    }

    .kasir-card-title {
        font-size: 13.5px;
        font-weight: 700;
        color: #0f172a;
        margin-bottom: 12px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        letter-spacing: -0.1px;
    }
    .kasir-step-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 21px;
        height: 21px;
        border-radius: 6px;
        background: #eff6ff;
        color: #1d6fe8;
        font-size: 11.5px;
        font-weight: 800;
        margin-right: 7px;
    }
    .kasir-pos-lcd {
        background: #f8fafc;
        border-top: 1.5px dashed #cbd5e1;
        border-bottom: 1.5px dashed #cbd5e1;
        padding: 12px 4px;
        margin: 12px 0 14px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }
    .kasir-pos-lcd-label {
        font-size: 12.5px;
        font-weight: 700;
        color: #334155;
    }
    .kasir-pos-lcd-sub {
        font-size: 11.5px;
        color: #64748b;
        margin-top: 1px;
    }
    .kasir-pos-lcd-total {
        font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
        font-size: 24px;
        font-weight: 800;
        color: #0f172a;
        letter-spacing: -0.5px;
        line-height: 1.1;
        text-align: right;
        font-variant-numeric: tabular-nums;
    }
    .kasir-pay-grid-4 {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 6px;
        margin-bottom: 14px;
    }
    .kasir-pay-grid-4 .kasir-pay-btn {
        padding: 8px 6px;
        font-size: 12px;
        border-radius: 8px;
        margin: 0;
        width: 100%;
    }

    /* 1. Toggle Pilihan Pelanggan (3 Tabs) */
    .kasir-tab-group {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 8px;
        margin-bottom: 14px;
    }

    .kasir-tab-btn {
        padding: 9px 12px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #475569;
        border-radius: 8px;
        font-family: inherit;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.15s ease;
        text-align: center;
        white-space: nowrap;
    }

    .kasir-tab-btn:hover {
        background: #f8fafc;
        border-color: #94a3b8;
    }

    .kasir-tab-btn.active {
        border-color: #2563eb;
        background: #eff6ff;
        color: #1d4ed8;
        font-weight: 700;
    }

    /* Card Pelanggan Terpilih (Hijau Lembut) */
    .kasir-cust-selected-card {
        border: 1.5px solid #22c55e;
        background: #f0fdf4;
        border-radius: 10px;
        padding: 13px 15px;
        margin-bottom: 10px;
    }

    .kasir-cust-name-row {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .kasir-cust-name {
        font-size: 15px;
        font-weight: 700;
        color: #0f172a;
    }

    .kasir-badge-code {
        background: #e2e8f0;
        color: #475569;
        font-size: 11px;
        font-weight: 700;
        padding: 2px 7px;
        border-radius: 999px;
        letter-spacing: 0.3px;
    }

    .kasir-cust-phone {
        font-size: 13px;
        color: #334155;
        margin-top: 3px;
    }

    .kasir-cust-meta {
        font-size: 12px;
        color: #16a34a;
        margin-top: 4px;
        font-weight: 500;
    }

    .kasir-btn-change-cust {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 6px 14px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #334155;
        border-radius: 7px;
        font-size: 12.5px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .kasir-btn-change-cust:hover {
        background: #f8fafc;
        border-color: #94a3b8;
    }

    /* Modal / Drawer Pencarian Pelanggan Lama */
    .kasir-search-box {
        position: relative;
        margin-top: 10px;
    }

    .kasir-search-input {
        width: 100%;
        padding: 9px 12px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 13px;
        font-family: inherit;
        outline: none;
        box-sizing: border-box;
    }

    .kasir-search-input:focus {
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }

    .kasir-cust-dropdown {
        max-height: 220px;
        overflow-y: auto;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        background: #ffffff;
        margin-top: 6px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
    }

    .kasir-cust-item {
        padding: 10px 14px;
        border-bottom: 1px solid #f1f5f9;
        cursor: pointer;
        transition: background 0.15s ease;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .kasir-cust-item:last-child {
        border-bottom: none;
    }

    .kasir-cust-item:hover {
        background: #eff6ff;
    }

    /* 2. Grid Produk */
    .kasir-prod-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 12px;
    }

    @media (max-width: 640px) {
        .kasir-prod-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    .kasir-prod-btn {
        background: #ffffff;
        border: 1.5px solid #e2e8f0;
        border-radius: 10px;
        padding: 16px 10px;
        text-align: center;
        cursor: pointer;
        transition: all 0.15s ease;
        user-select: none;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        min-height: 92px;
    }

    .kasir-prod-btn:hover {
        border-color: #2563eb;
        background: #f8fafc;
        transform: translateY(-1px);
        box-shadow: 0 4px 10px rgba(37, 99, 235, 0.08);
    }

    .kasir-prod-btn:active {
        transform: translateY(1px);
    }

    .kasir-prod-title {
        font-size: 14px;
        font-weight: 700;
        color: #0f172a;
    }

    .kasir-prod-price {
        font-size: 14px;
        font-weight: 600;
        color: #0f172a;
        margin-top: 4px;
    }

    .kasir-prod-badge-usual {
        font-size: 11px;
        color: #16a34a;
        font-weight: 600;
        margin-top: 4px;
    }

    .kasir-more-toggle-btn {
        width: 100%;
        margin-top: 10px;
        padding: 7px 12px;
        background: #f8fafc;
        border: 1px dashed #cbd5e1;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 600;
        color: #475569;
        cursor: pointer;
        transition: all 0.15s ease;
        text-align: center;
    }

    .kasir-more-toggle-btn:hover {
        background: #eff6ff;
        color: #1d4ed8;
        border-color: #93c5fd;
    }

    /* 3. Keranjang */
    .kasir-cart-empty {
        font-size: 13px;
        color: #64748b;
        padding: 12px 0 6px 0;
    }

    .kasir-cart-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
    }

    .kasir-cart-table th {
        text-align: left;
        padding: 8px 10px;
        border-bottom: 1px solid #e2e8f0;
        color: #64748b;
        font-size: 12px;
        font-weight: 600;
    }

    .kasir-cart-table td {
        padding: 10px 10px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
    }

    .kasir-qty-box {
        display: inline-flex;
        align-items: center;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        overflow: hidden;
        background: #ffffff;
    }

    .kasir-qty-btn {
        background: #f8fafc;
        border: none;
        padding: 4px 9px;
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
        color: #334155;
        transition: background 0.15s ease;
    }

    .kasir-qty-btn:hover {
        background: #e2e8f0;
    }

    .kasir-qty-val {
        padding: 4px 10px;
        font-weight: 700;
        color: #0f172a;
        min-width: 24px;
        text-align: center;
    }

    .kasir-btn-remove {
        background: none;
        border: none;
        color: #94a3b8;
        font-size: 16px;
        cursor: pointer;
        padding: 4px 6px;
        border-radius: 4px;
        line-height: 1;
        transition: all 0.15s ease;
    }

    .kasir-btn-remove:hover {
        color: #ef4444;
        background: #fee2e2;
    }

    /* 4. Pembayaran (Kolom Kanan) */
    .kasir-total-display {
        font-size: 38px;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.1;
        margin-top: 4px;
        margin-bottom: 4px;
        letter-spacing: -0.5px;
    }

    .kasir-total-sub {
        font-size: 13px;
        color: #64748b;
        margin-bottom: 18px;
    }

    .kasir-pay-methods-1 {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 8px;
        margin-bottom: 8px;
    }

    .kasir-pay-btn {
        padding: 10px 8px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #334155;
        border-radius: 8px;
        font-family: inherit;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        text-align: center;
        transition: all 0.15s ease;
    }

    .kasir-pay-btn:hover {
        background: #f8fafc;
        border-color: #94a3b8;
    }

    .kasir-pay-btn.active {
        border-color: #2563eb;
        background: #eff6ff;
        color: #1d4ed8;
        font-weight: 700;
    }

    .kasir-pay-btn-piutang {
        width: 100%;
        margin-bottom: 18px;
    }

    .kasir-cash-input-wrap {
        margin-bottom: 10px;
    }

    .kasir-cash-input {
        width: 100%;
        padding: 10px 14px;
        font-size: 15px;
        font-weight: 600;
        color: #0f172a;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        outline: none;
        box-sizing: border-box;
        font-family: inherit;
    }

    .kasir-cash-input:focus {
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    }

    .kasir-quick-cash-row {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 6px;
        margin-bottom: 16px;
    }

    .kasir-quick-cash-btn {
        padding: 7px 4px;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 7px;
        font-size: 12px;
        font-weight: 600;
        color: #334155;
        cursor: pointer;
        text-align: center;
        transition: all 0.15s ease;
    }

    .kasir-quick-cash-btn:hover {
        background: #f8fafc;
        border-color: #94a3b8;
    }

    .kasir-change-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 10px 14px;
        margin-bottom: 18px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .kasir-btn-submit {
        width: 100%;
        height: 48px;
        background: #1d6fe8;
        color: #ffffff;
        border: none;
        border-radius: 10px;
        font-family: inherit;
        font-size: 15px;
        font-weight: 700;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        transition: all 0.15s ease;
        box-shadow: 0 2px 6px rgba(29, 111, 232, 0.25);
    }

    .kasir-btn-submit:hover:not(:disabled) {
        background: #185ec4;
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(29, 111, 232, 0.35);
    }

    .kasir-btn-submit:disabled {
        background: #cbd5e1;
        color: #94a3b8;
        cursor: not-allowed;
        box-shadow: none;
        transform: none;
    }

    /* Modal Nota Thermal (Struk Kasir) */
    .kasir-modal-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.6);
        backdrop-filter: blur(2px);
        z-index: 999;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 16px;
    }

    .kasir-thermal-paper {
        background: #ffffff;
        font-family: 'Courier Prime', Courier, monospace;
        font-size: 13px;
        color: #000000;
        line-height: 1.4;
        padding: 20px 24px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 4px 16px rgba(0,0,0,0.08);
        border-radius: 4px;
        width: 100%;
        max-width: 330px;
        margin: 0 auto;
    }

    .kasir-thermal-center {
        text-align: center;
    }

    .kasir-thermal-brand {
        font-size: 18px;
        font-weight: 800;
        letter-spacing: 1px;
    }

    .kasir-thermal-subbrand {
        font-size: 11.5px;
        margin-top: 2px;
    }

    .kasir-thermal-divider {
        border-top: 1px dashed #000000;
        margin: 10px 0;
    }

    .kasir-thermal-row {
        display: flex;
        justify-content: space-between;
        font-size: 12px;
        margin-bottom: 2px;
    }
</style>

{{-- Bar Atas Ringkas: Judul + Tab Kasir & Tutup Kas --}}
<div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:14px;">
    <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
        <h2 class="page-title" style="margin:0;font-size:20px;">Kasir</h2>
        <div style="display:inline-flex;align-items:center;gap:4px;padding:3px;background:#f1f5f9;border-radius:9px;">
            <a href="{{ route('admin.kasir.index') }}"
               style="padding:6px 13px;border-radius:7px;font-size:12.5px;font-weight:700;text-decoration:none;background:#ffffff;color:#0f172a;box-shadow:0 1px 2px rgba(15,23,42,0.08);">
                Kasir Penjualan
            </a>
            <a href="{{ route('admin.daily-cash.index') }}"
               style="padding:6px 13px;border-radius:7px;font-size:12.5px;font-weight:600;text-decoration:none;color:#475569;">
                Kas Harian &amp; Tutup Kas
            </a>
        </div>
    </div>
    <a href="{{ route('admin.orders.index') }}" class="btn btn-outline" style="font-size:12px;height:34px;display:inline-flex;align-items:center;">
        Daftar Pesanan
    </a>
</div>

<div class="kasir-container">
    {{-- KOLOM KIRI: Pelanggan, Pilih Barang, & Keranjang --}}
    <div>
        {{-- BLOK 1: Pelanggan --}}
        <div class="kasir-card">
            <h3 class="kasir-card-title" style="margin-bottom:10px;">Pelanggan</h3>

            {{-- 2 Tab Mode Pelanggan --}}
            <div class="kasir-tab-group">
                <button type="button"
                        id="tabCustExisting"
                        class="kasir-tab-btn active"
                        onclick="setCustomerMode('existing')">
                    &check; Pelanggan lama
                </button>
                <button type="button"
                        id="tabCustNew"
                        class="kasir-tab-btn"
                        onclick="setCustomerMode('new')">
                    Pelanggan baru
                </button>
            </div>

            {{-- PANE PELANGGAN LAMA --}}
            <div id="paneCustExisting">
                @php
                    $initCust = $preselectedCustomer;
                @endphp

                {{-- Kolom Pencarian Pelanggan Lama (Langsung Tampil di Atas) --}}
                <div class="kasir-search-box" style="margin-top:0;margin-bottom:10px;">
                    <div style="position:relative;">
                        <input type="text"
                               id="inputCustSearch"
                               class="kasir-search-input"
                               placeholder="Cari pelanggan (ketik nama, no HP, atau CU-...)"
                               value="{{ $initCust ? ($initCust['name'] . ' (' . $initCust['customer_code'] . ')') : '' }}"
                               oninput="handleCustomerSearchInput(this.value)"
                               onfocus="handleSearchFocus()"
                               autocomplete="off">
                        <button type="button"
                                id="btnClearCustSearch"
                                onclick="clearCustomerSearch()"
                                style="display:{{ $initCust ? 'block' : 'none' }};position:absolute;right:10px;top:50%;transform:translateY(-50%);border:none;background:none;color:#94a3b8;font-size:16px;cursor:pointer;line-height:1;"
                                title="Hapus pencarian">
                            &times;
                        </button>
                    </div>
                </div>

                {{-- Card Pelanggan Terpilih --}}
                <div id="selectedCustBox" class="kasir-cust-selected-card" style="display: {{ $initCust ? 'block' : 'none' }};margin-bottom:10px;">
                    <div class="kasir-cust-name-row">
                        <div style="display:flex;align-items:center;gap:6px;">
                            <span id="txtCustName" class="kasir-cust-name">{{ $initCust['name'] ?? '' }}</span>
                            <span id="txtCustCode" class="kasir-badge-code">{{ $initCust['customer_code'] ?? '' }}</span>
                        </div>
                        <button type="button"
                                onclick="clearSelectedCustomer()"
                                style="border:none;background:none;color:#dc2626;font-size:12px;font-weight:600;cursor:pointer;padding:2px 4px;"
                                title="Batal pilih pelanggan ini">
                            &times; Batal pilih
                        </button>
                    </div>
                    <div id="txtCustPhone" class="kasir-cust-phone">{{ $initCust['display_phone'] ?? '-' }}</div>
                    <div id="txtCustMeta" class="kasir-cust-meta">
                        Terakhir order: <span id="txtCustLastDiff">{{ $initCust['last_order_diff'] ?? 'Baru-baru ini' }}</span> &middot; harga biasa <span id="txtCustUsualPrice">Rp {{ $initCust['usual_price_formatted'] ?? '7.000' }}</span>
                    </div>

                    {{-- Warning Pinjam Galon Aktif --}}
                    <div id="boxLoanWarning" style="display: {{ (!empty($initCust['active_loan_gallons']) && $initCust['active_loan_gallons'] > 0) ? 'block' : 'none' }};background:#fffbeb;border:1.5px solid #f59e0b;color:#92400e;border-radius:8px;padding:8px 12px;margin-top:8px;font-size:12px;font-weight:600;">
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;">
                            <div>
                                ⚠️ <span id="txtLoanWarningText">Pelanggan ini masih meminjam {{ $initCust['active_loan_gallons'] ?? 1 }} galon kosong!</span>
                            </div>
                            <button type="button" onclick="openKasirReturnModal()" style="background:#d97706;color:#ffffff;border:none;padding:4px 8px;border-radius:6px;font-size:11px;font-weight:700;cursor:pointer;white-space:nowrap;">
                                ✓ Kembalikan Galon
                            </button>
                        </div>
                    </div>

                    {{-- Warning Piutang / Tunggakan Aktif (Fitur Peringatan Kasir) --}}
                    <div id="boxReceivableWarning" style="display: {{ (!empty($initCust['unpaid_receivable']) && $initCust['unpaid_receivable'] > 0) ? 'block' : 'none' }};background:#fef2f2;border:1.5px solid #ef4444;color:#991b1b;border-radius:8px;padding:8px 12px;margin-top:8px;font-size:12px;font-weight:600;">
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;">
                            <div>
                                ⚠️ <span id="txtReceivableWarningText">Pelanggan ini memiliki piutang berjalan sebesar Rp {{ number_format($initCust['unpaid_receivable'] ?? 0, 0, ',', '.') }} ({{ $initCust['unpaid_orders_count'] ?? 1 }} pesanan belum lunas)!</span>
                            </div>
                            <a id="btnReceivableWarningLink" href="{{ route('admin.orders.index', ['status' => 'belum_lunas', 'q' => $initCust['name'] ?? '']) }}" target="_blank"
                               style="background:#dc2626;color:#ffffff;text-decoration:none;padding:4px 8px;border-radius:6px;font-size:11px;font-weight:700;white-space:nowrap;">
                                Tagih / Lunasi &rarr;
                            </a>
                        </div>
                    </div>
                </div>

                {{-- List Hasil Pencarian Pelanggan --}}
                <div id="custSearchResults" class="kasir-cust-dropdown" style="display: {{ $initCust ? 'none' : 'block' }};max-height:220px;overflow-y:auto;border:1px solid #e2e8f0;border-radius:9px;background:#ffffff;box-shadow:0 4px 12px rgba(0,0,0,0.05);margin-bottom:10px;">
                    @foreach($quickCustomers as $qc)
                        <div class="kasir-cust-item"
                             onclick="selectCustomerItem({{ json_encode($qc) }})">
                            <div>
                                <div style="font-weight:700;color:#0f172a;font-size:13px;">
                                    {{ $qc['name'] }}
                                    <span class="kasir-badge-code" style="margin-left:4px;">{{ $qc['customer_code'] }}</span>
                                    @if(!empty($qc['active_loan_gallons']) && $qc['active_loan_gallons'] > 0)
                                        <span style="background:#fef3c7;color:#b45309;padding:1px 6px;border-radius:4px;font-size:10.5px;font-weight:700;margin-left:4px;">
                                            ⚠️ Pinjam {{ $qc['active_loan_gallons'] }} Galon
                                        </span>
                                    @endif
                                    @if(!empty($qc['unpaid_receivable']) && $qc['unpaid_receivable'] > 0)
                                        <span style="background:#fee2e2;color:#b91c1c;padding:1px 6px;border-radius:4px;font-size:10.5px;font-weight:700;margin-left:4px;">
                                            ⚠️ Piutang Rp {{ $qc['unpaid_receivable_formatted'] }}
                                        </span>
                                    @endif
                                </div>
                                <div style="font-size:12px;color:#64748b;margin-top:2px;">
                                    {{ $qc['display_phone'] }}
                                </div>
                            </div>
                            <div style="text-align:right;font-size:11.5px;color:#16a34a;">
                                <div>Rp {{ $qc['usual_price_formatted'] }}</div>
                                <div style="color:#64748b;font-size:11px;">{{ $qc['last_order_diff'] }}</div>
                            </div>
                        </div>
                    @endforeach
                    <div id="custSearchNoResult" style="display:none;padding:14px;text-align:center;font-size:12.5px;color:#94a3b8;">
                        Pelanggan tidak ditemukan. Coba ketik nama atau nomor lain.
                    </div>
                </div>
            </div>

            {{-- PANE PELANGGAN BARU --}}
            <div id="paneCustNew" style="display:none;">
                <div class="grid-2" style="gap:10px;margin-bottom:10px;">
                    <div>
                        <label class="form-label" style="font-size:12px;">ID Pelanggan (Otomatis)</label>
                        <input type="text" id="newCustCode" class="form-control" style="font-size:12.5px;" value="{{ $nextCustomerCode }}" placeholder="CU-XXXXX">
                    </div>
                    <div>
                        <label class="form-label" style="font-size:12px;">Jenis Kelamin</label>
                        <select id="newCustGender" class="form-control" style="font-size:12.5px;">
                            <option value="">-- Pilih --</option>
                            <option value="laki_laki">Laki-laki</option>
                            <option value="perempuan">Perempuan</option>
                        </select>
                    </div>
                </div>
                <div class="form-group" style="margin-bottom:10px;">
                    <label class="form-label" style="font-size:12px;">Nama Pelanggan *</label>
                    <input type="text" id="newCustName" class="form-control" style="font-size:13px;" placeholder="Contoh: Pak Herman / Ibu Ani" onblur="checkKasirDuplicateCustomer()">
                </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label class="form-label" style="font-size:12px;">Nomor HP / WhatsApp (Opsional)</label>
                    <input type="text" id="newCustPhone" class="form-control" style="font-size:13px;" placeholder="081234567890" onblur="checkKasirDuplicateCustomer()">
                </div>
            </div>
        </div>

        {{-- BLOK 2: Pilih Produk (Katalog POS) --}}
        <div class="kasir-card" style="margin-bottom:0;">
            <h3 class="kasir-card-title" style="margin-bottom:10px;">Produk</h3>

            <div class="kasir-prod-grid">
                @foreach($quickProducts as $qp)
                    <button type="button"
                            class="kasir-prod-btn"
                            id="prodBtn-{{ $qp['code'] }}"
                            onclick="addItemToCart({{ json_encode($qp) }})">
                        <span class="kasir-prod-title">{{ $qp['name'] }}</span>
                        <span class="kasir-prod-price">Rp {{ $qp['price_formatted'] }}</span>
                        <span class="kasir-prod-badge-usual" id="usualBadge-{{ $qp['code'] }}" style="display: {{ ($initCust['usual_price'] ?? 7000) === $qp['price'] ? 'block' : 'none' }};">
                            harga biasa
                        </span>
                    </button>
                @endforeach
            </div>

            {{-- Tombol Buka Produk Lainnya --}}
            <button type="button"
                    class="kasir-more-toggle-btn"
                    onclick="toggleMoreProducts()">
                <span id="moreProductsToggleText">+ Produk Lainnya (Galon Kran, Galon Baru, dll) &dtrif;</span>
            </button>

            <div id="moreProductsContainer" style="display:none;margin-top:10px;">
                <div class="kasir-prod-grid">
                    @foreach($otherProducts as $op)
                        <button type="button"
                                class="kasir-prod-btn"
                                onclick="addItemToCart({{ json_encode($op) }})">
                            <span class="kasir-prod-title" style="font-size:12.5px;">{{ $op['name'] }}</span>
                            <span class="kasir-prod-price">Rp {{ $op['price_formatted'] }}</span>
                        </button>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- KOLOM KANAN: Panel Mesin Kasir (Keranjang + Total + Pembayaran) --}}
    <div>
        <div class="kasir-card" style="position:sticky;top:16px;padding:16px 18px;border-color:#cbd5e1;">
            {{-- Header Struk --}}
            <div class="kasir-card-title" style="margin-bottom:8px;">
                <span>Struk Pesanan</span>
                <button type="button"
                        id="btnClearCart"
                        onclick="clearCart()"
                        style="display:none;border:none;background:none;color:#dc2626;font-size:12px;font-weight:600;cursor:pointer;">
                    Kosongkan
                </button>
            </div>

            {{-- Daftar Item Keranjang (Bersih tanpa kotak ganda) --}}
            <div style="margin-bottom:6px;max-height:220px;overflow-y:auto;">
                <div id="cartEmptyState" class="kasir-cart-empty" style="padding:16px 8px;border:1px dashed #e2e8f0;border-radius:8px;background:#fafbfc;font-size:12px;color:#94a3b8;">
                    Belum ada produk dipilih
                </div>

                <div id="cartTableWrap" style="display:none;overflow-x:auto;">
                    <table class="kasir-cart-table" style="font-size:12px;">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th style="width:74px;">Harga</th>
                                <th style="width:92px;text-align:center;">Qty</th>
                                <th style="width:82px;text-align:right;">Subtotal</th>
                                <th style="width:26px;"></th>
                            </tr>
                        </thead>
                        <tbody id="cartTableBody">
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Display Total POS (Layar Gelap Modern) --}}
            <div class="kasir-pos-lcd">
                <div>
                    <div class="kasir-pos-lcd-label">Total Bayar</div>
                    <div id="payTotalSub" class="kasir-pos-lcd-sub">Keranjang masih kosong</div>
                </div>
                <div id="payTotalDisplay" class="kasir-pos-lcd-total">Rp 0</div>
            </div>

            {{-- Pilihan Cara Bayar (4 Kolom Sejajar) --}}
            <label style="display:block;font-size:12px;font-weight:700;color:#475569;margin-bottom:6px;">
                Metode Pembayaran
            </label>
            <div class="kasir-pay-grid-4">
                <button type="button"
                        id="payBtnTunai"
                        class="kasir-pay-btn active"
                        onclick="setPaymentMethod('tunai')">
                    &check; Cash
                </button>
                <button type="button"
                        id="payBtnQris"
                        class="kasir-pay-btn"
                        onclick="setPaymentMethod('qris')">
                    QRIS
                </button>
                <button type="button"
                        id="payBtnTransfer"
                        class="kasir-pay-btn"
                        onclick="setPaymentMethod('transfer')">
                    Transfer
                </button>
                <button type="button"
                        id="payBtnPiutang"
                        class="kasir-pay-btn"
                        onclick="setPaymentMethod('piutang')">
                    Piutang
                </button>
            </div>

            {{-- Section Uang Diterima & Kembalian (Hanya jika Tunai) --}}
            <div id="cashInputSection">
                <label for="cashReceivedInput" style="display:block;font-size:12px;font-weight:600;color:#475569;margin-bottom:6px;">
                    Uang Diterima (Rp) <span style="font-weight:400;color:#94a3b8;">&middot; kosongkan jika pas</span>
                </label>
                <div class="kasir-cash-input-wrap">
                    <input type="text"
                           id="cashReceivedInput"
                           class="kasir-cash-input"
                           placeholder="0"
                           oninput="handleCashInput(this.value)"
                           autocomplete="off">
                </div>

                {{-- Shortcut Uang Pas & Nominal Pecahan --}}
                <div class="kasir-quick-cash-row" style="grid-template-columns:repeat(5,1fr);">
                    <button type="button" class="kasir-quick-cash-btn" onclick="applyQuickCash('pas')">Pas</button>
                    <button type="button" class="kasir-quick-cash-btn" onclick="applyQuickCash(10000)">10rb</button>
                    <button type="button" class="kasir-quick-cash-btn" onclick="applyQuickCash(20000)">20rb</button>
                    <button type="button" class="kasir-quick-cash-btn" onclick="applyQuickCash(50000)">50rb</button>
                    <button type="button" class="kasir-quick-cash-btn" onclick="applyQuickCash(100000)">100rb</button>
                </div>

                {{-- Bar Kembalian / Kekurangan --}}
                <div id="changeNoticeBox" class="kasir-change-box" style="display:none;">
                    <span id="changeNoticeLabel" style="font-size:13px;font-weight:600;color:#334155;">Kembalian</span>
                    <span id="changeNoticeAmount" style="font-size:16px;font-weight:800;color:#16a34a;">Rp 0</span>
                </div>
            </div>

            {{-- Opsi Pinjam Galon Kosong (Hidden) --}}
            <div id="boxLoanGallon" style="display:none; margin: 12px 0; padding: 10px 12px; background: #fffbeb; border: 1.5px solid #fde68a; border-radius: 8px;">
                <label style="display:flex; align-items:center; gap:8px; font-size:12px; font-weight:700; color:#92400e; cursor:pointer;">
                    <input type="checkbox" id="chkLoanGallon" onchange="toggleLoanGallonInput(this.checked)" style="width:16px; height:16px; accent-color:#d97706;">
                    <span>Pelanggan Pinjam Galon (Belum Tukar)</span>
                </label>
                <div id="secLoanGallonDetail" style="display:none; margin-top:8px; padding-top:8px; border-top:1px dashed #fcd34d;">
                    <div style="display:flex; align-items:center; justify-content:space-between; gap:10px;">
                        <span style="font-size:11.5px; color:#78350f;">Jumlah Galon Dipinjam:</span>
                        <input type="number" id="inpLoanQty" min="1" max="50" value="1" class="form-control" style="width:70px; height:28px; text-align:center; font-weight:700; font-size:12px;">
                    </div>
                    <div style="font-size:10.5px; color:#b45309; margin-top:4px;">
                        *Otomatis dicatat sebagai piutang galon pelanggan.
                    </div>
                </div>
            </div>

            {{-- Tombol Utama Bayar dan Cetak Nota --}}
            <button type="button"
                    id="btnSubmitKasir"
                    class="kasir-btn-submit"
                    onclick="submitKasirTransaction()">
                <span>Bayar &amp; Cetak Nota</span>
            </button>
        </div>
    </div>
</div>

{{-- MODAL NOTA THERMAL KASIR (STRUK RESMI TOYA+) --}}
<div id="kasirNotaModal" class="kasir-modal-backdrop" style="display:none;" onclick="if(event.target === this) closeKasirNotaModal()">
    <div style="background:#ffffff;border-radius:14px;max-width:440px;width:100%;padding:22px;box-shadow:0 10px 30px rgba(0,0,0,0.2);position:relative;max-height:92vh;overflow-y:auto;">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;">
            <h3 id="notaModalHeading" style="font-size:16px;font-weight:700;color:#0f172a;margin:0;">Nota Penjualan</h3>
            <button type="button" onclick="closeKasirNotaModal()" style="border:none;background:none;font-size:22px;color:#94a3b8;cursor:pointer;line-height:1;">&times;</button>
        </div>

        {{-- Kertas Struk Thermal Sesuai Mockup Referensi Pengguna --}}
        <div class="kasir-thermal-paper" id="kasirThermalPaper" style="font-family:'Inter',-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:12.5px;color:#1e293b;letter-spacing:-0.01em;line-height:1.45;background:#ffffff;padding:20px 18px;border-radius:10px;border:1px solid #e2e8f0;box-shadow:0 4px 14px rgba(0,0,0,0.05);">
            {{-- Header Struk --}}
            @php
                $kasirSettings = \App\Models\Setting::getAllMerged();
                $kasirReceiptAddress = trim((string) ($kasirSettings['receipt_address'] ?? ''))
                    ?: (trim((string) ($kasirSettings['depot_address'] ?? '')) ?: 'Jl. Wayu, Tritih, Cilacap');
                $kasirReceiptPhone = trim((string) ($kasirSettings['receipt_phone'] ?? ''))
                    ?: (trim((string) ($kasirSettings['admin_wa'] ?? '')) ?: '0812-0000-0000');
                $kasirReceiptFooter = trim((string) ($kasirSettings['receipt_footer_note'] ?? ''))
                    ?: 'Terimakasih telah memilih toya';
            @endphp
            <div style="text-align:center;margin-bottom:6px;">
                <img src="{{ asset($kasirSettings['app_logo'] ?? 'images/logo-toya-transparan.png') }}" alt="TOYA+ Mata Air Pegunungan" style="max-height:46px;width:auto;margin:0 auto 10px;display:block;">
                <div style="font-size:11.5px;color:#475569;margin-top:2px;" id="stkReceiptAddress">{{ $kasirReceiptAddress }}</div>
                <div style="font-size:11.5px;color:#64748b;" id="stkReceiptPhone">{{ $kasirReceiptPhone }}</div>
            </div>

            <div class="kasir-thermal-divider" style="border-top:1px dashed #cbd5e1;margin:10px 0;"></div>

            {{-- Metadata Baris-baris Sesuai Mockup --}}
            <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:3px;">
                <span id="stkReceiptDate">-</span>
                <span id="stkReceiptTime">-</span>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:3px;">
                <span>Nomor Nota</span>
                <span id="stkReceiptNo">-</span>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:3px;">
                <span>ID Pesanan</span>
                <span id="stkReceiptOrderId">-</span>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:3px;">
                <span>Nama Pelanggan</span>
                <span id="stkReceiptCustomer">-</span>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:3px;">
                <span>Kasir</span>
                <span id="stkReceiptCashier">Admin TOYA</span>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:3px;">
                <span id="stkReceiptCourierLabel"></span>
                <span id="stkReceiptCourier">Ambil Sendiri</span>
            </div>

            <div class="kasir-thermal-divider" style="border-top:1px dashed #cbd5e1;margin:10px 0;"></div>

            {{-- Pengantaran & Alamat --}}
            <div style="text-align:center;margin:4px 0 6px;">
                <div style="font-weight:600;font-size:12.5px;color:#0f172a;"><span id="stkReceiptDeliveryMode">Ambil Sendiri</span></div>
                <div id="stkReceiptDestinationWrap" style="font-size:11.5px;color:#475569;margin-top:2px;display:none;">
                    Antar ke: <span id="stkReceiptDestination">-</span>
                </div>
            </div>

            {{-- Daftar Barang --}}
            <div id="stkReceiptItems">
            </div>

            <div class="kasir-thermal-divider" style="border-top:1px dashed #cbd5e1;margin:10px 0;"></div>

            {{-- Subtotal & Ongkir --}}
            <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:3px;">
                <span>Subtotal</span>
                <span>Rp <span id="stkReceiptSubtotal">0</span></span>
            </div>
            <div id="stkReceiptShippingRow" style="display:none;justify-content:space-between;align-items:baseline;margin-bottom:3px;">
                <span>Ongkir antar</span>
                <span>Rp <span id="stkReceiptShippingVal">0</span></span>
            </div>

            <div class="kasir-thermal-divider" style="border-top:1px dashed #cbd5e1;margin:10px 0;"></div>

            {{-- Total Besar --}}
            <div style="display:flex;justify-content:space-between;align-items:baseline;font-size:14px;font-weight:600;color:#0f172a;padding:2px 0;">
                <span>Total</span>
                <span>Rp <span id="stkReceiptTotal">0</span></span>
            </div>

            <div class="kasir-thermal-divider" style="border-top:1px dashed #cbd5e1;margin:10px 0;"></div>

            {{-- Pembayaran & Kembalian --}}
            <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:3px;">
                <span id="stkReceiptPaymentMethod">Cash</span>
                <span>Rp <span id="stkReceiptPaid">0</span></span>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:3px;">
                <span>Kembali</span>
                <span>Rp <span id="stkReceiptChange">0</span></span>
            </div>
            <div id="stkReceiptPiutangRow" style="display:none;justify-content:space-between;align-items:baseline;color:#b91c1c;font-weight:600;margin-top:2px;">
                <span>Sisa Piutang</span>
                <span>Rp <span id="stkReceiptPiutang">0</span></span>
            </div>

            <div class="kasir-thermal-divider" style="border-top:1px dashed #cbd5e1;margin:10px 0;"></div>

            {{-- Footer Teks Sesuai Pengaturan Struk --}}
            <div id="stkReceiptFooter" style="text-align:center;font-size:11.5px;color:#475569;padding-top:4px;">
                {{ $kasirReceiptFooter }}
            </div>
        </div>

        {{-- WhatsApp Action (hanya tampil jika pelanggan punya nomor WA valid) --}}
        <div id="stkWaBox" style="margin-top:14px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:11px;">
            <a id="btnStkWa" href="#" target="_blank" class="btn btn-wa" style="width:100%;justify-content:center;box-sizing:border-box;">
                Kirim Nota WA ke <span id="stkWaCustomerName" style="margin-left:4px;">Pelanggan</span>
            </a>
        </div>

        {{-- Pilihan Ukuran Kertas Thermal & Tombol Cetak --}}
        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-top:12px;">
            <span style="font-size:12px;font-weight:600;color:#475569;">Ukuran kertas thermal:</span>
            <div style="display:inline-flex;background:#f1f5f9;padding:3px;border-radius:7px;gap:3px;">
                <button type="button" id="btnPaper58" onclick="setKasirPaperSize('58')" style="border:none;border-radius:5px;padding:4px 10px;font-size:11.5px;font-weight:700;cursor:pointer;background:#ffffff;color:#1d6fe8;box-shadow:0 1px 2px rgba(15,23,42,0.08);">58 mm</button>
                <button type="button" id="btnPaper80" onclick="setKasirPaperSize('80')" style="border:none;border-radius:5px;padding:4px 10px;font-size:11.5px;font-weight:600;cursor:pointer;background:transparent;color:#475569;">80 mm</button>
            </div>
        </div>

        {{-- Tombol Aksi Bawah --}}
        <div style="display:flex;gap:10px;margin-top:12px;">
            <button type="button" class="btn btn-primary" style="flex:1;height:40px;" onclick="printStkFromModal()">
                Cetak Struk
            </button>
            <button type="button" class="btn btn-outline" style="flex:1;height:40px;" onclick="closeKasirNotaModal()">
                Transaksi Baru
            </button>
        </div>
    </div>
</div>

<script>
    // State Aplikasi Kasir TOYA+
    let currentCustomerMode = 'existing'; // 'existing', 'new', 'general'
    let currentCustomer = @json($initCust);
    let cart = []; // [{code, name, price, qty, subtotal}]
    let currentPaymentMethod = 'tunai'; // 'tunai', 'qris', 'transfer', 'piutang'
    let cashReceived = 0;
    let isSubmitting = false;
    let lastNotaData = @json($flashNota ?? null);

    // Inisialisasi Halaman
    document.addEventListener('DOMContentLoaded', function () {
        renderCart();
        syncUsualPriceBadges();

        if (lastNotaData) {
            openKasirNotaModal(lastNotaData);
        }
    });

    // 1. Logika Pemilihan Pelanggan
    function setCustomerMode(mode) {
        currentCustomerMode = mode;

        document.getElementById('tabCustExisting').classList.toggle('active', mode === 'existing');
        document.getElementById('tabCustNew').classList.toggle('active', mode === 'new');

        document.getElementById('tabCustExisting').innerHTML = (mode === 'existing' ? '&check; ' : '') + 'Pelanggan lama';
        document.getElementById('tabCustNew').innerHTML = (mode === 'new' ? '&check; ' : '') + 'Pelanggan baru';

        document.getElementById('paneCustExisting').style.display = mode === 'existing' ? 'block' : 'none';
        document.getElementById('paneCustNew').style.display = mode === 'new' ? 'block' : 'none';

        syncUsualPriceBadges();
    }

    function handleCustomerSearchInput(q) {
        const clearBtn = document.getElementById('btnClearCustSearch');
        if (clearBtn) clearBtn.style.display = q.trim() ? 'block' : 'none';

        const dropdown = document.getElementById('custSearchResults');
        if (dropdown) dropdown.style.display = 'block';

        q = q.trim().toLowerCase();
        const items = document.querySelectorAll('#custSearchResults .kasir-cust-item');
        let visibleCount = 0;

        items.forEach(it => {
            const text = it.textContent.toLowerCase();
            const matches = !q || text.includes(q);
            it.style.display = matches ? 'flex' : 'none';
            if (matches) visibleCount++;
        });

        const noResult = document.getElementById('custSearchNoResult');
        if (noResult) noResult.style.display = visibleCount === 0 ? 'block' : 'none';
    }

    function handleSearchFocus() {
        const dropdown = document.getElementById('custSearchResults');
        if (dropdown) dropdown.style.display = 'block';
    }

    function clearCustomerSearch() {
        const input = document.getElementById('inputCustSearch');
        if (input) {
            input.value = '';
            handleCustomerSearchInput('');
            input.focus();
        }
    }

    function selectCustomerItem(custData) {
        currentCustomer = custData;

        document.getElementById('txtCustName').textContent = custData.name;
        document.getElementById('txtCustCode').textContent = custData.customer_code;
        document.getElementById('txtCustPhone').textContent = custData.display_phone || '-';
        document.getElementById('txtCustLastDiff').textContent = custData.last_order_diff || 'Baru-baru ini';
        document.getElementById('txtCustUsualPrice').textContent = 'Rp ' + (custData.usual_price_formatted || '7.000');

        const loanBox = document.getElementById('boxLoanWarning');
        if (loanBox) {
            if (custData.active_loan_gallons && custData.active_loan_gallons > 0) {
                document.getElementById('txtLoanWarningText').textContent = 'Pelanggan ini masih meminjam ' + custData.active_loan_gallons + ' galon kosong!';
                loanBox.style.display = 'block';
            } else {
                loanBox.style.display = 'none';
            }
        }

        const recBox = document.getElementById('boxReceivableWarning');
        if (recBox) {
            if (custData.unpaid_receivable && custData.unpaid_receivable > 0) {
                document.getElementById('txtReceivableWarningText').textContent = 'Pelanggan ini memiliki piutang berjalan sebesar Rp ' + (custData.unpaid_receivable_formatted || '0') + ' (' + (custData.unpaid_orders_count || 1) + ' pesanan belum lunas)!';
                const recLink = document.getElementById('btnReceivableWarningLink');
                if (recLink) recLink.href = '{{ route("admin.orders.index") }}?status=belum_lunas&q=' + encodeURIComponent(custData.name);
                recBox.style.display = 'block';
            } else {
                recBox.style.display = 'none';
            }
        }

        document.getElementById('selectedCustBox').style.display = 'block';
        document.getElementById('custSearchResults').style.display = 'none';

        const input = document.getElementById('inputCustSearch');
        if (input) input.value = custData.name + ' (' + custData.customer_code + ')';
        const clearBtn = document.getElementById('btnClearCustSearch');
        if (clearBtn) clearBtn.style.display = 'block';

        syncUsualPriceBadges();
    }

    function clearSelectedCustomer() {
        currentCustomer = null;
        document.getElementById('selectedCustBox').style.display = 'none';
        const loanBox = document.getElementById('boxLoanWarning');
        if (loanBox) loanBox.style.display = 'none';
        const recBox = document.getElementById('boxReceivableWarning');
        if (recBox) recBox.style.display = 'none';

        const input = document.getElementById('inputCustSearch');
        if (input) {
            input.value = '';
            input.focus();
        }
        handleCustomerSearchInput('');
        document.getElementById('custSearchResults').style.display = 'block';
        syncUsualPriceBadges();
    }

    function toggleLoanGallonInput(checked) {
        const sec = document.getElementById('secLoanGallonDetail');
        if (sec) sec.style.display = checked ? 'block' : 'none';
    }

    function openKasirReturnModal() {
        if (!currentCustomer || !currentCustomer.phone) {
            alert('Pilih pelanggan terlebih dahulu.');
            return;
        }
        const activeLoans = currentCustomer.active_loan_gallons || 1;
        const inputQty = prompt('Konfirmasi Pengembalian Galon Kosong:\n\nPelanggan: ' + currentCustomer.name + '\nJumlah galon yang dipinjam: ' + activeLoans + ' galon.\n\nMasukkan jumlah galon kosong yang dikembalikan hari ini:', activeLoans);
        if (inputQty === null) return;
        const returnQty = parseInt(inputQty);
        if (isNaN(returnQty) || returnQty <= 0) {
            alert('Jumlah galon tidak valid.');
            return;
        }

        fetch('{{ route("admin.kasir.return-loan") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                customer_phone: currentCustomer.phone,
                return_qty: returnQty
            })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                currentCustomer.active_loan_gallons = data.remaining_loans;
                selectCustomerItem(currentCustomer);
            } else {
                alert(data.message || 'Gagal memproses pengembalian galon.');
            }
        })
        .catch(err => {
            alert('Terjadi kesalahan jaringan.');
        });
    }

    function syncUsualPriceBadges() {
        const usualPrice = (currentCustomerMode === 'existing' && currentCustomer)
            ? (currentCustomer.usual_price || 7000)
            : 7000;

        document.querySelectorAll('.kasir-prod-badge-usual').forEach(badge => {
            badge.style.display = 'none';
        });

        // Tampilkan badge 'harga biasa' pada produk yang sesuai harga kebiasaan pelanggan
        if (usualPrice === 6000) {
            const b = document.getElementById('usualBadge-TY-102');
            if (b) b.style.display = 'block';
        } else if (usualPrice === 7000) {
            const b = document.getElementById('usualBadge-TY-101');
            if (b) b.style.display = 'block';
        } else if (usualPrice === 8000) {
            const b = document.getElementById('usualBadge-TY-104');
            if (b) b.style.display = 'block';
        } else if (usualPrice === 10000) {
            const b = document.getElementById('usualBadge-TY-105');
            if (b) b.style.display = 'block';
        }
    }

    function toggleMoreProducts() {
        const c = document.getElementById('moreProductsContainer');
        const isShown = c.style.display === 'block';
        c.style.display = isShown ? 'none' : 'block';
        document.getElementById('moreProductsToggleText').innerHTML = isShown
            ? '+ Lihat Produk Lainnya (Galon Kran, Galon Baru, Air 5k, dll) &dtrif;'
            : '&ndash; Sembunyikan Produk Lainnya &utrif;';
    }

    // 2. Logika Keranjang Belanja
    function addItemToCart(item) {
        const code = item.code || '';
        const name = item.name || item.full_name || 'Barang';
        const price = parseInt(item.price, 10);

        const existing = cart.find(x => x.code === code && x.price === price);
        if (existing) {
            existing.qty += 1;
            existing.subtotal = existing.qty * existing.price;
        } else {
            cart.push({
                code: code,
                name: name,
                price: price,
                qty: 1,
                subtotal: price,
            });
        }

        renderCart();
    }

    function updateCartItemQty(index, delta) {
        if (!cart[index]) return;
        cart[index].qty += delta;

        if (cart[index].qty <= 0) {
            cart.splice(index, 1);
        } else {
            cart[index].subtotal = cart[index].qty * cart[index].price;
        }

        renderCart();
    }

    function removeCartItem(index) {
        if (cart[index]) {
            cart.splice(index, 1);
            renderCart();
        }
    }

    function clearCart() {
        cart = [];
        renderCart();
    }

    function calculateCartTotal() {
        return cart.reduce((acc, it) => acc + (it.qty * it.price), 0);
    }

    function calculateCartQty() {
        return cart.reduce((acc, it) => acc + it.qty, 0);
    }

    function formatNumber(num) {
        return (num || 0).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    function renderCart() {
        const emptyState = document.getElementById('cartEmptyState');
        const tableWrap = document.getElementById('cartTableWrap');
        const tbody = document.getElementById('cartTableBody');
        const clearBtn = document.getElementById('btnClearCart');
        const total = calculateCartTotal();
        const totalQty = calculateCartQty();

        if (cart.length === 0) {
            emptyState.style.display = 'block';
            tableWrap.style.display = 'none';
            if (clearBtn) clearBtn.style.display = 'none';
            tbody.innerHTML = '';

            document.getElementById('payTotalDisplay').textContent = 'Rp 0';
            document.getElementById('payTotalSub').textContent = 'Keranjang masih kosong';
        } else {
            emptyState.style.display = 'none';
            tableWrap.style.display = 'block';
            if (clearBtn) clearBtn.style.display = 'inline';

            tbody.innerHTML = cart.map((it, idx) => `
                <tr>
                    <td>
                        <div style="font-weight:700;color:#0f172a;">${it.name}</div>
                        ${it.code ? `<span class="kasir-badge-code">${it.code}</span>` : ''}
                    </td>
                    <td style="color:#475569;">Rp ${formatNumber(it.price)}</td>
                    <td style="text-align:center;">
                        <div class="kasir-qty-box">
                            <button type="button" class="kasir-qty-btn" onclick="updateCartItemQty(${idx}, -1)">&minus;</button>
                            <span class="kasir-qty-val">${it.qty}</span>
                            <button type="button" class="kasir-qty-btn" onclick="updateCartItemQty(${idx}, 1)">&#43;</button>
                        </div>
                    </td>
                    <td style="text-align:right;font-weight:700;color:#0f172a;">
                        Rp ${formatNumber(it.subtotal)}
                    </td>
                    <td style="text-align:center;">
                        <button type="button" class="kasir-btn-remove" title="Hapus barang" onclick="removeCartItem(${idx})">&times;</button>
                    </td>
                </tr>
            `).join('');

            document.getElementById('payTotalDisplay').textContent = 'Rp ' + formatNumber(total);
            document.getElementById('payTotalSub').textContent = cart.length + ' item &middot; ' + totalQty + ' galon';
        }

        updatePaymentCalculations();
    }

    // 3. Logika Pembayaran
    function setPaymentMethod(method) {
        currentPaymentMethod = method;

        document.getElementById('payBtnTunai').classList.toggle('active', method === 'tunai');
        document.getElementById('payBtnQris').classList.toggle('active', method === 'qris');
        document.getElementById('payBtnTransfer').classList.toggle('active', method === 'transfer');
        document.getElementById('payBtnPiutang').classList.toggle('active', method === 'piutang');

        document.getElementById('payBtnTunai').innerHTML = (method === 'tunai' ? '&check; ' : '') + 'Cash';
        document.getElementById('payBtnQris').innerHTML = (method === 'qris' ? '&check; ' : '') + 'QRIS';
        document.getElementById('payBtnTransfer').innerHTML = (method === 'transfer' ? '&check; ' : '') + 'Transfer';
        document.getElementById('payBtnPiutang').innerHTML = (method === 'piutang' ? '&check; ' : '') + 'Piutang';

        // Kolom uang diterima & pecahan hanya tampil jika metode bayar = Tunai / Cash
        document.getElementById('cashInputSection').style.display = method === 'tunai' ? 'block' : 'none';

        updatePaymentCalculations();
    }

    function handleCashInput(val) {
        const raw = val.replace(/[^0-9]/g, '');
        cashReceived = raw ? parseInt(raw, 10) : 0;
        document.getElementById('cashReceivedInput').value = raw ? formatNumber(cashReceived) : '';
        updatePaymentCalculations();
    }

    function applyQuickCash(val) {
        const total = calculateCartTotal();
        if (val === 'pas') {
            cashReceived = total;
        } else {
            cashReceived = parseInt(val, 10);
        }

        document.getElementById('cashReceivedInput').value = cashReceived > 0 ? formatNumber(cashReceived) : '';
        updatePaymentCalculations();
    }

    function updatePaymentCalculations() {
        const total = calculateCartTotal();
        const noticeBox = document.getElementById('changeNoticeBox');
        const noticeLabel = document.getElementById('changeNoticeLabel');
        const noticeAmount = document.getElementById('changeNoticeAmount');

        if (currentPaymentMethod !== 'tunai' || cashReceived <= 0 || total <= 0) {
            noticeBox.style.display = 'none';
            return;
        }

        if (cashReceived >= total) {
            const change = cashReceived - total;
            noticeBox.style.display = 'flex';
            noticeBox.style.background = '#f0fdf4';
            noticeBox.style.borderColor = '#bbf7d0';
            noticeLabel.textContent = 'Kembalian';
            noticeLabel.style.color = '#15803d';
            noticeAmount.textContent = 'Rp ' + formatNumber(change);
            noticeAmount.style.color = '#16a34a';
        } else {
            const shortage = total - cashReceived;
            noticeBox.style.display = 'flex';
            noticeBox.style.background = '#fef2f2';
            noticeBox.style.borderColor = '#fecaca';
            noticeLabel.textContent = 'Kurang bayar';
            noticeLabel.style.color = '#b91c1c';
            noticeAmount.textContent = '- Rp ' + formatNumber(shortage);
            noticeAmount.style.color = '#dc2626';
        }
    }

    // 4. Submit Transaksi Kasir
    function submitKasirTransaction() {
        if (isSubmitting) return;

        if (cart.length === 0) {
            alert('Keranjang masih kosong. Pilih barang terlebih dahulu.');
            return;
        }

        const total = calculateCartTotal();

        // Validasi data pelanggan
        let payload = {
            customer_mode: currentCustomerMode,
            payment_method: currentPaymentMethod,
            paid_amount: currentPaymentMethod === 'tunai' ? (cashReceived > 0 ? cashReceived : total) : total,
            items: cart.map(it => ({
                product_code: it.code,
                product_name: it.name,
                quantity: it.qty,
                unit_price: it.price,
            })),
            _token: '{{ csrf_token() }}'
        };

        if (currentCustomerMode === 'existing') {
            if (!currentCustomer || !currentCustomer.id) {
                alert('Pilih pelanggan lama terlebih dahulu.');
                return;
            }
            payload.selected_customer_id = currentCustomer.id;
        } else if (currentCustomerMode === 'new') {
            const name = document.getElementById('newCustName').value.trim();
            if (!name) {
                alert('Nama pelanggan baru wajib diisi.');
                document.getElementById('newCustName').focus();
                return;
            }
            payload.customer_name = name;
            payload.customer_phone = document.getElementById('newCustPhone').value.trim();
            payload.customer_code = document.getElementById('newCustCode').value.trim();
            payload.customer_gender = document.getElementById('newCustGender').value;
        }

        const chkLoan = document.getElementById('chkLoanGallon');
        if (chkLoan && chkLoan.checked) {
            payload.loan_gallon = 1;
            payload.loan_quantity = parseInt(document.getElementById('inpLoanQty').value) || 1;
        }

        const submitBtn = document.getElementById('btnSubmitKasir');
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span>Memproses...</span>';
        isSubmitting = true;

        fetch('{{ route("admin.kasir.store") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify(payload)
        })
        .then(res => {
            if (!res.ok) {
                return res.json().then(err => { throw err; });
            }
            return res.json();
        })
        .then(data => {
            isSubmitting = false;
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<span>Bayar dan cetak nota</span>';

            if (data.success && data.nota_data) {
                // Bersihkan Keranjang & Buka Modal Nota Struk
                cart = [];
                cashReceived = 0;
                document.getElementById('cashReceivedInput').value = '';
                const chkLoanEl = document.getElementById('chkLoanGallon');
                if (chkLoanEl) {
                    chkLoanEl.checked = false;
                    toggleLoanGallonInput(false);
                }
                renderCart();

                openKasirNotaModal(data.nota_data);
            } else {
                alert(data.message || 'Transaksi berhasil disimpan.');
                window.location.reload();
            }
        })
        .catch(err => {
            isSubmitting = false;
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<span>Bayar dan cetak nota</span>';

            let msg = 'Gagal memproses transaksi kasir.';
            if (err && err.errors) {
                msg = Object.values(err.errors).flat().join('\n');
            } else if (err && err.message) {
                msg = err.message;
            }
            alert(msg);
        });
    }

    // 5. Modal Nota Thermal Sesuai Mockup
    function openKasirNotaModal(data) {
        lastNotaData = data;

        const ordNum = data.order_number || data.invoice_number || '';
        document.getElementById('notaModalHeading').textContent = 'Nota ' + ordNum;

        if (document.getElementById('stkReceiptAddress')) {
            document.getElementById('stkReceiptAddress').textContent = data.depot_address || @json($kasirReceiptAddress);
        }
        if (document.getElementById('stkReceiptPhone')) {
            document.getElementById('stkReceiptPhone').textContent = data.store_phone || @json($kasirReceiptPhone);
        }
        if (document.getElementById('stkReceiptFooter')) {
            document.getElementById('stkReceiptFooter').textContent = data.footer_text || @json($kasirReceiptFooter);
        }
        if (document.getElementById('stkReceiptQueue')) {
            document.getElementById('stkReceiptQueue').textContent = data.queue_no || '1';
        }
        if (document.getElementById('stkReceiptDate')) {
            document.getElementById('stkReceiptDate').textContent = data.date_str || '';
        }
        if (document.getElementById('stkReceiptTime')) {
            document.getElementById('stkReceiptTime').textContent = data.time_str || '';
        }
        if (document.getElementById('stkReceiptNo')) {
            document.getElementById('stkReceiptNo').textContent = data.invoice_number || ordNum;
        }
        if (document.getElementById('stkReceiptOrderId')) {
            document.getElementById('stkReceiptOrderId').textContent = data.order_number || ordNum;
        }
        if (document.getElementById('stkReceiptCustomer')) {
            document.getElementById('stkReceiptCustomer').textContent = data.customer_name || 'Pelanggan';
        }
        if (document.getElementById('stkReceiptCashier')) {
            document.getElementById('stkReceiptCashier').textContent = data.operator || 'Admin TOYA';
        }
        if (document.getElementById('stkReceiptCourierLabel')) {
            document.getElementById('stkReceiptCourierLabel').textContent = 'Peng' + 'antar';
        }
        if (document.getElementById('stkReceiptCourier')) {
            document.getElementById('stkReceiptCourier').textContent = data.courier_name || 'Ambil Sendiri';
        }
        if (document.getElementById('stkReceiptDeliveryMode')) {
            document.getElementById('stkReceiptDeliveryMode').textContent = data.delivery_method_label || (data.delivery_method === 'diantar' ? 'Diantar' : 'Ambil Sendiri');
        }

        const destWrap = document.getElementById('stkReceiptDestinationWrap');
        const destEl = document.getElementById('stkReceiptDestination');
        if (destWrap && destEl) {
            const isDiantar = data.delivery_method === 'diantar' || (data.delivery_method_label && data.delivery_method_label.toLowerCase().includes('antar'));
            if (isDiantar && data.destination && data.destination !== '-') {
                destEl.textContent = data.destination;
                destWrap.style.display = 'block';
            } else {
                destWrap.style.display = 'none';
            }
        }

        const itemsContainer = document.getElementById('stkReceiptItems');
        itemsContainer.innerHTML = '';
        if (data.items && data.items.length > 0) {
            data.items.forEach(it => {
                const itemDiv = document.createElement('div');
                itemDiv.style.marginBottom = '5px';
                itemDiv.innerHTML = `
                    <div style="font-weight:700;">${it.name}</div>
                    <div style="display:flex;justify-content:space-between;align-items:baseline;margin-top:1px;">
                        <span>${it.qty}x &nbsp; @${it.price_formatted || formatNumber(it.price)}</span>
                        <span>${it.subtotal_formatted || formatNumber(it.subtotal)}</span>
                    </div>
                `;
                itemsContainer.appendChild(itemDiv);
            });
        }

        if (document.getElementById('stkReceiptSubtotal')) {
            document.getElementById('stkReceiptSubtotal').textContent = formatNumber(data.subtotal || data.total);
        }

        const shippingRow = document.getElementById('stkReceiptShippingRow');
        const shippingVal = document.getElementById('stkReceiptShippingVal');
        if (shippingRow && shippingVal) {
            if (Number(data.shipping_cost || 0) > 0) {
                shippingRow.style.display = 'flex';
                shippingVal.textContent = formatNumber(data.shipping_cost);
            } else {
                shippingRow.style.display = 'none';
            }
        }

        if (document.getElementById('stkReceiptTotal')) {
            document.getElementById('stkReceiptTotal').textContent = data.total_formatted || formatNumber(data.total);
        }
        if (document.getElementById('stkReceiptPaymentMethod')) {
            document.getElementById('stkReceiptPaymentMethod').textContent = data.payment_method_label || 'Cash';
        }
        if (document.getElementById('stkReceiptPaid')) {
            document.getElementById('stkReceiptPaid').textContent = formatNumber(data.paid_amount || data.total);
        }
        if (document.getElementById('stkReceiptChange')) {
            document.getElementById('stkReceiptChange').textContent = formatNumber(data.change_amount || 0);
        }

        const piutangRow = document.getElementById('stkReceiptPiutangRow');
        const piutangVal = document.getElementById('stkReceiptPiutang');
        if (piutangRow && piutangVal) {
            if (Number(data.remaining_receivable || 0) > 0) {
                piutangRow.style.display = 'flex';
                piutangVal.textContent = formatNumber(data.remaining_receivable);
            } else {
                piutangRow.style.display = 'none';
            }
        }

        const waBox = document.getElementById('stkWaBox');
        const btnWa = document.getElementById('btnStkWa');
        if (waBox && btnWa) {
            if (data.has_real_wa && data.wa_url) {
                waBox.style.display = 'block';
                btnWa.href = data.wa_url;
                document.getElementById('stkWaCustomerName').textContent = data.customer_name || 'Pelanggan';
            } else {
                waBox.style.display = 'none';
                btnWa.href = '#';
            }
        }

        setKasirPaperSize(localStorage.getItem('toya_kasir_paper') || '58');
        document.getElementById('kasirNotaModal').style.display = 'flex';
    }

    let kasirPaperSize = localStorage.getItem('toya_kasir_paper') || '58';

    function setKasirPaperSize(size) {
        kasirPaperSize = size === '80' ? '80' : '58';
        try {
            localStorage.setItem('toya_kasir_paper', kasirPaperSize);
        } catch (e) {}
        const b58 = document.getElementById('btnPaper58');
        const b80 = document.getElementById('btnPaper80');
        if (b58 && b80) {
            const is58 = kasirPaperSize === '58';
            b58.style.background = is58 ? '#ffffff' : 'transparent';
            b58.style.color = is58 ? '#1d6fe8' : '#475569';
            b58.style.fontWeight = is58 ? '700' : '600';
            b58.style.boxShadow = is58 ? '0 1px 2px rgba(15,23,42,0.08)' : 'none';
            b80.style.background = !is58 ? '#ffffff' : 'transparent';
            b80.style.color = !is58 ? '#1d6fe8' : '#475569';
            b80.style.fontWeight = !is58 ? '700' : '600';
            b80.style.boxShadow = !is58 ? '0 1px 2px rgba(15,23,42,0.08)' : 'none';
        }
    }

    function closeKasirNotaModal() {
        document.getElementById('kasirNotaModal').style.display = 'none';
    }

    function printStkFromModal() {
        if (!lastNotaData) return;
        const targetUrl = kasirPaperSize === '80'
            ? (lastNotaData.print_url_80 || lastNotaData.print_url)
            : (lastNotaData.print_url_58 || lastNotaData.print_url);
        if (targetUrl) {
            window.open(targetUrl, '_blank');
        } else {
            window.print();
        }
    }

    let kasirMatchedDuplicate = null;
    let kasirIgnoredDuplicate = false;

    function checkKasirDuplicateCustomer() {
        if (kasirIgnoredDuplicate || customerMode !== 'new') return;
        const name = (document.getElementById('newCustName')?.value || '').trim();
        const phone = (document.getElementById('newCustPhone')?.value || '').trim();
        const digits = phone.replace(/\D/g, '');

        if (digits.length < 9 && name.length < 3) return;

        const params = new URLSearchParams();
        if (phone) params.set('phone', phone);
        if (name) params.set('name', name);

        fetch('{{ route('admin.customers.check-duplicate') }}?' + params.toString(), {
            headers: { 'Accept': 'application/json' }
        })
        .then(res => res.json())
        .then(data => {
            if (data.exists && data.customer) {
                kasirMatchedDuplicate = data.customer;
                document.getElementById('kasirDupMessage').innerHTML = data.message;
                document.getElementById('kasirDupDetailBox').innerHTML = `
                    <div style="font-weight:700;color:#0f172a;font-size:13px;">${data.customer.name} (${data.customer.customer_code})</div>
                    <div style="color:#64748b;margin-top:2px;">
                        No. HP: <strong>${data.customer.phone || '-'}</strong> &middot; Area: <strong>${data.customer.service_area || '-'}</strong>
                    </div>
                    ${data.customer.address ? `<div style="color:#64748b;margin-top:2px;">Alamat: ${data.customer.address}</div>` : ''}
                    <div style="color:#2563eb;margin-top:4px;font-size:11.5px;font-weight:600;">
                        Riwayat: ${data.customer.total_orders} transaksi sebelumnya
                    </div>
                `;
                document.getElementById('kasirDuplicateModal').style.display = 'flex';
            }
        })
        .catch(err => console.error(err));
    }

    function resolveKasirDuplicate(action) {
        document.getElementById('kasirDuplicateModal').style.display = 'none';
        if (action === 'use') {
            if (kasirMatchedDuplicate) {
                setCustomerMode('existing');
                selectCustomerItem({
                    id: kasirMatchedDuplicate.id,
                    name: kasirMatchedDuplicate.name,
                    customer_code: kasirMatchedDuplicate.customer_code,
                    phone: kasirMatchedDuplicate.phone,
                    display_phone: kasirMatchedDuplicate.phone,
                    service_area: kasirMatchedDuplicate.service_area,
                    address: kasirMatchedDuplicate.address,
                    usual_price: 7000,
                    usual_price_formatted: '7.000',
                    unpaid_amount: 0,
                    is_agency: false
                });
            }
        } else {
            kasirIgnoredDuplicate = true;
        }
    }
</script>

{{-- Modal Interaktif Cegah Pelanggan Dobel di Kasir (Aturan Bisnis No. 7) --}}
<div id="kasirDuplicateModal" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,0.5);backdrop-filter:blur(2px);align-items:center;justify-content:center;z-index:9999;padding:16px;">
    <div style="max-width:440px;width:100%;background:#ffffff;border-radius:14px;padding:22px;box-shadow:0 20px 25px -5px rgba(0,0,0,0.15);border:1px solid #e2e8f0;">
        <div style="display:flex;align-items:flex-start;gap:12px;margin-bottom:14px;">
            <div style="width:40px;height:40px;border-radius:50%;background:#eff6ff;color:#2563eb;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                </svg>
            </div>
            <div>
                <h3 style="font-size:16px;font-weight:700;color:#0f172a;margin:0 0 4px 0;">Pelanggan Sudah Terdaftar</h3>
                <p id="kasirDupMessage" style="font-size:13px;color:#475569;margin:0;line-height:1.45;">
                    Sudah ada pelanggan. Pakai pelanggan ini?
                </p>
            </div>
        </div>

        <div id="kasirDupDetailBox" style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:12px 14px;margin-bottom:18px;font-size:12.5px;color:#334155;line-height:1.5;">
            <!-- Rincian -->
        </div>

        <div style="display:flex;gap:10px;justify-content:flex-end;">
            <button type="button" class="btn btn-outline" onclick="resolveKasirDuplicate('ignore')" style="height:36px;font-size:12.5px;">
                Bukan, Daftarkan Baru
            </button>
            <button type="button" class="btn btn-primary" onclick="resolveKasirDuplicate('use')" style="height:36px;font-size:12.5px;background:#2563eb;border-color:#2563eb;">
                ✓ Ya, Pakai Pelanggan Ini
            </button>
        </div>
    </div>
</div>
@endsection
