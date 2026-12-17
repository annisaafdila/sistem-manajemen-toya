@extends('admin.layout')

@section('title', 'Logbook harian')

@section('content')
@php
    $isManagerReadOnly = auth()->user() && method_exists(auth()->user(), 'isManager') && auth()->user()->isManager();
@endphp

<style>
    .log-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        flex-wrap: wrap;
        margin-bottom: 16px;
    }
    .log-title {
        font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
        font-size: 24px;
        font-weight: 700;
        color: #0f172a;
        letter-spacing: -0.4px;
        margin: 0;
    }
    .log-subtitle {
        font-size: 13.5px;
        color: #64748b;
        margin-top: 4px;
    }
    .log-btn-export {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        height: 36px;
        padding: 0 18px;
        border-radius: 8px;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        color: #0f172a;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .log-btn-export:hover {
        background: #f8fafc;
        border-color: #94a3b8;
        color: #0f172a;
    }
    .log-help-banner {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 12px 18px;
        margin-bottom: 20px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.02);
    }
    .log-help-toggle {
        font-size: 13px;
        font-weight: 600;
        color: #0d6efd;
        text-decoration: none;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .log-help-toggle:hover {
        text-decoration: underline;
    }
    .log-help-content {
        margin-top: 10px;
        padding-top: 10px;
        border-top: 1px dashed #e2e8f0;
        font-size: 12.5px;
        color: #475569;
        line-height: 1.6;
    }
    .log-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 22px 24px;
        margin-bottom: 22px;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.02);
    }
    .log-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        margin-bottom: 16px;
    }
    .log-card-title {
        font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
        font-size: 16px;
        font-weight: 700;
        color: #0f172a;
        margin: 0;
    }
    .log-grid-3 {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 16px;
    }
    @media (max-width: 768px) {
        .log-grid-3 {
            grid-template-columns: 1fr;
        }
    }
    .log-field {
        display: flex;
        flex-direction: column;
    }
    .log-label {
        font-size: 13px;
        font-weight: 600;
        color: #334155;
        margin-bottom: 6px;
    }
    .log-input, .log-select, .log-textarea {
        width: 100%;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        padding: 8px 12px;
        font-family: inherit;
        font-size: 13.5px;
        color: #0f172a;
        background: #ffffff;
        box-sizing: border-box;
        transition: all 0.15s ease;
    }
    .log-input:focus, .log-select:focus, .log-textarea:focus {
        outline: none;
        border-color: #0d6efd;
        box-shadow: 0 0 0 3px rgba(13, 110, 253, 0.12);
    }
    .log-input[readonly] {
        background: #f8fafc;
        color: #334155;
        cursor: default;
    }
    .log-textarea {
        resize: vertical;
        min-height: 80px;
        line-height: 1.5;
    }
    .log-btn-primary {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        height: 38px;
        padding: 0 20px;
        border-radius: 8px;
        background: #0d6efd;
        color: #ffffff;
        font-size: 13.5px;
        font-weight: 600;
        border: none;
        cursor: pointer;
        transition: background 0.15s ease;
    }
    .log-btn-primary:hover {
        background: #0b5ed7;
    }
    .log-group-title {
        font-size: 12.5px;
        font-weight: 600;
        color: #64748b;
        padding: 6px 0 10px;
        border-bottom: 1px solid #f1f5f9;
        margin-bottom: 12px;
    }
    .log-entry-item {
        padding: 12px 0 14px;
        border-bottom: 1px solid #f1f5f9;
    }
    .log-entry-item:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }
    .log-entry-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 6px;
    }
    .log-entry-meta {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }
    .log-btn-del {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 28px;
        height: 28px;
        min-width: 28px;
        border-radius: 6px;
        background: #ffffff;
        border: 1px solid #fca5a5;
        color: #dc2626;
        cursor: pointer;
        transition: all 0.15s ease;
        padding: 0;
        box-sizing: border-box;
    }
    .log-btn-del:hover {
        background: #fef2f2;
        border-color: #f87171;
    }
    .log-entry-user {
        font-size: 14px;
        font-weight: 700;
        color: #0f172a;
    }
    .log-entry-badge {
        display: inline-flex;
        align-items: center;
        padding: 2px 10px;
        border-radius: 999px;
        background: #e0f2fe;
        color: #0284c7;
        font-size: 12px;
        font-weight: 600;
    }
    .log-entry-time {
        font-size: 12.5px;
        color: #64748b;
        font-variant-numeric: tabular-nums;
    }
    .log-entry-desc {
        font-size: 13.5px;
        color: #334155;
        line-height: 1.55;
    }
    .log-entry-obstacle {
        font-size: 12.5px;
        color: #b45309;
        background: #fef3c7;
        border-left: 3px solid #f59e0b;
        padding: 5px 10px;
        border-radius: 4px;
        margin-top: 8px;
    }
