@extends('admin.layout')

@section('title', 'Pelanggan')

@section('content')
@php
    $isManagerReadOnly = auth()->user() && method_exists(auth()->user(), 'isManager') && auth()->user()->isManager();
    $canManageCustomers = auth()->user() && method_exists(auth()->user(), 'canManageCustomers') ? auth()->user()->canManageCustomers() : ! $isManagerReadOnly;
    $activeSegment = in_array($segment ?? '', ['berutang', 'loyal', 'aktif', 'follow_up'], true) ? $segment : 'all';
    $keepParams = array_filter([
        'q' => request('q'),
        'sort' => request('sort'),
    ], fn ($v) => $v !== null && $v !== '');
@endphp

<style>
    /* Gaya Halaman Pelanggan Bersih & Minimalis Selaras Mockup Referensi */
    .cust-page-header {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 16px;
    }
    .cust-heading {
        font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
        font-size: 22px;
        font-weight: 700;
        color: #0f172a;
        letter-spacing: -0.4px;
        line-height: 1.25;
        margin: 0;
    }
    .cust-subtitle {
        font-size: 13px;
        color: #64748b;
        margin-top: 4px;
    }
    .cust-add-btn {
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
        transition: background 0.15s ease;
        white-space: nowrap;
    }
    .cust-add-btn:hover {
        background: #1558c0;
    }

    /* 4 Kartu Ringkasan KPI */
    .cust-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 14px;
        margin-bottom: 16px;
    }
    .cust-kpi-card {
        display: block;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 16px 20px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.02);
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
        text-decoration: none;
    }
    .cust-kpi-card:hover {
        border-color: #cbd5e1;
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.03);
    }
    .cust-kpi-label {
        font-size: 12px;
        font-weight: 500;
        color: #64748b;
        margin-bottom: 6px;
    }
    .cust-kpi-value {
        font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
        font-size: 22px;
        font-weight: 700;
        color: #0f172a;
        letter-spacing: -0.35px;
        line-height: 1.2;
    }

    /* Bar Pencarian & Pengurutan (Sticky di atas saat scroll, baik web maupun mobile) */
    .cust-filter-bar {
        position: sticky;
        top: 0;
        z-index: 35;
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 10px 0;
        margin-bottom: 12px;
        flex-wrap: wrap;
        background: rgba(248, 250, 252, 0.96);
        backdrop-filter: blur(6px);
        -webkit-backdrop-filter: blur(6px);
        border-bottom: 1px solid #e2e8f0;
    }
    .cust-search-input {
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
    .cust-search-input::placeholder {
        color: #94a3b8;
    }
    .cust-search-input:focus {
        outline: none;
        border-color: #1d6fe8;
        box-shadow: 0 0 0 3px rgba(29, 111, 232, 0.1);
    }
    .cust-sort-select {
        min-width: 175px;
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
    .cust-sort-select:focus {
        outline: none;
        border-color: #1d6fe8;
    }

    /* Pill Filter Segmen */
    .cust-pills-row {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
        margin-bottom: 16px;
    }
    .cust-pill {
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
    .cust-pill:hover {
        background: #f8fafc;
        color: #0f172a;
        border-color: #cbd5e1;
    }
    .cust-pill.active {
        background: #eff6ff;
        border-color: #60a5fa;
        color: #1d6fe8;
        font-weight: 600;
    }

    @media (min-width: 901px) {
        .admin-main {
            padding-left: 18px !important;
            padding-right: 18px !important;
        }
    }

    /* Tabel Pelanggan */
    .cust-table-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.02);
        overflow: hidden;
    }
    table.cust-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 12px;
        table-layout: auto;
    }
    table.cust-table thead th {
        text-align: left;
        padding: 9px 7px;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        font-size: 11px;
        font-weight: 600;
        color: #475569;
        white-space: nowrap;
        letter-spacing: 0.2px;
    }
    table.cust-table tbody td {
        padding: 8px 7px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
        color: #334155;
        font-size: 12px;
    }
    table.cust-table tbody tr:last-child td {
        border-bottom: none;
    }
    table.cust-table tbody tr.cust-data-row:hover td {
        background: #f8fafc;
    }
    .cust-status-pill {
        display: inline-flex;
        align-items: center;
        padding: 2px 7px;
        border-radius: 999px;
        font-size: 10.5px;
        font-weight: 600;
        white-space: nowrap;
    }

    /* Tombol Tindakan Baris */
    .cust-actions-wrap {
        display: flex;
        align-items: center;
        gap: 3px;
        flex-wrap: nowrap;
    }
    .cust-btn-wa {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 4px 8px;
        background: #ffffff;
        color: #1d6fe8;
        border: 1px solid #cbd5e1;
        border-radius: 5px;
        font-family: inherit;
        font-size: 11px;
        font-weight: 600;
        cursor: pointer;
        white-space: nowrap;
        transition: all 0.15s ease;
    }
    .cust-btn-wa:hover {
        background: #eff6ff;
        border-color: #93c5fd;
    }
    .cust-btn-edit {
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
    .cust-btn-edit:hover {
        background: #f8fafc;
        border-color: #94a3b8;
    }
    .cust-btn-delete {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 4px 8px;
        background: #ffffff;
        color: #dc2626;
        border: 1px solid #fca5a5;
        border-radius: 5px;
        font-family: inherit;
        font-size: 11px;
        font-weight: 500;
        cursor: pointer;
        white-space: nowrap;
        transition: all 0.15s ease;
    }
    .cust-btn-delete:hover {
        background: #fef2f2;
        border-color: #f87171;
    }
    .cust-btn-icon {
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
    .cust-btn-icon svg {
        width: 12px;
        height: 12px;
    }
    .cust-btn-icon:hover {
        background: #f8fafc;
        color: #0f172a;
        border-color: #94a3b8;
    }
    .cust-btn-icon-edit:hover {
        background: #eff6ff;
        color: #1d4ed8;
        border-color: #93c5fd;
    }
    .cust-btn-icon-wa {
        color: #16a34a;
        border-color: #bbf7d0;
        background: #f0fdf4;
    }
    .cust-btn-icon-wa:hover {
        background: #dcfce7;
        color: #15803d;
        border-color: #86efac;
    }
    .cust-btn-icon-history {
        color: #1d6fe8;
        border-color: #bfdbfe;
        background: #eff6ff;
    }
    .cust-btn-icon-history:hover {
        background: #dbeafe;
        color: #1e40af;
        border-color: #93c5fd;
    }
    .cust-btn-icon-delete {
        color: #dc2626;
        border-color: #fca5a5;
    }
    .cust-btn-icon-delete:hover {
        background: #fef2f2;
        color: #b91c1c;
        border-color: #f87171;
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
    .cust-btn-history {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 6px 12px;
        background: #1d6fe8;
        color: #ffffff;
        border: 1px solid #1d6fe8;
        border-radius: 7px;
        font-family: inherit;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        white-space: nowrap;
        text-decoration: none;
        transition: background 0.15s ease;
    }
    .cust-btn-history:hover {
        background: #1558c0;
        color: #ffffff;
    }
    .cust-debt-val {
        color: #b91c1c;
        font-weight: 600;
        white-space: nowrap;
    }

    /* Panel Riwayat Pelanggan */
    .hist-card {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 12px;
        padding: 20px 22px;
        margin-bottom: 18px;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
    }
    .hist-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 14px;
    }
    .hist-title {
        font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
        font-size: 16px;
        font-weight: 700;
        color: #0f172a;
        margin: 0;
    }
    .hist-close-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 6px 14px;
        border-radius: 8px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #0f172a;
        font-size: 12.5px;
        font-weight: 600;
        text-decoration: none;
    }
    .hist-close-btn:hover {
        background: #f8fafc;
    }
    .hist-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 12px;
        margin-bottom: 14px;
    }
    .hist-kpi-box {
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 13px 16px;
        background: #ffffff;
    }
    .hist-kpi-label {
        font-size: 12px;
        color: #64748b;
        margin-bottom: 4px;
    }
    .hist-kpi-val {
        font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
        font-size: 19px;
        font-weight: 700;
        color: #0f172a;
        font-variant-numeric: tabular-nums;
    }
    .hist-range-note {
        font-size: 13px;
        font-weight: 600;
        color: #334155;
        margin-bottom: 10px;
    }
    .hist-custom-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        gap: 10px;
        padding: 10px 12px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 9px;
        margin-bottom: 14px;
    }

    .cust-mob-toggle-btn,
    .cust-mobile-detail-row {
        display: none;
    }
    @media (max-width: 980px) {
        .cust-kpi-grid, .hist-kpi-grid { grid-template-columns: repeat(2, 1fr); }
    }
    @media (max-width: 768px) {
        .cust-kpi-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
            gap: 8px;
        }
        .cust-kpi-card {
            padding: 11px 13px;
        }
        .cust-kpi-value {
            font-size: 17px;
        }
        .cust-filter-bar {
            display: grid !important;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
        }
        .cust-search-input {
            grid-column: 1 / -1;
            min-width: 0 !important;
            width: 100%;
            height: 38px;
        }
        .cust-sort-select {
            min-width: 0 !important;
            width: 100%;
            height: 38px;
            font-size: 12px;
        }
        .cust-pills-row {
            gap: 6px;
            margin-bottom: 12px;
        }
        .cust-pill {
            padding: 5px 11px;
            font-size: 11.5px;
        }

        /* Tabel Pelanggan 1-Baris Ringkas + Expand Detail (v) di Mobile (≤768px); di laptop (>768px) tetap tampil penuh 10 kolom */
        .cust-table-card .table-responsive {
            overflow-x: visible !important;
        }
        table.cust-table {
            width: 100% !important;
            table-layout: fixed;
        }
        table.cust-table thead th:nth-child(3),
        table.cust-table thead th:nth-child(4),
        table.cust-table thead th:nth-child(5),
        table.cust-table thead th:nth-child(7),
        table.cust-table tbody tr.cust-data-row > td:nth-child(3),
        table.cust-table tbody tr.cust-data-row > td:nth-child(4),
        table.cust-table tbody tr.cust-data-row > td:nth-child(5),
        table.cust-table tbody tr.cust-data-row > td:nth-child(7) {
            display: none !important;
        }
        table.cust-table thead th {
            padding: 8px 3px !important;
            font-size: 10.5px;
            width: auto !important;
            min-width: 0 !important;
        }
        table.cust-table thead th:nth-child(10) {
            text-align: center !important;
            font-size: 0 !important;
        }
        table.cust-table tbody tr.cust-data-row > td {
            padding: 9px 3px !important;
            font-size: 11px !important;
            width: auto !important;
            min-width: 0 !important;
            max-width: none !important;
            white-space: normal !important;
            word-break: break-word;
            vertical-align: middle;
        }
        table.cust-table thead th:nth-child(1),
        table.cust-table tbody tr.cust-data-row > td:nth-child(1) { width: 8% !important; text-align: center !important; }
        table.cust-table thead th:nth-child(2),
        table.cust-table tbody tr.cust-data-row > td:nth-child(2) { width: 32% !important; }
        table.cust-table thead th:nth-child(6),
        table.cust-table tbody tr.cust-data-row > td:nth-child(6) { width: 13% !important; text-align: center !important; }
        table.cust-table thead th:nth-child(8),
        table.cust-table tbody tr.cust-data-row > td:nth-child(8) { width: 20% !important; }
        table.cust-table thead th:nth-child(9),
        table.cust-table tbody tr.cust-data-row > td:nth-child(9) { width: 17% !important; }
        table.cust-table thead th:nth-child(10),
        table.cust-table tbody tr.cust-data-row > td:nth-child(10) { width: 10% !important; text-align: center !important; }

        table.cust-table tbody tr.cust-data-row > td:nth-child(10) .cust-actions-wrap {
            display: none !important;
        }
        .cust-mob-toggle-btn {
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
        .cust-mob-toggle-btn svg {
            transition: transform 0.2s ease;
        }
        .cust-mob-toggle-btn.is-open {
            background: #eff6ff;
            border-color: #93c5fd;
            color: #1d6fe8;
        }
        .cust-mob-toggle-btn.is-open svg {
            transform: rotate(180deg);
        }
        .cust-mobile-detail-row.is-open {
            display: table-row !important;
        }
        .cust-mobile-detail-cell {
            background: #f8fafc;
            padding: 10px 12px !important;
            border-bottom: 1px solid #e2e8f0;
        }
        .cust-mob-detail-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px 12px;
            margin-bottom: 10px;
            font-size: 11.5px;
        }
        .cust-mob-detail-lbl {
            font-size: 10px;
            font-weight: 600;
            color: #64748b;
            margin-bottom: 2px;
        }
        .cust-mob-detail-val {
            font-weight: 600;
            color: #0f172a;
            word-break: break-word;
        }
        .cust-mob-detail-actions {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
            padding-top: 8px;
            border-top: 1px dashed #cbd5e1;
        }
    }
    @media (max-width: 576px) {
        .hist-kpi-grid { grid-template-columns: repeat(2, 1fr); }
    }
