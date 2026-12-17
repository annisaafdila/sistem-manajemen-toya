@extends('admin.layout')

@section('title', 'Impor / ekspor')

@section('content')
@php
    $isManagerReadOnly = auth()->user() && method_exists(auth()->user(), 'isManager') && auth()->user()->isManager();
@endphp

<style>
    .ie-page-header {
        margin-bottom: 18px;
    }
    .ie-section-title {
        font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
        font-size: 22px;
        font-weight: 700;
        color: #0f172a;
        letter-spacing: -0.4px;
        line-height: 1.25;
        margin: 0;
    }
    .ie-section-subtitle {
        font-size: 13px;
        color: #64748b;
        margin: 4px 0 0 0;
    }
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
        text-decoration: none;
    }
    .dash-action-btn:hover {
        background: #f8fafc;
        border-color: #cbd5e1;
    }
    .ie-stepper {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px 18px;
        margin-bottom: 14px;
    }
    .ie-step-item {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        font-size: 12.5px;
        color: #64748b;
        font-weight: 500;
    }
    .ie-step-num {
        width: 22px;
        height: 22px;
        border-radius: 999px;
        border: 1px solid #cbd5e1;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 11px;
        font-weight: 600;
        color: #64748b;
        background: #ffffff;
        transition: all 0.15s ease;
    }
    .ie-step-item.active {
        color: #0f172a;
        font-weight: 600;
    }
    .ie-step-item.active .ie-step-num {
        background: #1d6fe8;
        border-color: #1d6fe8;
        color: #ffffff;
    }
    .ie-step-item.done {
        color: #1d6fe8;
    }
    .ie-step-item.done .ie-step-num {
        background: #eff6ff;
        border-color: #60a5fa;
        color: #1d6fe8;
    }
    .ie-primary-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        height: 36px;
        padding: 0 16px;
        background: #1d6fe8;
        border: 1px solid #1d6fe8;
        border-radius: 8px;
        font-family: inherit;
        font-size: 12.5px;
        font-weight: 600;
        color: #ffffff;
        cursor: pointer;
        transition: background 0.15s ease;
        white-space: nowrap;
    }
    .ie-primary-btn:hover {
        background: #1558c0;
    }
    .ie-bottom-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 16px;
        align-items: stretch;
    }
    .ie-select {
        width: 100%;
        height: 38px;
        padding: 0 12px;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        background: #ffffff;
        color: #0f172a;
        font-family: inherit;
        font-size: 12.5px;
        font-weight: 500;
    }
    .ie-select:focus {
        outline: none;
        border-color: #1d6fe8;
        box-shadow: 0 0 0 3px rgba(29, 111, 232, 0.1);
    }
    table.ie-history-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 12.5px;
    }
    table.ie-history-table thead th {
        text-align: left;
        padding: 6px 6px 10px;
        font-size: 11.5px;
        font-weight: 500;
        color: #64748b;
        border-bottom: 1px solid #eef2f6;
    }
    table.ie-history-table tbody tr {
        border-bottom: 1px solid #f1f5f9;
    }
    table.ie-history-table tbody tr:last-child {
        border-bottom: none;
    }
    table.ie-history-table tbody td {
        padding: 11px 6px;
        color: #0f172a;
    }
    @media (max-width: 900px) {
        .ie-bottom-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="ie-page-header">
    <h1 class="ie-section-title">Impor / ekspor</h1>
    <p class="ie-section-subtitle">Masukkan laporan bulanan dari file spreadsheet dan unduh arsip data.</p>
</div>

{{-- Kartu Atas: Impor laporan bulanan (3 Langkah) --}}
<div class="dash-card">
    <h2 class="dash-card-title" style="margin-bottom:12px;">Impor laporan bulanan</h2>

    <div class="ie-stepper" id="ieStepper">
        <div class="ie-step-item active" data-step="1">
            <span class="ie-step-num">1</span>
            <span>Unggah file</span>
        </div>
        <div class="ie-step-item" data-step="2">
            <span class="ie-step-num">2</span>
            <span>Cek data</span>
        </div>
        <div class="ie-step-item" data-step="3">
            <span class="ie-step-num">3</span>
            <span>Konfirmasi</span>
        </div>
    </div>

    <form id="ieImportForm" action="{{ route('admin.dashboard.import') }}" method="POST" enctype="multipart/form-data">
        @csrf

        @if(! $isManagerReadOnly)
            {{-- Langkah 1: Unggah File --}}
            <div id="ieStepPanel-1">
                <p style="font-size:13px;color:#334155;margin:0 0 10px 0;">
                    Pilih file spreadsheet <strong>(.csv atau .xlsx)</strong> data pengeluaran, penjualan, arus kas, atau data pelanggan.
                </p>
                <div style="margin-bottom:12px;">
                    <label style="font-size:12px;font-weight:600;color:#334155;margin-bottom:4px;display:block;">
                        Mode Pembacaan Excel:
                    </label>
                    <select name="import_type" id="ieImportType" class="form-control" style="max-width:440px;height:36px;font-size:12.5px;padding:6px 10px;border-radius:8px;border:1px solid #cbd5e1;">
                        <option value="auto" selected>Otomatis (Deteksi Cerdas: Pengeluaran &amp; Pemasukan)</option>
                        <option value="expenses">Khusus Pengeluaran (Semua data masuk ke Pengeluaran)</option>
                        <option value="sales">Khusus Penjualan / Pemasukan (Semua data masuk ke Pesanan)</option>
                        <option value="customers">Data Master Pelanggan</option>
                    </select>
                    <div style="font-size:11.5px;color:#64748b;margin-top:4px;">
                        Sistem otomatis mendeteksi apakah data Excel berupa pengeluaran atau pemasukan. Data pengeluaran otomatis masuk ke modul Pengeluaran (Kas Harian).
                    </div>
                </div>
                <div style="margin-bottom:12px;">
                    <input type="file"
                           id="ieSpreadsheetFile"
                           name="spreadsheet_file"
                           accept=".csv,.txt,.xlsx"
                           class="form-control"
                           style="max-width:440px;padding:7px 10px;"
                           onchange="handleImportFileSelected()">
                </div>
                <div id="ieStepError" style="display:none;color:#dc2626;font-size:12px;margin-bottom:10px;"></div>
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                    <button type="button" id="iePreviewBtn" class="ie-primary-btn" onclick="previewImportCsv()">Lanjut</button>
                </div>
            </div>

            {{-- Langkah 2: Cek Data --}}
            <div id="ieStepPanel-2" style="display:none;">
                <div id="iePreviewSummary" style="font-size:12.5px;color:#0f172a;margin-bottom:10px;"></div>
                <div class="table-responsive" style="margin-bottom:14px;border:1px solid #eef2f6;border-radius:8px;">
                    <table class="admin-table" style="font-size:12px;">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Jenis</th>
                                <th>Pelanggan / Keterangan</th>
                                <th>Isi Ulang</th>
                                <th>Kemasan</th>
                                <th>Total</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody id="iePreviewBody"></tbody>
                    </table>
                </div>
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                    <button type="button" class="dash-action-btn" onclick="setImportStep(1)">Kembali</button>
                    <button type="button" class="ie-primary-btn" onclick="setImportStep(3)">Lanjut</button>
                </div>
            </div>

            {{-- Langkah 3: Konfirmasi --}}
            <div id="ieStepPanel-3" style="display:none;">
                <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:12px 14px;margin-bottom:14px;">
                    <div style="font-size:13px;font-weight:600;color:#0f172a;margin-bottom:4px;">Siap Memasukkan Data ke TOYA+ &amp; Laporan</div>
                    <div id="ieConfirmSummary" style="font-size:12.5px;color:#475569;"></div>
                </div>
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                    <button type="button" class="dash-action-btn" onclick="setImportStep(2)">Kembali</button>
                    <button type="submit" class="ie-primary-btn">Konfirmasi &amp; Impor</button>
                </div>
            </div>
        @else
            <div style="font-size:12.5px;color:#64748b;">
                Mode Manager (Read-Only): hanya Admin atau Owner yang dapat mengimpor data baru.
            </div>
        @endif
    </form>
</div>

{{-- Baris Bawah 2 Kolom: Ekspor data & Riwayat impor --}}
<div class="ie-bottom-grid">
    {{-- Kiri: Ekspor data --}}
    <div class="dash-card" style="margin-bottom:0;display:flex;flex-direction:column;">
        <h2 class="dash-card-title" style="margin-bottom:14px;">Ekspor data</h2>

        <form id="dashExportDataForm"
              method="GET"
              action="{{ route('admin.reports.export') }}"
              data-no-loading
              onsubmit="return handleExportDataSubmit()"
              style="display:flex;flex-direction:column;gap:10px;flex:1;">
            <input type="hidden" name="export_type" id="ieHiddenExportType" value="sales">
            <input type="hidden" name="format" id="ieHiddenFormat" value="xlsx">
            <input type="hidden" name="scope" id="ieHiddenScope" value="all">
            <input type="hidden" name="month" id="ieHiddenMonth" value="">
            <input type="hidden" name="year" id="ieHiddenYear" value="all">
            <input type="hidden" name="date_from" id="ieHiddenDateFrom" value="all">
            <input type="hidden" name="date_to" id="ieHiddenDateTo" value="all">

            <select id="ieExportDataset" class="ie-select" onchange="syncExportDataForm()" aria-label="Pilih jenis data ekspor">
                <option value="sales" selected>Transaksi penjualan</option>
                <option value="cashflow">Semua transaksi (Pemasukan &amp; Pengeluaran)</option>
                <option value="expenses">Pengeluaran operasional</option>
                <option value="customers">Data pelanggan</option>
            </select>

            <select id="ieExportScope" class="ie-select" onchange="syncExportDataForm()" aria-label="Pilih cakupan periode ekspor">
                <option value="all" selected>Semua Data (Keseluruhan Riwayat)</option>
                <option value="year">Tahun Tertentu</option>
                <option value="month">Bulan Tertentu...</option>
            </select>

            <select id="ieExportMonth" class="ie-select" onchange="syncExportDataForm()" style="display:none;" aria-label="Pilih bulan ekspor">
                <option value="1">Januari</option>
                <option value="2">Februari</option>
                <option value="3">Maret</option>
                <option value="4">April</option>
                <option value="5">Mei</option>
                <option value="6">Juni</option>
                <option value="7">Juli</option>
                <option value="8">Agustus</option>
                <option value="9">September</option>
                <option value="10">Oktober</option>
                <option value="11" selected>November</option>
                <option value="12">Desember</option>
            </select>

            <select id="ieExportYear" class="ie-select" onchange="syncExportDataForm()" style="display:none;" aria-label="Pilih tahun ekspor">
                <option value="all" selected>Semua Tahun</option>
                @foreach($availableYears as $yr)
                    <option value="{{ $yr }}">
                        Tahun {{ $yr }}
                    </option>
                @endforeach
            </select>

            <select id="ieExportFormat" class="ie-select" onchange="syncExportDataForm()" aria-label="Format file ekspor">
                <option value="xlsx" selected>Excel (.xlsx — Data &amp; Laporan Pivot)</option>
                <option value="csv">Spreadsheet (.csv — Kompatibel Excel)</option>
            </select>

            <div style="margin-top:4px;">
                <button type="submit" class="ie-primary-btn">
                    Unduh
                </button>
            </div>
        </form>
    </div>

    {{-- Kanan: Riwayat impor --}}
    <div class="dash-card" style="margin-bottom:0;display:flex;flex-direction:column;">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:12px;">
            <div>
                <h2 class="dash-card-title" style="margin:0;">Riwayat impor</h2>
                <div style="font-size:11.5px;color:#64748b;margin-top:2px;">
                    {{ ($importHistories ?? collect())->count() }} file tersimpan &middot; Mode aman aktif
                </div>
            </div>
            @if(! $isManagerReadOnly && ($importHistories ?? collect())->isNotEmpty())
                <button type="button"
                        id="btnToggleImportManage"
                        class="dash-action-btn"
                        style="height:30px;padding:0 11px;font-size:12px;color:#475569;border-color:#cbd5e1;background:#ffffff;display:inline-flex;align-items:center;gap:5px;"
                        onclick="toggleImportManageMode()">
                    <svg id="iconImportLock" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                    </svg>
                    <span id="labelImportManage">Kelola data</span>
                </button>
            @endif
        </div>

        @if(! $isManagerReadOnly)
            <div id="importManageBanner" style="display:none;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;padding:9px 12px;margin-bottom:12px;border-radius:8px;background:#fef2f2;border:1px solid #fecaca;">
                <span style="font-size:12px;color:#991b1b;font-weight:500;">
                    Mode kelola aktif — berhati-hati saat menghapus data impor.
                </span>
                <button type="button"
                        style="height:28px;padding:0 10px;font-size:11.5px;font-weight:600;color:#b91c1c;background:#ffffff;border:1px solid #fca5a5;border-radius:6px;cursor:pointer;"
                        onclick="openResetDataModal()">
                    Reset data...
                </button>
            </div>
        @endif

        @if(($importHistories ?? collect())->isEmpty())
            <div class="empty-state-modern" style="flex:1;padding:24px 12px;">
                <div class="empty-state-text">Belum ada riwayat impor spreadsheet.</div>
            </div>
        @else
            <div class="table-responsive" style="max-height:360px;overflow-y:auto;border:1px solid #f1f5f9;border-radius:8px;">
                <table class="ie-history-table">
                    <thead style="position:sticky;top:0;background:#ffffff;z-index:2;box-shadow:0 1px 0 #eef2f6;">
                        <tr>
                            <th>File &amp; Jenis</th>
                            <th>Tanggal</th>
                            <th style="text-align:right;">Baris</th>
                            <th style="text-align:right;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($importHistories as $hist)
                            @php
                                $fnameLower = mb_strtolower((string) $hist['filename']);
                                if (str_contains($fnameLower, 'pengeluaran') || str_contains($fnameLower, 'biaya') || str_contains($fnameLower, 'expense')) {
                                    $typeBadge = ['label' => 'Pengeluaran', 'bg' => '#fff7ed', 'color' => '#c2410c'];
                                } elseif (str_contains($fnameLower, 'customer') || str_contains($fnameLower, 'pelanggan')) {
                                    $typeBadge = ['label' => 'Pelanggan', 'bg' => '#f5f3ff', 'color' => '#6d28d9'];
                                } else {
                                    $typeBadge = ['label' => 'Penjualan', 'bg' => '#eff6ff', 'color' => '#1d4ed8'];
                                }
                            @endphp
                            <tr>
                                <td>
                                    <div style="font-weight:600;color:#0f172a;font-size:12.5px;line-height:1.35;">
                                        {{ $hist['filename'] }}
                                    </div>
                                    <span style="display:inline-block;margin-top:3px;padding:1px 7px;border-radius:999px;font-size:10.5px;font-weight:600;background:{{ $typeBadge['bg'] }};color:{{ $typeBadge['color'] }};">
                                        {{ $typeBadge['label'] }}
                                    </span>
                                </td>
                                <td style="white-space:nowrap;color:#64748b;font-size:12px;">{{ $hist['date_label'] }}</td>
                                <td style="text-align:right;font-variant-numeric:tabular-nums;font-weight:700;color:#0f172a;">
                                    {{ number_format((int) $hist['rows'], 0, ',', '.') }}
                                </td>
                                <td style="text-align:right;white-space:nowrap;">
                                    <span class="ie-status-safe" style="display:inline-flex;align-items:center;gap:4px;padding:2px 8px;border-radius:999px;font-size:11px;font-weight:600;background:#ecfdf5;color:#15803d;">
                                        Tersimpan
                                    </span>
                                    @if(! $isManagerReadOnly)
                                        <form id="deleteImportBatchForm-{{ $hist['id'] }}"
                                              method="POST"
                                              action="{{ route('admin.import-export.destroy-batch', $hist['id']) }}"
                                              class="ie-manage-action"
                                              style="display:none;margin:0;"
                                              data-no-loading>
                                            @csrf
                                            @method('DELETE')
                                            <button type="button"
                                                    title="Hapus data impor {{ $hist['filename'] }}"
                                                    style="display:inline-flex;align-items:center;gap:4px;background:#ffffff;color:#dc2626;border:1px solid #fecaca;padding:4px 9px;border-radius:6px;font-size:11.5px;font-weight:600;cursor:pointer;"
                                                    onclick="openConfirmModal(document.getElementById('deleteImportBatchForm-{{ $hist['id'] }}'), 'Hapus data impor {{ addslashes($hist['filename']) }}?', 'Semua transaksi dari {{ addslashes($hist['filename']) }} ({{ number_format((int) $hist['rows'], 0, ',', '.') }} baris) akan dihapus tanpa mengganggu file impor lainnya.')">
                                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <polyline points="3 6 5 6 21 6"></polyline>
                                                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                                </svg>
                                                <span>Hapus</span>
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

@if(! $isManagerReadOnly)
<div id="resetDataModal" class="modal-backdrop" style="display:none;" onclick="if (event.target === this) closeResetDataModal();">
    <div class="modal-card" style="max-width:480px;padding:22px;">
        <h3 class="modal-title" style="font-size:16px;">Reset Data Dashboard &amp; Laporan</h3>
        <p class="modal-message" style="margin-bottom:14px;">
            Pilih jenis data yang ingin dihapus. Akun admin, produk, wilayah layanan, dan pengaturan TOYA+ tetap aman.
        </p>

        <form method="POST" action="{{ route('admin.dashboard.reset-data') }}">
            @csrf

            <div style="display:flex;flex-direction:column;gap:10px;margin-bottom:16px;">
                <label style="display:flex;align-items:flex-start;gap:10px;padding:12px;border:1.5px solid #dbeafe;background:#f8fbff;border-radius:10px;cursor:pointer;">
                    <input type="radio" name="scope" value="imported" checked style="margin-top:3px;">
                    <span style="display:block;">
                        <strong style="display:block;font-size:13px;color:#0f172a;margin-bottom:2px;">
                            Hapus data hasil upload / impor spreadsheet saja
                        </strong>
                        <span style="display:block;font-size:11.5px;color:#1d6fe8;font-weight:600;margin-bottom:3px;">
                            {{ number_format($uploadedOrdersCount ?? 0, 0, ',', '.') }} pesanan impor &middot; {{ number_format($uploadedExpensesCount ?? 0, 0, ',', '.') }} pengeluaran impor
                        </span>
                        <span style="display:block;font-size:11.5px;color:#64748b;line-height:1.45;">
                            Menghapus data pesanan &amp; pengeluaran hasil unggahan file spreadsheet, pelanggan dari impor, serta membersihkan daftar riwayat impor.
                        </span>
                    </span>
                </label>

                <label style="display:flex;align-items:flex-start;gap:10px;padding:12px;border:1.5px solid #fecaca;background:#fff5f5;border-radius:10px;cursor:pointer;">
                    <input type="radio" name="scope" value="all" style="margin-top:3px;">
                    <span style="display:block;">
                        <strong style="display:block;font-size:13px;color:#991b1b;margin-bottom:2px;">
                            Hapus seluruh data transaksi &amp; pelanggan
                        </strong>
                        <span style="display:block;font-size:11.5px;color:#dc2626;font-weight:600;margin-bottom:3px;">
                            {{ number_format($totalOrdersCount ?? 0, 0, ',', '.') }} total pesanan &middot; {{ number_format($totalExpensesCount ?? 0, 0, ',', '.') }} total pengeluaran
                        </span>
                        <span style="display:block;font-size:11.5px;color:#7f1d1d;line-height:1.45;">
                            Mengosongkan seluruh data pesanan (termasuk input manual/website), pengeluaran, pelanggan, dan riwayat impor menjadi nol.
                        </span>
                    </span>
                </label>
            </div>

            <div style="margin-bottom:16px;padding:10px 12px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;">
                <label for="resetConfirmInput" style="display:block;font-size:12px;font-weight:600;color:#334155;margin-bottom:6px;">
                    Ketik <strong style="color:#dc2626;font-family:monospace;">RESET</strong> untuk mengonfirmasi penghapusan:
                </label>
                <input type="text"
                       id="resetConfirmInput"
                       autocomplete="off"
                       placeholder="Ketik RESET"
                       oninput="syncResetConfirmBtn()"
                       style="width:100%;height:36px;padding:0 10px;border:1px solid #cbd5e1;border-radius:7px;font-size:13px;font-weight:600;color:#0f172a;outline:none;box-sizing:border-box;">
            </div>

            <div class="modal-actions">
                <button type="button" class="btn btn-outline" onclick="closeResetDataModal()">Batal</button>
                <button type="submit" id="btnConfirmResetSubmit" class="btn btn-danger" disabled style="opacity:0.45;cursor:not-allowed;">Hapus Data Sekarang</button>
            </div>
        </form>
    </div>
</div>
@endif

<script>
    function setImportStep(step) {
        const errorBox = document.getElementById('ieStepError');
        if (errorBox) errorBox.style.display = 'none';

        for (let i = 1; i <= 3; i++) {
            const panel = document.getElementById('ieStepPanel-' + i);
            if (panel) panel.style.display = i === step ? 'block' : 'none';
        }

        document.querySelectorAll('#ieStepper .ie-step-item').forEach((item) => {
            const s = parseInt(item.getAttribute('data-step') || '1', 10);
            item.classList.remove('active', 'done');
            if (s === step) item.classList.add('active');
            else if (s < step) item.classList.add('done');
        });
    }

    function handleImportFileSelected() {
        const errorBox = document.getElementById('ieStepError');
        if (errorBox) errorBox.style.display = 'none';
    }

    function formatIdr(num) {
        return 'Rp ' + Math.round(Number(num || 0)).toLocaleString('id-ID');
    }

    function escapeHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    async function previewImportCsv() {
        const input = document.getElementById('ieSpreadsheetFile');
        const errorBox = document.getElementById('ieStepError');
        const previewBtn = document.getElementById('iePreviewBtn');
        if (!input || !input.files || input.files.length === 0) {
            if (errorBox) {
                errorBox.textContent = 'Pilih file spreadsheet (.csv atau .xlsx) terlebih dahulu sebelum melanjutkan.';
                errorBox.style.display = 'block';
            }
            return;
        }

        const file = input.files[0];
        if (errorBox) errorBox.style.display = 'none';
        if (previewBtn) {
            previewBtn.disabled = true;
            previewBtn.textContent = 'Membaca file...';
        }

        try {
            const formData = new FormData();
            formData.append('spreadsheet_file', file);
            formData.append('import_type', document.getElementById('ieImportType')?.value || 'auto');
            formData.append('_token', '{{ csrf_token() }}');

            const resp = await fetch('{{ route('admin.dashboard.import-preview') }}', {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: formData,
            });
            const data = await resp.json();

            if (!resp.ok || !data.ok) {
                if (errorBox) {
                    errorBox.textContent = data.message || 'Gagal membaca format spreadsheet. Pastikan file berisi kolom transaksi yang valid.';
                    errorBox.style.display = 'block';
                }
                return;
            }

            const summaryEl = document.getElementById('iePreviewSummary');
            if (summaryEl) {
                const detailParts = [];
                if (data.customer_count > 0) detailParts.push(data.customer_count + ' data pelanggan');
                if (data.income_count > 0) detailParts.push(data.income_count + ' pemasukan (' + formatIdr(data.estimated_income) + ')');
                if (data.expense_count > 0) detailParts.push(data.expense_count + ' pengeluaran (' + formatIdr(data.estimated_expense) + ')');
                if (data.total_gallons > 0) detailParts.push(data.total_gallons + ' galon');

                let html = 'File: <strong>' + escapeHtml(data.filename || file.name) + '</strong>'
                    + ' <span style="color:#64748b;">(' + escapeHtml(data.format_label || 'Spreadsheet') + ')</span><br>'
                    + '<span style="color:#059669;font-weight:600;">' + data.valid_rows + ' baris siap diimpor</span>'
                    + (detailParts.length > 0 ? ' · ' + escapeHtml(detailParts.join(' · ')) : '')
                    + (data.skipped_rows > 0 ? ' · <span style="color:#d97706;">' + data.skipped_rows + ' baris dilewati</span>' : '');

                if (data.columns_summary) {
                    html += '<div style="font-size:11.5px;color:#64748b;margin-top:4px;">Kolom terbaca: ' + escapeHtml(data.columns_summary) + '</div>';
                }
                if (Array.isArray(data.warnings) && data.warnings.length > 0) {
                    html += '<div style="font-size:11.5px;color:#b45309;margin-top:4px;">Catatan: ' + escapeHtml(data.warnings[0]) + '</div>';
                }
                summaryEl.innerHTML = html;
            }

            const tbody = document.getElementById('iePreviewBody');
            if (tbody) {
                tbody.innerHTML = (data.preview || []).map((r) => (
                    '<tr>'
                    + '<td style="white-space:nowrap;">' + escapeHtml(r.date) + '</td>'
                    + '<td><span class="badge ' + (r.kind === 'expense' ? 'badge-dibatalkan' : (r.kind === 'customer' ? 'badge-dikonfirmasi' : 'badge-selesai')) + '">' + escapeHtml(r.kind_label) + '</span></td>'
                    + '<td><strong>' + escapeHtml(r.customer) + '</strong>' + (r.order_number ? ' <span style="color:#64748b;font-size:11px;">(' + escapeHtml(r.order_number) + ')</span>' : '') + '</td>'
                    + '<td>' + Number(r.isi || 0) + '</td>'
                    + '<td>' + Number(r.baru || 0) + '</td>'
                    + '<td style="white-space:nowrap;font-weight:600;">' + escapeHtml(formatIdr(r.total)) + '</td>'
                    + '<td>' + escapeHtml(r.method + ' · ' + r.status) + '</td>'
                    + '</tr>'
                )).join('');
            }

            const confirmEl = document.getElementById('ieConfirmSummary');
            if (confirmEl) {
                confirmEl.innerHTML = 'File <strong>"' + escapeHtml(data.filename || file.name) + '"</strong> berisi <strong>' + data.valid_rows + '</strong> transaksi'
                    + (data.income_count > 0 ? ' (total pemasukan ' + escapeHtml(formatIdr(data.estimated_income)) + ')' : '')
                    + (data.expense_count > 0 ? ' dan ' + data.expense_count + ' pengeluaran (' + escapeHtml(formatIdr(data.estimated_expense)) + ')' : '')
                    + ' yang siap disimpan ke database dan masuk ke Dashboard &amp; Laporan TOYA+.';
            }

            setImportStep(2);
        } catch (err) {
            if (errorBox) {
                errorBox.textContent = 'Gagal memproses pratinjau file spreadsheet. Coba muat ulang halaman dan unggah kembali.';
                errorBox.style.display = 'block';
            }
        } finally {
            if (previewBtn) {
                previewBtn.disabled = false;
                previewBtn.textContent = 'Lanjut';
            }
        }
    }

    function syncExportDataForm() {
        const datasetEl = document.getElementById('ieExportDataset');
        const scopeEl = document.getElementById('ieExportScope');
        const monthEl = document.getElementById('ieExportMonth');
        const yearEl = document.getElementById('ieExportYear');
        const formatEl = document.getElementById('ieExportFormat');
        const form = document.getElementById('dashExportDataForm');
        const typeEl = document.getElementById('ieHiddenExportType');
        const formatHiddenEl = document.getElementById('ieHiddenFormat');
        const scopeHiddenEl = document.getElementById('ieHiddenScope');
        const monthHiddenEl = document.getElementById('ieHiddenMonth');
        const yearHiddenEl = document.getElementById('ieHiddenYear');
        const fromEl = document.getElementById('ieHiddenDateFrom');
        const toEl = document.getElementById('ieHiddenDateTo');
        if (!datasetEl || !yearEl || !form) return;

        const dataset = datasetEl.value;
        const scope = scopeEl ? scopeEl.value : 'all';
        const month = monthEl ? monthEl.value : '1';
        const year = yearEl.value;

        if (formatEl && formatHiddenEl) {
            formatHiddenEl.value = formatEl.value;
        }

        if (scopeEl && monthEl) {
            monthEl.style.display = scope === 'month' && dataset !== 'customers' ? 'block' : 'none';
            yearEl.style.display = scope === 'year' && dataset !== 'customers' ? 'block' : 'none';
        }

        if (dataset === 'customers') {
            if (scopeEl) scopeEl.disabled = true;
            if (monthEl) monthEl.disabled = true;
            yearEl.disabled = true;
            if (typeEl) typeEl.disabled = true;
            if (fromEl) fromEl.disabled = true;
            if (toEl) toEl.disabled = true;
            form.action = '{{ route('admin.customers.export') }}';
        } else {
            if (scopeEl) scopeEl.disabled = false;
            if (monthEl) monthEl.disabled = false;
            yearEl.disabled = false;
            if (typeEl) typeEl.disabled = false;
            if (fromEl) fromEl.disabled = false;
            if (toEl) toEl.disabled = false;
            form.action = '{{ route('admin.reports.export') }}';
            if (typeEl) typeEl.value = dataset;

            if (scopeHiddenEl) scopeHiddenEl.value = scope;
            if (monthHiddenEl) monthHiddenEl.value = scope === 'month' ? month : '';
            if (yearHiddenEl) yearHiddenEl.value = year;

            if (scope === 'all' || year === 'all') {
                if (fromEl) fromEl.value = 'all';
                if (toEl) toEl.value = 'all';
                if (yearHiddenEl && year === 'all') yearHiddenEl.value = 'all';
            } else if (scope === 'month') {
                const padMonth = String(month).padStart(2, '0');
                const lastDay = new Date(year, month, 0).getDate();
                if (fromEl) fromEl.value = year + '-' + padMonth + '-01';
                if (toEl) toEl.value = year + '-' + padMonth + '-' + String(lastDay).padStart(2, '0');
            } else {
                if (fromEl) fromEl.value = year + '-01-01';
                if (toEl) toEl.value = year + '-12-31';
            }
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        syncExportDataForm();
    });

    function handleExportDataSubmit() {
        syncExportDataForm();
        return true;
    }

    let importManageMode = false;

    function toggleImportManageMode() {
        importManageMode = !importManageMode;
        const banner = document.getElementById('importManageBanner');
        const btn = document.getElementById('btnToggleImportManage');
        const label = document.getElementById('labelImportManage');

        if (banner) {
            banner.style.display = importManageMode ? 'flex' : 'none';
        }
        if (label) {
            label.textContent = importManageMode ? 'Selesai' : 'Kelola data';
        }
        if (btn) {
            btn.style.background = importManageMode ? '#0f172a' : '#ffffff';
            btn.style.color = importManageMode ? '#ffffff' : '#475569';
            btn.style.borderColor = importManageMode ? '#0f172a' : '#cbd5e1';
        }

        document.querySelectorAll('.ie-status-safe').forEach((el) => {
            el.style.display = importManageMode ? 'none' : 'inline-flex';
        });
        document.querySelectorAll('.ie-manage-action').forEach((el) => {
            el.style.display = importManageMode ? 'inline-block' : 'none';
        });
    }

    function syncResetConfirmBtn() {
        const input = document.getElementById('resetConfirmInput');
        const btn = document.getElementById('btnConfirmResetSubmit');
        if (!input || !btn) return;
        const ok = input.value.trim().toUpperCase() === 'RESET';
        btn.disabled = !ok;
        btn.style.opacity = ok ? '1' : '0.45';
        btn.style.cursor = ok ? 'pointer' : 'not-allowed';
    }

    function openResetDataModal() {
        const modal = document.getElementById('resetDataModal');
        const input = document.getElementById('resetConfirmInput');
        if (input) {
            input.value = '';
        }
        syncResetConfirmBtn();
        if (modal) {
            modal.style.display = 'flex';
        }
    }

    function closeResetDataModal() {
        const modal = document.getElementById('resetDataModal');
        if (modal) {
            modal.style.display = 'none';
        }
    }
</script>
@endsection