</style>

{{-- Header Halaman --}}
<div class="log-header">
    <div>
        <h1 class="log-title">Logbook harian</h1>
        <p class="log-subtitle">Tulis kegiatan kerja hari ini. (data contoh)</p>
    </div>

    <a href="{{ route('admin.logbook.export') }}" class="log-btn-export" title="Ekspor data logbook ke CSV">
        Ekspor
    </a>
</div>

{{-- Banner Bantuan --}}
<div class="log-help-banner">
    <div class="log-help-toggle" onclick="toggleLogHelp()">
        <span>Butuh bantuan? Tekan di sini</span>
        <svg id="logHelpArrow" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="transition:transform 0.15s ease;">
            <polyline points="6 9 12 15 18 9"></polyline>
        </svg>
    </div>
    <div id="logHelpContent" class="log-help-content" style="display:none;">
        <p style="margin:0 0 6px 0;"><strong>Panduan Logbook &amp; Riwayat Aktivitas Harian:</strong></p>
        <ul style="margin:0;padding-left:18px;">
            <li><strong>Catatan Logbook:</strong> Tuliskan setiap kegiatan kerja operasional harian seperti pengantaran galon, pengisian tangki mata air, kasir, atau servis alat depot.</li>
            <li><strong>Petugas:</strong> Masukkan nama petugas atau staff yang menjalankan tugas tersebut.</li>
            <li><strong>Kendala:</strong> Tuliskan jika terjadi hambatan lapangan (misal ban bocor, cuaca hujan lebat, jalan licin) agar dapat segera diketahui pemilik depot.</li>
            <li><strong>Filter Petugas:</strong> Gunakan dropdown di kartu riwayat untuk melihat riwayat aktivitas per karyawan.</li>
            <li><strong>Audit Trail Sistem:</strong> Riwayat aktivitas otomatis sistem (order, kasir, stok) dapat diakses melalui menu <strong>Pengaturan &gt; Aktivitas Sistem</strong>.</li>
        </ul>
    </div>
</div>

{{-- Kartu 1: Form Isi Logbook Hari Ini --}}
<div class="log-card">
    <h2 class="log-card-title">Isi logbook hari ini</h2>

    @if(! $isManagerReadOnly)
        <form action="{{ route('admin.activity.note') }}" method="POST" style="margin-top:16px;">
            @csrf

            <div class="log-grid-3">
                {{-- Tanggal --}}
                <div class="log-field">
                    <label class="log-label" for="logDate">Tanggal</label>
                    <input type="text"
                           id="logDate"
                           class="log-input"
                           value="{{ now()->locale('id')->isoFormat('dddd, D MMM Y') }}"
                           readonly>
                </div>

                {{-- Petugas --}}
                <div class="log-field">
                    <label class="log-label" for="logPetugas">Petugas</label>
                    <input type="text"
                           id="logPetugas"
                           name="user_name"
                           class="log-input"
                           value="{{ old('user_name', Auth::user()?->name ?? 'Dedi') }}"
                           required
                           placeholder="Dedi">
                </div>

                {{-- Kategori --}}
                <div class="log-field">
                    <label class="log-label" for="logKategori">Kategori</label>
                    <select id="logKategori" name="category" class="log-select" required>
                        <option value="Pengantaran galon" {{ old('category') === 'Pengantaran galon' ? 'selected' : '' }}>Pengantaran galon</option>
                        <option value="Isi ulang tangki" {{ old('category') === 'Isi ulang tangki' ? 'selected' : '' }}>Isi ulang tangki</option>
                        <option value="Perawatan alat" {{ old('category') === 'Perawatan alat' ? 'selected' : '' }}>Perawatan alat</option>
                        <option value="Operasional kasir" {{ old('category') === 'Operasional kasir' ? 'selected' : '' }}>Operasional kasir</option>
                        <option value="Pemeliharaan Mesin & Filter RO" {{ old('category') === 'Pemeliharaan Mesin & Filter RO' ? 'selected' : '' }}>Pemeliharaan Mesin &amp; Filter RO</option>
                        <option value="Lainnya" {{ old('category') === 'Lainnya' ? 'selected' : '' }}>Lainnya</option>
                    </select>
                </div>
            </div>

            {{-- Kegiatan Hari Ini --}}
            <div class="log-field" style="margin-top:14px;">
                <label class="log-label" for="logKegiatan">Kegiatan hari ini</label>
                <textarea id="logKegiatan"
                          name="description"
                          class="log-textarea"
                          rows="3"
                          required
                          placeholder="Antar 12 galon ke area Takokak, tangki diisi pukul 10.00">{{ old('description') }}</textarea>
            </div>

            {{-- Kendala (Boleh Kosong) --}}
            <div class="log-field" style="margin-top:14px;">
                <label class="log-label" for="logKendala">Kendala (boleh kosong)</label>
                <input type="text"
                       id="logKendala"
                       name="obstacle"
                       class="log-input"
                       value="{{ old('obstacle') }}"
                       placeholder="Jalan licin, antar terlambat">
            </div>

            <div style="margin-top:18px;">
                <button type="submit" class="log-btn-primary">
                    Simpan logbook
                </button>
            </div>
        </form>
    @else
        <p style="margin-top:12px;font-size:13px;color:#64748b;">
            Akun Anda dalam mode baca saja (Manager).
        </p>
    @endif