</style>

{{-- Header Judul & Tombol Tambah Pelanggan --}}
<div class="cust-page-header">
    <div>
        <h1 class="cust-heading">Pelanggan</h1>
        <p class="cust-subtitle">Daftar pelanggan dan nomor HP untuk dihubungi.</p>
    </div>

    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
        <a href="{{ route('admin.customers.export', request()->query()) }}" class="cust-add-btn" style="background:#ffffff;color:#1e293b;border:1.5px solid #cbd5e1;font-weight:600;text-decoration:none;display:inline-flex;align-items:center;" title="Unduh data pelanggan ke berkas Excel / CSV">
            Ekspor Excel
        </a>
        @if($canManageCustomers)
            <button type="button" class="cust-add-btn" onclick="toggleAddCustomerForm()">
                + Tambah pelanggan
            </button>
        @endif
    </div>
</div>

{{-- Modal Pop-up Tambah Pelanggan Baru (Ringkas) --}}
@if($canManageCustomers)
    <div id="addCustomerCard"
         style="display:none;position:fixed;inset:0;background:rgba(15,23,42,0.48);backdrop-filter:blur(2px);align-items:center;justify-content:center;z-index:1200;padding:16px;"
         onclick="if (event.target === this) toggleAddCustomerForm(false);">
        <div style="background:#ffffff;border:1px solid #e2e8f0;border-radius:14px;width:100%;max-width:480px;max-height:90vh;overflow-y:auto;padding:20px 22px;box-shadow:0 20px 45px rgba(15,23,42,0.22);">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:16px;">
                <h3 style="margin:0;font-size:16px;font-weight:700;color:#0f172a;">Tambah Pelanggan Baru</h3>
                <button type="button" onclick="toggleAddCustomerForm(false)" aria-label="Tutup" style="background:transparent;border:none;font-size:20px;line-height:1;color:#94a3b8;cursor:pointer;padding:2px 6px;">&times;</button>
            </div>

            <form action="{{ route('admin.customers.store') }}" method="POST" id="formAddCustomer" onsubmit="return handleCustomerFormSubmit(event)">
                @csrf
                <input type="hidden" name="force_new" id="custForceNew" value="0">

                <div style="margin-bottom:12px;">
                    <label class="form-label" for="addCustName">Nama Lengkap Pelanggan *</label>
                    <input type="text" name="name" id="addCustName" class="form-control" required placeholder="Contoh: Ibu Rina" onblur="triggerDuplicateCheck()">
                </div>

                <div style="margin-bottom:12px;">
                    <label class="form-label" for="addCustPhone">Nomor WhatsApp / HP *</label>
                    <input type="text" name="phone" id="addCustPhone" class="form-control" required placeholder="081234567890" onblur="triggerDuplicateCheck()">
                </div>

                <div style="margin-bottom:12px;">
                    <label class="form-label" for="addCustArea">Area / Desa</label>
                    <select name="service_area" id="addCustArea" class="form-control">
                        <option value="">-- Ambil Sendiri / Pilih Area --</option>
                        @foreach($serviceAreas as $area)
                            <option value="{{ $area }}">{{ $area }}</option>
                        @endforeach
                    </select>
                </div>

                <div style="margin-bottom:12px;">
                    <label class="form-label" for="addCustAddress">Alamat Lengkap</label>
                    <input type="text" name="address" id="addCustAddress" class="form-control" placeholder="Nama jalan, RT/RW, nomor rumah...">
                </div>

                <div style="margin-bottom:16px;">
                    <label class="form-label" for="addCustNotes">Catatan (Opsional)</label>
                    <input type="text" name="special_notes" id="addCustNotes" class="form-control" placeholder="Langganan mingguan / patokan rumah...">
                </div>

                <div style="display:flex;gap:8px;justify-content:flex-end;">
                    <button type="button" class="btn btn-outline" onclick="toggleAddCustomerForm(false)">Batal</button>
                    <button type="submit" class="btn btn-primary" id="btnSubmitCustomer">Simpan Pelanggan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Interaktif Cegah Pelanggan Dobel (Aturan Bisnis No. 7) --}}
    <div id="duplicateCustomerModal" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,0.5);backdrop-filter:blur(2px);align-items:center;justify-content:center;z-index:9999;padding:16px;">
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
                    <p id="dupCustMessage" style="font-size:13px;color:#475569;margin:0;line-height:1.45;">
                        Sudah ada pelanggan. Pakai pelanggan ini?
                    </p>
                </div>
            </div>

            <div id="dupCustDetailBox" style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:12px 14px;margin-bottom:18px;font-size:12.5px;color:#334155;line-height:1.5;">
                <!-- Rincian Pelanggan -->
            </div>

            <div style="display:flex;gap:10px;justify-content:flex-end;">
                <button type="button" class="btn btn-outline" onclick="resolveCustomerDuplicate('ignore')" style="height:36px;font-size:12.5px;">
                    Bukan, Daftarkan Baru
                </button>
                <button type="button" class="btn btn-primary" onclick="resolveCustomerDuplicate('use')" style="height:36px;font-size:12.5px;background:#2563eb;border-color:#2563eb;">
                    ✓ Ya, Pakai Pelanggan Ini
                </button>
            </div>
        </div>
    </div>
@endif

{{-- Panel Riwayat Pesanan Pelanggan (Saat tombol Riwayat diklik) --}}
@if(! empty($historyCustomer))
    @php
        $histCloseParams = array_filter([
            'q' => request('q'),
            'sort' => request('sort'),
            'segment' => $activeSegment === 'all' ? null : $activeSegment,
        ], fn ($v) => $v !== null && $v !== '');
        $histBaseParams = array_merge($histCloseParams, ['history_customer' => $historyCustomer->id]);
        $histCodeLabel = $historyCustomer->customer_code ?: ('CU-' . str_pad((string) (10065 + (int) $historyCustomer->id), 5, '0', STR_PAD_LEFT));
    @endphp
    <div id="customerHistoryCard" class="hist-card">
        <div class="hist-header">
            <h2 class="hist-title">Riwayat {{ $historyCustomer->name }} ({{ $histCodeLabel }})</h2>
            <a href="{{ route('admin.customers.index', $histCloseParams) }}" class="hist-close-btn">Tutup</a>
        </div>

        <div class="cust-pills-row" style="margin-bottom:14px;">
            <a href="{{ route('admin.customers.index', array_merge($histBaseParams, ['history_period' => 'bulan_ini'])) }}"
               class="cust-pill {{ ($historyPeriod ?? 'bulan_ini') === 'bulan_ini' ? 'active' : '' }}">
                Bulan ini
            </a>
            <a href="{{ route('admin.customers.index', array_merge($histBaseParams, ['history_period' => 'bulan_lalu'])) }}"
               class="cust-pill {{ ($historyPeriod ?? '') === 'bulan_lalu' ? 'active' : '' }}">
                Bulan lalu
            </a>
            <a href="{{ route('admin.customers.index', array_merge($histBaseParams, ['history_period' => 'semua'])) }}"
               class="cust-pill {{ ($historyPeriod ?? '') === 'semua' ? 'active' : '' }}">
                Semua waktu
            </a>
            <a href="{{ route('admin.customers.index', array_merge($histBaseParams, ['history_period' => 'custom', 'history_from' => $historyFrom, 'history_to' => $historyTo])) }}"
               class="cust-pill {{ ($historyPeriod ?? '') === 'custom' ? 'active' : '' }}">
                Atur tanggal
            </a>
        </div>

        @if(($historyPeriod ?? '') === 'custom')
            <form action="{{ route('admin.customers.index') }}" method="GET" class="hist-custom-bar" data-no-loading="true">
                @foreach($histBaseParams as $pKey => $pVal)
                    <input type="hidden" name="{{ $pKey }}" value="{{ $pVal }}">
                @endforeach
                <input type="hidden" name="history_period" value="custom">
                <div>
                    <label class="form-label" style="margin-bottom:4px;">Dari tanggal</label>
                    <input type="date" name="history_from" class="form-control" value="{{ $historyFrom }}" style="height:36px;">
                </div>
                <div>
                    <label class="form-label" style="margin-bottom:4px;">Sampai tanggal</label>
                    <input type="date" name="history_to" class="form-control" value="{{ $historyTo }}" style="height:36px;">
                </div>
                <button type="submit" class="btn btn-sm btn-primary" style="height:36px;">Terapkan</button>
            </form>
        @endif

        <div class="hist-kpi-grid">
            <div class="hist-kpi-box">
                <div class="hist-kpi-label">Total galon</div>
                <div class="hist-kpi-val">{{ number_format($historyStats['total_gallons'] ?? 0, 0, ',', '.') }} galon</div>
            </div>
            <div class="hist-kpi-box">
                <div class="hist-kpi-label">Jumlah pesanan</div>
                <div class="hist-kpi-val">{{ number_format($historyStats['order_count'] ?? 0, 0, ',', '.') }} kali</div>
            </div>
            <div class="hist-kpi-box">
                <div class="hist-kpi-label">Total belanja</div>
                <div class="hist-kpi-val">Rp {{ number_format($historyStats['total_spent'] ?? 0, 0, ',', '.') }}</div>
            </div>
            <div class="hist-kpi-box">
                <div class="hist-kpi-label">Piutang</div>
                <div class="hist-kpi-val">Rp {{ number_format($historyStats['unpaid_amount'] ?? 0, 0, ',', '.') }}</div>
            </div>
        </div>

        <div class="hist-range-note">{{ $historyStats['range_label'] ?? '' }}</div>

        @if($historyOrders->isEmpty())
            <div style="font-size:13px;color:#64748b;padding:12px 0;">
                Belum ada transaksi pesanan pada rentang waktu ini.
            </div>
        @else
            <div class="table-responsive">
                <table class="cust-table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Galon</th>
                            <th>Harga per galon</th>
                            <th>Total</th>
                            <th>Bayar</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($historyOrders as $hOrder)
                            @php
                                $hPayLabel = match ($hOrder->payment_method) {
                                    'tunai'    => 'Cash',
                                    'transfer' => 'Transfer',
                                    'qris'     => 'QRIS',
                                    'piutang'  => 'Piutang',
                                    'cod'      => 'COD',
                                    default    => strtoupper((string) $hOrder->payment_method),
                                };
                                [$hStLabel, $hStBg, $hStColor] = match ($hOrder->status) {
                                    'menunggu_konfirmasi', 'dikonfirmasi' => ['Baru', '#fef3c7', '#92400e'],
                                    'diproses'   => ['Diproses', '#e0f2fe', '#0369a1'],
                                    'dikirim'    => ['Diantar', '#f3e8ff', '#7e22ce'],
                                    'selesai'    => ['Selesai', '#dcfce7', '#15803d'],
                                    default      => [$hOrder->statusLabel(), '#f1f5f9', '#475569'],
                                };
                            @endphp
                            <tr class="cust-data-row">
                                <td style="white-space:nowrap;">{{ $hOrder->created_at ? $hOrder->created_at->format('d/m/Y') : '-' }}</td>
                                <td>{{ number_format((int) $hOrder->quantity, 0, ',', '.') }}</td>
                                <td style="white-space:nowrap;">Rp {{ number_format((int) $hOrder->unit_price, 0, ',', '.') }}</td>
                                <td style="white-space:nowrap;">Rp {{ number_format((int) $hOrder->total, 0, ',', '.') }}</td>
                                <td style="white-space:nowrap;">{{ $hPayLabel }}</td>
                                <td>
                                    <span class="cust-status-pill" style="background:{{ $hStBg }};color:{{ $hStColor }};">
                                        {{ $hStLabel }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                        <tr>
                            <td style="font-weight:700;color:#0f172a;">Total</td>
                            <td style="font-weight:700;color:#0f172a;">{{ number_format($historyStats['total_gallons'] ?? 0, 0, ',', '.') }} galon</td>
                            <td></td>
                            <td style="font-weight:700;color:#0f172a;white-space:nowrap;">Rp {{ number_format($historyStats['total_spent'] ?? 0, 0, ',', '.') }}</td>
                            <td></td>
                            <td></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endif

{{-- Baris 1: 4 Kartu KPI Ringkasan Pelanggan --}}
<div class="cust-kpi-grid">
    <a href="{{ route('admin.customers.index', array_merge($keepParams, ['segment' => 'berutang'])) }}" class="cust-kpi-card">
        <div class="cust-kpi-label">Total piutang</div>
        <div class="cust-kpi-value">Rp {{ number_format($stats['total_piutang'] ?? 0, 0, ',', '.') }}</div>
    </a>

    <a href="{{ route('admin.customers.index', array_merge($keepParams, ['segment' => 'all'])) }}" class="cust-kpi-card">
        <div class="cust-kpi-label">Total pelanggan</div>
        <div class="cust-kpi-value">{{ number_format($stats['total'] ?? 0, 0, ',', '.') }}</div>
    </a>

    <a href="{{ route('admin.customers.index', array_merge($keepParams, ['segment' => 'loyal'])) }}" class="cust-kpi-card">
        <div class="cust-kpi-label">Pelanggan loyal</div>
        <div class="cust-kpi-value">{{ number_format($stats['loyal'] ?? 0, 0, ',', '.') }}</div>
    </a>

    <a href="{{ route('admin.customers.index', array_merge($keepParams, ['segment' => 'follow_up'])) }}" class="cust-kpi-card">
        <div class="cust-kpi-label">Perlu follow-up</div>
        <div class="cust-kpi-value">{{ number_format($stats['follow_up'] ?? 0, 0, ',', '.') }}</div>
    </a>
</div>

{{-- Baris 2: Pencarian & Pengurutan --}}
<form action="{{ route('admin.customers.index') }}" method="GET" class="cust-filter-bar" data-no-loading="true">
    @if($activeSegment !== 'all')
        <input type="hidden" name="segment" value="{{ $activeSegment }}">
    @endif

    <input type="text"
           id="q"
           name="q"
           class="cust-search-input"
           value="{{ request('q') }}"
           placeholder="Cari nama atau nomor HP"
           aria-label="Cari nama atau nomor HP">

    <select id="sort"
            name="sort"
            class="cust-sort-select"
            onchange="this.form.submit()"
            aria-label="Urutkan pelanggan">
        <option value="most_orders" {{ ($sort ?? 'most_orders') === 'most_orders' ? 'selected' : '' }}>Order terbanyak</option>
        <option value="most_debt" {{ ($sort ?? '') === 'most_debt' ? 'selected' : '' }}>Piutang tertinggi</option>
        <option value="latest_order" {{ ($sort ?? '') === 'latest_order' ? 'selected' : '' }}>Order terbaru</option>
        <option value="name_asc" {{ ($sort ?? '') === 'name_asc' ? 'selected' : '' }}>Nama A–Z</option>
        <option value="top_spent" {{ ($sort ?? '') === 'top_spent' ? 'selected' : '' }}>Belanja tertinggi</option>
    </select>

    <select id="per_page"
            name="per_page"
            class="cust-sort-select"
            onchange="this.form.submit()"
            aria-label="Jumlah data ditampilkan">
        @php $curCustPerPage = (string) request('per_page', '20'); @endphp
        <option value="20" {{ $curCustPerPage === '20' ? 'selected' : '' }}>Tampil: 20 baris</option>
        <option value="50" {{ $curCustPerPage === '50' ? 'selected' : '' }}>Tampil: 50 baris</option>
        <option value="100" {{ $curCustPerPage === '100' ? 'selected' : '' }}>Tampil: 100 baris</option>
        <option value="250" {{ $curCustPerPage === '250' ? 'selected' : '' }}>Tampil: 250 baris</option>
        <option value="all" {{ $curCustPerPage === 'all' ? 'selected' : '' }}>Tampil: Semua</option>
    </select>
</form>

{{-- Baris 3: Tab Pill Segmen Pelanggan --}}
<div class="cust-pills-row">
    <a href="{{ route('admin.customers.index', $keepParams) }}"
       class="cust-pill {{ $activeSegment === 'all' ? 'active' : '' }}">
        Semua ({{ $stats['total'] ?? 0 }})
    </a>

    <a href="{{ route('admin.customers.index', array_merge($keepParams, ['segment' => 'berutang'])) }}"
       class="cust-pill {{ $activeSegment === 'berutang' ? 'active' : '' }}">
        Piutang ({{ $stats['berutang'] ?? 0 }})
    </a>

    <a href="{{ route('admin.customers.index', array_merge($keepParams, ['segment' => 'loyal'])) }}"
       class="cust-pill {{ $activeSegment === 'loyal' ? 'active' : '' }}">
        Loyal ({{ $stats['loyal'] ?? 0 }})
    </a>

    <a href="{{ route('admin.customers.index', array_merge($keepParams, ['segment' => 'aktif'])) }}"
       class="cust-pill {{ $activeSegment === 'aktif' ? 'active' : '' }}">
        Aktif ({{ $stats['aktif'] ?? 0 }})
    </a>

    <a href="{{ route('admin.customers.index', array_merge($keepParams, ['segment' => 'follow_up'])) }}"
       class="cust-pill {{ $activeSegment === 'follow_up' ? 'active' : '' }}">
        Perlu follow-up ({{ $stats['follow_up'] ?? 0 }})
    </a>
</div>

{{-- Baris 4: Tabel Pelanggan --}}
<div class="cust-table-card">
    @if($customers->isEmpty())
        <div class="empty-state-modern" style="padding:36px 18px;">
            <div class="empty-state-text">
                Tidak ada data pelanggan yang sesuai dengan filter atau pencarian saat ini.
            </div>
        </div>
    @else
        <div class="table-responsive">
            <table class="cust-table">
                <thead>
                    <tr>
                        <th style="width:34px;text-align:center;padding:9px 4px;">No</th>
                        <th style="min-width:110px;">Nama</th>
                        <th style="width:100px;">Nomor HP</th>
                        <th style="min-width:110px;">Alamat Detail</th>
                        <th style="width:85px;">Pengiriman</th>
                        <th style="width:45px;text-align:center;">Order</th>
                        <th style="width:90px;">Order terakhir</th>
                        <th style="width:80px;">Status</th>
                        <th style="width:80px;">Piutang</th>
                        <th style="width:115px;">Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($customers as $customer)
                        @php
                            $rowNo = ($customers->firstItem() ?? 1) + $loop->index;
                            $pred = $customer->getReorderPrediction();
                            $seg = $customer->segmentClassification($pred);
                            $lastOrderDt = $customer->last_order_at ? \Illuminate\Support\Carbon::parse($customer->last_order_at) : null;
                            $relativeLastOrder = $customer->lastOrderRelativeLabel($lastOrderDt);
                            $waTargetUrl = $pred['has_data'] ? $customer->getReorderReminderUrl() : $customer->whatsappUrl();
                            $custAllOrders = $customer->ordersById->merge($customer->orders)->unique('id')->sortByDesc('created_at');
                            $latestCustOrder = $custAllOrders->first();
                            $displayAddress = trim((string) ($customer->address ?? ''));
                            if ($displayAddress === '') {
                                $ordAddr = $custAllOrders
                                    ->pluck('address')
                                    ->map(fn ($v) => trim((string) $v))
                                    ->first(fn ($v) => $v !== '' && ! in_array($v, ['Diimpor dari Spreadsheet', 'Ambil sendiri di depot', 'Diantar ke alamat pelanggan'], true));
                                $displayAddress = $ordAddr ?: '';
                            }
                            $deliveryLabel = $customer->service_area
                                ?: ($latestCustOrder && $latestCustOrder->delivery_method === 'ambil_sendiri' ? 'Ambil sendiri' : 'Diantar');
                        @endphp

                        <tr class="cust-data-row">
                            <td style="text-align:center;font-weight:600;color:#64748b;font-variant-numeric:tabular-nums;font-size:11.5px;padding:8px 4px;width:34px;">
                                {{ $rowNo }}
                            </td>
                            <td style="color:#0f172a;" title="{{ $customer->address ?: 'Tidak ada alamat tersimpan' }}">
                                <div style="font-weight:600;font-size:12px;line-height:1.25;max-width:140px;word-break:break-word;">
                                    {{ $customer->name }}
                                    @if($customer->is_blocked)
                                        <span class="badge badge-dibatalkan" style="font-size:9.5px;margin-left:4px;padding:1px 5px;">Diblokir</span>
                                    @endif
                                </div>
                                <div style="display:flex;align-items:center;gap:3px;margin-top:2px;flex-wrap:wrap;">
                                    @if($customer->customer_code)
                                        <span style="display:inline-flex;align-items:center;padding:0 5px;border-radius:999px;background:#f1f5f9;color:#334155;font-size:9.5px;font-weight:600;border:1px solid #e2e8f0;">{{ $customer->customer_code }}</span>
                                    @endif
                                    @if($customer->genderLabel())
                                        <span style="display:inline-flex;align-items:center;padding:0 5px;border-radius:999px;background:#eff6ff;color:#1d6fe8;font-size:9.5px;font-weight:500;">{{ $customer->genderLabel() }}</span>
                                    @endif
                                </div>
                            </td>
                            <td style="white-space:nowrap;font-size:11.5px;" title="WA: {{ $customer->phone }}">
                                {{ $customer->displayPhone() }}
                            </td>
                            <td style="max-width:160px;" title="{{ $displayAddress ?: 'Belum ada alamat' }}">
                                <div style="font-size:11.5px;color:#334155;line-height:1.25;word-break:break-word;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;">
                                    {{ $displayAddress !== '' ? $displayAddress : '-' }}
                                </div>
                            </td>
                            <td style="white-space:nowrap;font-size:11.5px;">
                                @if($deliveryLabel === 'Diantar')
                                    <span style="display:inline-flex;align-items:center;padding:2px 8px;border-radius:999px;background:#eff6ff;color:#1d4ed8;font-size:10.5px;font-weight:600;">Diantar</span>
                                @elseif($deliveryLabel === 'Ambil sendiri')
                                    <span style="display:inline-flex;align-items:center;padding:2px 8px;border-radius:999px;background:#f1f5f9;color:#475569;font-size:10.5px;font-weight:600;">Ambil sendiri</span>
                                @else
                                    {{ $deliveryLabel }}
                                @endif
                            </td>
                            <td style="white-space:nowrap;text-align:center;font-size:11.5px;" title="Total belanja: Rp {{ number_format((int) $customer->total_spent, 0, ',', '.') }}">
                                {{ number_format((int) $customer->total_orders, 0, ',', '.') }}
                            </td>
                            <td style="white-space:nowrap;font-size:11px;" title="{{ $lastOrderDt ? $lastOrderDt->format('d/m/Y H:i') : 'Belum ada transaksi' }}">
                                {{ $relativeLastOrder }}
                            </td>
                            <td>
                                <span class="cust-status-pill"
                                      style="background:{{ $seg['bg'] }};color:{{ $seg['color'] }};font-size:10px;padding:2px 7px;"
                                      title="{{ $pred['has_data'] && $pred['estimated_runout_date'] ? 'Prediksi galon habis: ' . $pred['estimated_runout_date']->format('d/m/Y') . ' (±' . $pred['days_per_gallon'] . ' hr/galon)' : 'Belum ada riwayat pesanan' }}">
                                    {{ $seg['label'] }}
                                </span>
                                <span id="remindedBadge-{{ $customer->id }}">
                                    @if($pred['is_reminded_today'])
                                        <span style="display:block;font-size:9.5px;color:#16a34a;margin-top:2px;">✓ Diingatkan hari ini</span>
                                    @endif
                                </span>
                            </td>
                            @php
                                $custUnpaid = (int) ($unpaidByCustomerId[$customer->id] ?? 0);
                                $waTagihanUrl = $customer->whatsappBillingReminderUrl($custUnpaid);
                            @endphp
                            <td style="white-space:nowrap;font-size:11.5px;">
                                @if($custUnpaid > 0)
                                    <div style="display:flex;align-items:center;gap:4px;">
                                        <a href="{{ route('admin.orders.index', ['status' => 'belum_lunas', 'q' => $customer->name]) }}"
                                           class="cust-debt-val"
                                           title="Klik untuk langsung lunasi pesanan via tombol Terima Bayar"
                                           style="text-decoration:none;display:inline-block;font-weight:700;color:#d97706;background:#fffbeb;padding:2px 6px;border-radius:4px;border:1px solid #fde68a;">
                                            Rp {{ number_format($custUnpaid, 0, ',', '.') }}
                                        </a>
                                        @if($waTagihanUrl)
                                            <a href="{{ $waTagihanUrl }}"
                                               target="_blank"
                                               rel="noopener"
                                               class="cust-btn-icon cust-btn-icon-wa"
                                               style="background:#fef3c7;border-color:#fde68a;color:#d97706;padding:2px;"
                                               title="Kirim pengingat tagihan piutang via WhatsApp">
                                                <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" style="display:block;">
                                                    <path d="M12.04 2c-5.46 0-9.91 4.45-9.91 9.91 0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.816 9.816 0 0 0 12.04 2zm.01 1.67c4.54 0 8.24 3.7 8.24 8.24 0 2.2-.86 4.28-2.42 5.84-1.56 1.56-3.64 2.42-5.84 2.42-1.44 0-2.86-.38-4.12-1.13l-.3-.18-3.06.8.82-2.98-.19-.31a8.18 8.18 0 0 1-1.25-4.46c0-4.54 3.7-8.24 8.24-8.24zm-3.61 4.15c-.2 0-.44.07-.67.33-.23.26-.88.86-.88 2.1s.9 2.44 1.02 2.61c.13.16 1.74 2.76 4.28 3.79.61.24 1.08.39 1.45.51.61.2 1.17.17 1.61.1.49-.07 1.52-.62 1.73-1.22.21-.6.21-1.12.15-1.22-.06-.11-.23-.17-.48-.3s-1.52-.75-1.75-.84c-.24-.08-.41-.13-.58.13-.17.26-.67.84-.82 1.01-.15.17-.3.19-.55.07-.25-.13-1.07-.39-2.03-1.25-.75-.67-1.26-1.5-1.41-1.75-.15-.26-.02-.39.11-.52.11-.11.25-.3.38-.44.13-.15.17-.26.25-.43.08-.17.04-.33-.02-.46-.06-.13-.58-1.41-.8-1.93-.21-.51-.43-.44-.59-.45l-.5-.01z"/>
                                                </svg>
                                            </a>
                                        @endif
                                    </div>
                                @else
                                    <span style="color:#94a3b8;">-</span>
                                @endif
                            </td>
                            <td>
                                <div class="cust-actions-wrap">
                                    {{-- 1. WA (WhatsApp) --}}
                                    @if($customer->hasRealPhone())
                                        <a href="{{ $waTargetUrl }}"
                                           target="_blank"
                                           rel="noopener"
                                           class="cust-btn-icon cust-btn-icon-wa"
                                           @if(! $isManagerReadOnly && $pred['has_data'])
                                               onclick="markCustomerReminded({{ $customer->id }})"
                                           @endif
                                           title="Chat WhatsApp: Hubungi via WhatsApp"
                                           aria-label="Chat WhatsApp">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" style="display:block;">
                                                <path d="M12.04 2c-5.46 0-9.91 4.45-9.91 9.91 0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.816 9.816 0 0 0 12.04 2zm.01 1.67c4.54 0 8.24 3.7 8.24 8.24 0 2.2-.86 4.28-2.42 5.84-1.56 1.56-3.64 2.42-5.84 2.42-1.44 0-2.86-.38-4.12-1.13l-.3-.18-3.06.8.82-2.98-.19-.31a8.18 8.18 0 0 1-1.25-4.46c0-4.54 3.7-8.24 8.24-8.24zm-3.61 4.15c-.2 0-.44.07-.67.33-.23.26-.88.86-.88 2.1s.9 2.44 1.02 2.61c.13.16 1.74 2.76 4.28 3.79.61.24 1.08.39 1.45.51.61.2 1.17.17 1.61.1.49-.07 1.52-.62 1.73-1.22.21-.6.21-1.12.15-1.22-.06-.11-.23-.17-.48-.3s-1.52-.75-1.75-.84c-.24-.08-.41-.13-.58.13-.17.26-.67.84-.82 1.01-.15.17-.3.19-.55.07-.25-.13-1.07-.39-2.03-1.25-.75-.67-1.26-1.5-1.41-1.75-.15-.26-.02-.39.11-.52.11-.11.25-.3.38-.44.13-.15.17-.26.25-.43.08-.17.04-.33-.02-.46-.06-.13-.58-1.41-.8-1.93-.21-.51-.43-.44-.59-.45l-.5-.01z"/>
                                            </svg>
                                            <span class="sr-only">Chat WhatsApp</span>
                                        </a>
                                    @else
                                        <span class="cust-btn-icon" style="opacity:0.4;cursor:not-allowed;" title="Pelanggan walk-in tanpa nomor HP" aria-label="Tanpa No. HP">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="display:block;">
                                                <line x1="1" y1="1" x2="23" y2="23"></line>
                                                <path d="M9 9v3a3 3 0 0 0 5.12 2.12M15 9.34V4a3 3 0 0 0-5.94-.6"></path>
                                            </svg>
                                            <span class="sr-only">Chat WhatsApp</span>
                                        </span>
                                    @endif

                                    {{-- 2. Riwayat --}}
                                    <a href="{{ route('admin.customers.index', array_merge($keepParams, array_filter(['segment' => $activeSegment === 'all' ? null : $activeSegment, 'history_customer' => $customer->id, 'history_period' => 'bulan_ini']))) }}"
                                       class="cust-btn-icon cust-btn-icon-history"
                                       title="Lihat Riwayat Pesanan Pelanggan"
                                       aria-label="Riwayat">
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="display:block;">
                                            <circle cx="12" cy="12" r="10"></circle>
                                            <polyline points="12 6 12 12 16 14"></polyline>
                                        </svg>
                                        <span class="sr-only">Riwayat</span>
                                    </a>

                                    @if($canManageCustomers)
                                        {{-- 3. Pensil (Edit) - di sebelah kiri tong sampah --}}
                                        <button type="button"
                                                class="cust-btn-icon cust-btn-icon-edit"
                                                onclick="toggleEditCustomer({{ $customer->id }})"
                                                title="Ubah Pelanggan"
                                                aria-label="Ubah">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="display:block;">
                                                <path d="M12 20h9"/>
                                                <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                                            </svg>
                                            <span class="sr-only">Ubah</span>
                                        </button>

                                        {{-- 4. Tong Sampah (Hapus) --}}
                                        <form id="deleteCustomerForm-{{ $customer->id }}" action="{{ route('admin.customers.destroy', $customer) }}" method="POST" style="margin:0;display:inline-block;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button"
                                                    class="cust-btn-icon cust-btn-icon-delete"
                                                    title="Hapus Pelanggan"
                                                    aria-label="Hapus"
                                                    onclick="openConfirmModal(document.getElementById('deleteCustomerForm-{{ $customer->id }}'), 'Hapus Pelanggan {{ addslashes($customer->name) }}?', 'Data pelanggan ini akan dihapus secara permanen dari daftar.')">
                                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="display:block;">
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
                                        class="cust-mob-toggle-btn"
                                        onclick="toggleMobileCustomerDetail({{ $customer->id }}, this)"
                                        aria-expanded="false"
                                        aria-label="Lihat detail pelanggan"
                                        title="Lihat detail">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <polyline points="6 9 12 15 18 9"></polyline>
                                    </svg>
                                </button>
                            </td>
                        </tr>

                        {{-- Baris Expand Detail Khusus Mobile (≤768px) --}}
                        <tr id="custMobDetail-{{ $customer->id }}" class="cust-mobile-detail-row">
                            <td colspan="10" class="cust-mobile-detail-cell">
                                <div class="cust-mob-detail-grid">
                                    <div>
                                        <div class="cust-mob-detail-lbl">Nomor HP</div>
                                        <div class="cust-mob-detail-val">{{ $customer->displayPhone() }}</div>
                                    </div>
                                    <div>
                                        <div class="cust-mob-detail-lbl">Pengiriman</div>
                                        <div class="cust-mob-detail-val">{{ $deliveryLabel }}</div>
                                    </div>
                                    <div style="grid-column:1 / -1;">
                                        <div class="cust-mob-detail-lbl">Alamat Detail</div>
                                        <div class="cust-mob-detail-val">{{ $displayAddress !== '' ? $displayAddress : '-' }}</div>
                                    </div>
                                    <div>
                                        <div class="cust-mob-detail-lbl">Order Terakhir</div>
                                        <div class="cust-mob-detail-val">{{ $relativeLastOrder }}</div>
                                    </div>
                                    <div>
                                        <div class="cust-mob-detail-lbl">Total Belanja</div>
                                        <div class="cust-mob-detail-val">Rp {{ number_format((int) $customer->total_spent, 0, ',', '.') }}</div>
                                    </div>
                                </div>
                                <div class="cust-mob-detail-actions">
                                    @if($customer->hasRealPhone())
                                        <a href="{{ $waTargetUrl }}"
                                           target="_blank"
                                           rel="noopener"
                                           class="cust-btn-wa"
                                           @if(! $isManagerReadOnly && $pred['has_data'])
                                               onclick="markCustomerReminded({{ $customer->id }})"
                                           @endif>
                                            Chat WA
                                        </a>
                                    @endif
                                    <a href="{{ route('admin.customers.index', array_merge($keepParams, array_filter(['segment' => $activeSegment === 'all' ? null : $activeSegment, 'history_customer' => $customer->id, 'history_period' => 'bulan_ini']))) }}"
                                       class="cust-btn-wa">
                                        Riwayat
                                    </a>
                                    @if($canManageCustomers)
                                        <button type="button"
                                                class="cust-btn-edit"
                                                onclick="toggleEditCustomer({{ $customer->id }})">
                                            Ubah
                                        </button>
                                        <button type="button"
                                                class="cust-btn-delete"
                                                onclick="openConfirmModal(document.getElementById('deleteCustomerForm-{{ $customer->id }}'), 'Hapus Pelanggan {{ addslashes($customer->name) }}?', 'Data pelanggan ini akan dihapus secara permanen dari daftar.')">
                                            Hapus
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>

                        {{-- Form Ubah Data Pelanggan (Inline Drawer) --}}
                        @if($canManageCustomers)
                            <tr id="editCustomerRow-{{ $customer->id }}" style="display:none;background:#f8fafc;">
                                <td colspan="10" style="padding:16px 18px;">
                                    <form action="{{ route('admin.customers.update', $customer) }}" method="POST">
                                        @csrf
                                        @method('PUT')

                                        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;margin-bottom:12px;">
                                            <div style="font-size:13.5px;font-weight:700;color:#0f172a;">
                                                Ubah Data Pelanggan: {{ $customer->name }}
                                            </div>
                                            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                                                <a href="{{ route('admin.orders.create', [
                                                    'scenario'       => 'whatsapp',
                                                    'customer_name'  => $customer->name,
                                                    'customer_phone' => $customer->phone,
                                                    'service_area'   => $customer->service_area,
                                                    'address'        => $customer->address,
                                                ]) }}" class="btn btn-sm btn-outline" style="background:#ffffff;">
                                                    + Buatkan Pesanan
                                                </a>
                                                <a href="{{ route('admin.orders.index', ['q' => $customer->phone]) }}" class="btn btn-sm btn-outline" style="background:#ffffff;">
                                                    Riwayat Order
                                                </a>
                                            </div>
                                        </div>

                                        <div class="grid-4" style="margin-bottom:8px;">
                                            <div>
                                                <label class="form-label">Nama Lengkap Pelanggan *</label>
                                                <input type="text" name="name" class="form-control" value="{{ $customer->name }}" required>
                                            </div>
                                            <div>
                                                <label class="form-label">Jenis Kelamin</label>
                                                <select name="gender" class="form-control">
                                                    <option value="">-- Belum diisi --</option>
                                                    <option value="laki_laki" {{ $customer->gender === 'laki_laki' ? 'selected' : '' }}>Laki-laki</option>
                                                    <option value="perempuan" {{ $customer->gender === 'perempuan' ? 'selected' : '' }}>Perempuan</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="form-label">Nomor WhatsApp / HP</label>
                                                <input type="text" name="phone" class="form-control" value="{{ $customer->hasRealPhone() ? $customer->phone : '' }}" placeholder="Kosongkan jika belum ada WA">
                                            </div>
                                            <div>
                                                <label class="form-label">Area / Desa</label>
                                                <select name="service_area" class="form-control">
                                                    <option value="">-- Ambil Sendiri / Pilih Area --</option>
                                                    @foreach($serviceAreas as $area)
                                                        <option value="{{ $area }}" {{ $customer->service_area === $area ? 'selected' : '' }}>{{ $area }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                        <div class="grid-2" style="margin-bottom:10px;">
                                            <div>
                                                <label class="form-label">Alamat Lengkap</label>
                                                <input type="text" name="address" class="form-control" value="{{ $customer->address }}">
                                            </div>
                                            <div>
                                                <label class="form-label">Catatan Pelanggan</label>
                                                <input type="text" name="special_notes" class="form-control" value="{{ $customer->special_notes }}">
                                            </div>
                                        </div>
                                        <div style="display:flex;gap:8px;justify-content:flex-end;">
                                            <button type="button" class="btn btn-sm btn-outline" onclick="toggleEditCustomer({{ $customer->id }})">Batal</button>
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

        @if($customers->hasPages())
            <div style="padding:14px 18px;border-top:1px solid #f1f5f9;">
                {{ $customers->links() }}
            </div>
        @endif
    @endif
</div>

<script>
    function toggleAddCustomerForm(forceState) {
        const modal = document.getElementById('addCustomerCard');
        if (!modal) return;
        const willOpen = typeof forceState === 'boolean' ? forceState : modal.style.display === 'none';
        modal.style.display = willOpen ? 'flex' : 'none';
        document.body.style.overflow = willOpen ? 'hidden' : '';
        if (willOpen) {
            const nameInput = document.getElementById('addCustName');
            if (nameInput) nameInput.focus();
        }
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const modal = document.getElementById('addCustomerCard');
            if (modal && modal.style.display !== 'none') {
                toggleAddCustomerForm(false);
            }
        }
    });

    function toggleEditCustomer(customerId) {
        const row = document.getElementById('editCustomerRow-' + customerId);
        if (!row) return;
        row.style.display = row.style.display === 'none' ? 'table-row' : 'none';
    }

    function toggleMobileCustomerDetail(customerId, btn) {
        const detailRow = document.getElementById('custMobDetail-' + customerId);
        if (!detailRow) return;
        const willOpen = !detailRow.classList.contains('is-open');
        detailRow.classList.toggle('is-open', willOpen);
        if (btn) {
            btn.classList.toggle('is-open', willOpen);
            btn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        }
    }

    function markCustomerReminded(customerId) {
        fetch('{{ url('/admin/pelanggan') }}/' + customerId + '/ingatkan', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            }
        }).then(res => res.json()).then(data => {
            const badgeEl = document.getElementById('remindedBadge-' + customerId);
            if (badgeEl) {
                badgeEl.innerHTML = '<span style="display:block;font-size:10.5px;color:#16a34a;margin-top:2px;">✓ Diingatkan hari ini</span>';
            }
        }).catch(err => console.error(err));
    }

    let currentMatchedDuplicate = null;
    let hasIgnoredDuplicate = false;

    function triggerDuplicateCheck() {
        if (hasIgnoredDuplicate) return;
        const nameInput = document.getElementById('addCustName');
        const phoneInput = document.getElementById('addCustPhone');
        if (!nameInput || !phoneInput) return;

        const name = nameInput.value.trim();
        const phone = phoneInput.value.trim();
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
                currentMatchedDuplicate = data.customer;
                showDuplicateCustomerModal(data.message, data.customer);
            }
        })
        .catch(err => console.error(err));
    }

    function showDuplicateCustomerModal(message, customer) {
        const msgEl = document.getElementById('dupCustMessage');
        const detailEl = document.getElementById('dupCustDetailBox');
        const modal = document.getElementById('duplicateCustomerModal');
        if (!msgEl || !detailEl || !modal) return;

        msgEl.innerHTML = message;
        detailEl.innerHTML = `
            <div style="font-weight:700;color:#0f172a;font-size:13px;">${customer.name} (${customer.customer_code})</div>
            <div style="color:#64748b;margin-top:2px;">
                No. HP: <strong>${customer.phone || '-'}</strong> &middot; Area: <strong>${customer.service_area || '-'}</strong>
            </div>
            ${customer.address ? `<div style="color:#64748b;margin-top:2px;">Alamat: ${customer.address}</div>` : ''}
            <div style="color:#2563eb;margin-top:4px;font-size:11.5px;font-weight:600;">
                Riwayat: ${customer.total_orders} pesanan sebelumnya
            </div>
        `;
        modal.style.display = 'flex';
    }

    function resolveCustomerDuplicate(action) {
        const modal = document.getElementById('duplicateCustomerModal');
        if (modal) modal.style.display = 'none';

        if (action === 'use') {
            toggleAddCustomerForm();
            if (currentMatchedDuplicate && currentMatchedDuplicate.id) {
                window.location.href = '{{ route('admin.customers.index') }}?history_customer=' + currentMatchedDuplicate.id;
            }
        } else {
            hasIgnoredDuplicate = true;
            const forceInput = document.getElementById('custForceNew');
            if (forceInput) forceInput.value = '1';
        }
    }

    function handleCustomerFormSubmit(e) {
        if (hasIgnoredDuplicate) {
            return true;
        }

        const nameInput = document.getElementById('addCustName');
        const phoneInput = document.getElementById('addCustPhone');
        if (!nameInput || !phoneInput) return true;

        const name = nameInput.value.trim();
        const phone = phoneInput.value.trim();
        const digits = phone.replace(/\D/g, '');

        if (digits.length >= 9 || name.length >= 3) {
            e.preventDefault();
            const params = new URLSearchParams();
            if (phone) params.set('phone', phone);
            if (name) params.set('name', name);

            fetch('{{ route('admin.customers.check-duplicate') }}?' + params.toString(), {
                headers: { 'Accept': 'application/json' }
            })
            .then(res => res.json())
            .then(data => {
                if (data.exists && data.customer) {
                    currentMatchedDuplicate = data.customer;
                    showDuplicateCustomerModal(data.message, data.customer);
                } else {
                    hasIgnoredDuplicate = true;
                    document.getElementById('formAddCustomer').submit();
                }
            })
            .catch(() => {
                document.getElementById('formAddCustomer').submit();
            });
            return false;
        }
        return true;
    }
</script>
@endsection