</div>

{{-- Kartu 2: Riwayat Logbook --}}
<div class="log-card">
    <div class="log-card-header">
        <h2 class="log-card-title">Riwayat logbook</h2>

        <form method="GET" action="{{ route('admin.logbook.index') }}" data-no-loading="true">
            <select name="filter_user" class="log-select" style="min-width:160px;height:34px;font-size:13px;" onchange="this.form.submit()">
                <option value="">Semua petugas</option>
                @foreach($staffUsers as $staffName)
                    <option value="{{ $staffName }}" {{ $selectedUser === $staffName ? 'selected' : '' }}>
                        {{ $staffName }}
                    </option>
                @endforeach
            </select>
        </form>
    </div>

    @if($logs->isEmpty())
        <div style="padding:28px 16px;text-align:center;color:#64748b;font-size:13.5px;">
            Belum ada catatan logbook. Silakan isi formulir di atas.
        </div>
    @else
        @php
            $groupedLogs = $logs->groupBy(function($item) {
                if ($item->created_at && $item->created_at->isToday()) {
                    return 'Hari ini';
                } elseif ($item->created_at && $item->created_at->isYesterday()) {
                    return 'Kemarin';
                }
                return $item->created_at ? $item->created_at->locale('id')->isoFormat('D MMMM Y') : 'Lainnya';
            });
        @endphp

        @foreach($groupedLogs as $dateGroup => $items)
            <div class="log-group-title">{{ $dateGroup }}</div>

            @foreach($items as $entry)
                <div class="log-entry-item">
                    <div class="log-entry-top">
                        <div class="log-entry-meta">
                            <span class="log-entry-user">{{ $entry->user_name ?: 'Petugas' }}</span>
                            <span class="log-entry-badge">{{ $entry->action ?: ($entry->target_ref ?: 'Logbook') }}</span>
                            <span class="log-entry-time">{{ $entry->created_at ? $entry->created_at->format('H.i') : '-' }}</span>
                        </div>

                        @if(! $isManagerReadOnly)
                            <form id="deleteLogbookForm-{{ $entry->id }}" action="{{ route('admin.logbook.destroy', $entry) }}" method="POST" style="margin:0;display:inline-block;">
                                @csrf
                                @method('DELETE')
                                <button type="button"
                                        class="log-btn-del"
                                        onclick="confirmDeleteLogbook({{ $entry->id }}, {{ json_encode(($entry->user_name ?: 'Petugas') . ': ' . ($entry->action ?: 'Logbook')) }})"
                                        title="Hapus Catatan Logbook"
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
                    <div class="log-entry-desc">
                        {{ $entry->description }}
                    </div>
                    @if($entry->obstacle)
                        <div class="log-entry-obstacle">
                            <strong>Kendala:</strong> {{ $entry->obstacle }}
                        </div>
                    @endif
                </div>
            @endforeach
        @endforeach

        @if(method_exists($logs, 'hasPages') && $logs->hasPages())
            <div style="margin-top:18px;">
                {{ $logs->links() }}
            </div>
        @endif
    @endif
</div>

<script>
    function toggleLogHelp() {
        const c = document.getElementById('logHelpContent');
        const arrow = document.getElementById('logHelpArrow');
        if (!c) return;
        const isHidden = c.style.display === 'none';
        c.style.display = isHidden ? 'block' : 'none';
        if (arrow) arrow.style.transform = isHidden ? 'rotate(180deg)' : 'rotate(0deg)';
    }

    function confirmDeleteLogbook(id, label) {
        if (confirm('Hapus catatan logbook "' + label + '"?')) {
            document.getElementById('deleteLogbookForm-' + id).submit();
        }
    }
</script>
@endsection
