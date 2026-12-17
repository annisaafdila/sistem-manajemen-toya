@extends('admin.layout')

@section('title', 'Presensi Staff')

@section('content')
@php
    $authUser = auth()->user();
    $isManagerReadOnly = $authUser && method_exists($authUser, 'isManager') && $authUser->isManager();
    $isAdmin = $authUser && method_exists($authUser, 'isAdmin') && $authUser->isAdmin();
    $shortDays = [
        'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa',
        'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu',
    ];
    $shortMonths = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
        7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];

    // Siapkan data JSON riwayat tiap staff untuk Modal Riwayat Absensi (Mockup 1)
    $staffHistoriesJson = [];
    foreach ($staffSummaries as $name => $sum) {
        $p = $sum['personnel'];
        $rows = [];
        foreach ($sum['logs'] as $log) {
            $dt = $log->date ? \Illuminate\Support\Carbon::parse($log->date) : null;
            $rows[] = [
                'id' => $log->id,
                'date_text' => $dt ? $dt->day . ' ' . ($shortMonths[$dt->month] ?? $dt->format('M')) . ' ' . $dt->year : '-',
                'day_name' => $dt ? ($shortDays[$dt->format('l')] ?? '') : '',
                'check_in' => $log->check_in_at ? substr((string) $log->check_in_at, 0, 5) : '-',
                'check_out' => $log->check_out_at ? substr((string) $log->check_out_at, 0, 5) : '-',
                'duration' => $log->formattedDuration(),
                'in_photo' => $log->check_in_photo ? asset('storage/' . $log->check_in_photo) : null,
                'out_photo' => $log->check_out_photo ? asset('storage/' . $log->check_out_photo) : null,
                'in_map' => ($log->check_in_lat && $log->check_in_lng)
                    ? "https://www.google.com/maps?q={$log->check_in_lat},{$log->check_in_lng}"
                    : null,
                'out_map' => ($log->check_out_lat && $log->check_out_lng)
                    ? "https://www.google.com/maps?q={$log->check_out_lat},{$log->check_out_lng}"
                    : null,
                'status_label' => $log->statusLabel(),
                'badge_class' => $log->statusBadgeClass(),
                'notes' => $log->notes ?: ($log->location_name ?: '-'),
            ];
        }
        $staffHistoriesJson[$name] = [
            'name' => $p['name'],
            'code' => $p['code'],
            'role_title' => $p['role_title'],
            'initials' => strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $p['name']) ?: 'ST', 0, 2)),
            'total_work_label' => $sum['total_work_label'],
            'avg_hours_label' => $sum['avg_hours_label'],
            'present_days' => $sum['present_days'],
            'on_time_days' => $sum['on_time_days'],
            'late_count' => $sum['late_count'],
            'leave_days' => $sum['leave_days'],
            'alpa_days' => $sum['alpa_days'],
            'work_days_scheme' => $config['work_days'] === 7
                ? '7 Hari Kerja (Senin - Minggu)'
                : ($config['work_days'] === 5 ? '5 Hari Kerja (Senin - Jumat)' : '6 Hari Kerja (Senin - Sabtu)'),
            'rows' => $rows,
        ];
    }
@endphp

<style>
    .att-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        margin-bottom: 16px;
    }
    .att-header h1 {
        font-family: 'Plus Jakarta Sans', sans-serif;
        font-size: 21px;
        font-weight: 800;
        color: #0f172a;
        margin: 0;
    }
    .att-sub {
        font-size: 12.5px;
        color: #64748b;
        margin-top: 2px;
    }
    .att-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }
    .att-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        height: 36px;
        padding: 0 13px;
        border-radius: 8px;
        font-size: 12.5px;
        font-weight: 600;
        cursor: pointer;
        border: 1px solid transparent;
        text-decoration: none;
        white-space: nowrap;
        transition: opacity 0.15s;
    }
    .att-btn:hover { opacity: 0.92; }
    .att-btn-green { background: #16a34a; color: #ffffff; }
    .att-btn-emerald { background: #059669; color: #ffffff; }
    .att-btn-red { background: #dc2626; color: #ffffff; }
    .att-btn-blue { background: #0284c7; color: #ffffff; }
    .att-btn-outline { background: #ffffff; color: #334155; border-color: #cbd5e1; }
    .att-btn-outline:hover { background: #f8fafc; opacity: 1; }

    /* Kartu Presensi Mandiri (Selfie + GPS) */
    .clock-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 16px 20px;
        margin-bottom: 16px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        flex-wrap: wrap;
    }
    .clock-left {
        display: flex;
        align-items: center;
        gap: 14px;
    }
    .clock-avatar {
        width: 44px;
        height: 44px;
        border-radius: 50%;
        background: #dcfce7;
        color: #15803d;
        font-weight: 800;
        font-size: 15px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .clock-meta-title {
        font-size: 15px;
        font-weight: 700;
        color: #0f172a;
    }
    .clock-meta-sub {
        font-size: 12px;
        color: #64748b;
        margin-top: 2px;
    }
    .clock-right {
        display: flex;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }
    .clock-live-time {
        text-align: right;
    }
    .clock-time-val {
        font-family: 'Plus Jakarta Sans', sans-serif;
        font-size: 18px;
        font-weight: 800;
        color: #0f172a;
        font-variant-numeric: tabular-nums;
    }
    .clock-time-date {
        font-size: 11.5px;
        color: #64748b;
    }

    /* Filter Bar & Table Card (Mockup 2) */
    .att-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        overflow: clip;
        margin-bottom: 16px;
    }
    .att-toolbar {
        position: sticky;
        top: 0;
        z-index: 30;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
        padding: 12px 16px;
        background: rgba(255, 255, 255, 0.96);
        backdrop-filter: blur(6px);
        -webkit-backdrop-filter: blur(6px);
        border-bottom: 1px solid #e2e8f0;
    }
    .att-filter-group {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }
    .att-input, .att-select {
        height: 34px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        padding: 0 10px;
        font-size: 12.5px;
        color: #0f172a;
        background: #ffffff;
        outline: none;
    }
    .att-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
    }
    .att-table th {
        background: #f8fafc;
        padding: 11px 14px;
        font-size: 12px;
        font-weight: 600;
        color: #64748b;
        border-bottom: 1px solid #e2e8f0;
        text-align: left;
        white-space: nowrap;
    }
    .att-table td {
        padding: 13px 14px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
        color: #0f172a;
    }
    .att-table tr:last-child td { border-bottom: none; }
    .att-table tr:hover td { background: #fafcff; }

    /* Badges */
    .att-pill {
        display: inline-flex;
        align-items: center;
        padding: 3px 9px;
        border-radius: 999px;
        font-size: 11.5px;
        font-weight: 600;
        white-space: nowrap;
    }
    .badge-hadir { background: #dcfce7; color: #15803d; }
    .badge-terlambat { background: #fee2e2; color: #b91c1c; }
    .badge-izin { background: #dbeafe; color: #1d4ed8; }
    .badge-sakit { background: #fef3c7; color: #b45309; }
    .badge-libur { background: #fef3c7; color: #92400e; }
    .badge-alpa { background: #fee2e2; color: #991b1b; }
    .badge-belum { background: #f1f5f9; color: #475569; }
    .badge-durasi { background: #dcfce7; color: #15803d; padding: 3px 8px; border-radius: 6px; font-size: 11.5px; font-weight: 700; }

    /* Progress bar kehadiran (Mockup 2) */
    .rate-box { min-width: 130px; }
    .rate-top { display: flex; align-items: center; justify-content: space-between; font-size: 11.5px; margin-bottom: 4px; }
    .rate-pct { font-weight: 700; }
    .rate-sub { color: #64748b; }
    .rate-track { height: 5px; background: #e2e8f0; border-radius: 3px; overflow: hidden; }
    .rate-fill { height: 100%; border-radius: 3px; }

    /* KPI 6 Kolom (Mockup 1) */
    .hist-kpi-grid {
        display: grid;
        grid-template-columns: repeat(6, 1fr);
        gap: 10px;
        margin: 14px 0 18px 0;
    }
    @media (max-width: 960px) { .hist-kpi-grid { grid-template-columns: repeat(3, 1fr); } }
    @media (max-width: 560px) { .hist-kpi-grid { grid-template-columns: repeat(2, 1fr); } }
    .hist-kpi-box {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 10px 12px;
    }
    .hist-kpi-box.accent-green { border-left: 3px solid #16a34a; }
    .hist-kpi-lbl { font-size: 10.5px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.3px; }
    .hist-kpi-val { font-size: 16px; font-weight: 800; color: #0f172a; margin-top: 4px; }
    .hist-kpi-sub { font-size: 11px; color: #64748b; margin-top: 2px; }

    /* Thumbnail Selfie Bulat (Mockup 1) */
    .selfie-thumb {
        width: 34px;
        height: 34px;
        border-radius: 50%;
        object-fit: cover;
        cursor: pointer;
        border: 2px solid #16a34a;
        vertical-align: middle;
    }
    .selfie-thumb.out { border-color: #2563eb; }
    .gps-link {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: 11.5px;
        font-weight: 600;
        text-decoration: none;
    }
    .gps-link.in { color: #059669; }
    .gps-link.out { color: #2563eb; }
    .gps-link:hover { text-decoration: underline; }

    /* Modal Backdrop */
    .att-modal-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.55);
        backdrop-filter: blur(2px);
        display: none;
        align-items: center;
        justify-content: center;
        z-index: 1000;
        padding: 16px;
    }
    .att-modal-panel {
        background: #ffffff;
        border-radius: 14px;
        width: 100%;
        max-height: 92vh;
        overflow-y: auto;
        padding: 20px 22px;
        box-shadow: 0 24px 40px -12px rgba(15, 23, 42, 0.25);
    }
    .att-modal-head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 14px;
    }
    .att-modal-close {
        border: none;
        background: transparent;
        font-size: 22px;
        color: #94a3b8;
        cursor: pointer;
        line-height: 1;
    }
    .att-modal-close:hover { color: #0f172a; }

    /* Kamera Box */
    .cam-stage {
        position: relative;
        width: 100%;
        aspect-ratio: 4 / 3;
        background: #0f172a;
        border-radius: 10px;
        overflow: hidden;
        margin-bottom: 10px;
    }
    .cam-stage video, .cam-stage img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    .cam-stage video { transform: scaleX(-1); }
    .gps-status-box {
        padding: 10px 12px;
        border-radius: 8px;
        font-size: 12.5px;
        margin-bottom: 12px;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        color: #334155;
    }
    .gps-status-box.ok { background: #f0fdf4; border-color: #86efac; color: #166534; }
    .gps-status-box.err { background: #fef2f2; border-color: #fecaca; color: #991b1b; }

    .att-mob-toggle-btn,
    .att-mobile-detail-row {
        display: none;
    }
    @media (max-width: 768px) {
        .att-header {
            gap: 10px;
            margin-bottom: 12px;
        }
        .att-actions {
            width: 100%;
            gap: 6px;
        }
        .att-btn {
            height: 33px;
            padding: 0 10px;
            font-size: 11.5px;
        }
        .clock-card {
            padding: 12px 14px;
            gap: 10px;
        }
        .clock-right {
            width: 100%;
            justify-content: space-between;
        }
        .clock-live-time {
            text-align: left;
        }
        .att-toolbar {
            padding: 10px 12px;
            gap: 8px;
        }
        .att-filter-group {
            width: 100%;
            display: grid !important;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 6px !important;
        }
        .att-filter-group .att-input {
            grid-column: 1 / -1;
            min-width: 0 !important;
            width: 100%;
        }
        .att-filter-group .att-select {
            width: 100%;
            min-width: 0 !important;
            font-size: 12px;
        }
        .att-table-wrap {
            overflow-x: visible !important;
        }
        table.att-table {
            width: 100% !important;
            table-layout: fixed;
        }
        table.att-table th {
            padding: 8px 4px !important;
            font-size: 10.5px;
            white-space: normal !important;
            width: auto !important;
            min-width: 0 !important;
        }
        table.att-table tbody tr.att-data-row > td {
            padding: 9px 4px !important;
            font-size: 11.5px !important;
            white-space: normal !important;
            word-break: break-word;
            width: auto !important;
            min-width: 0 !important;
            vertical-align: middle;
        }

        /* Tabel Admin/Manager: tampil Staff, Hari Ini, Kehadiran, v */
        table.att-table-admin th:nth-child(4),
        table.att-table-admin tbody tr.att-data-row > td:nth-child(4) {
            display: none !important;
        }
        table.att-table-admin th:nth-child(5) { font-size: 0 !important; text-align: center !important; }
        table.att-table-admin th:nth-child(1),
        table.att-table-admin tbody tr.att-data-row > td:nth-child(1) { width: 32% !important; padding-left: 8px !important; }
        table.att-table-admin th:nth-child(2),
        table.att-table-admin tbody tr.att-data-row > td:nth-child(2) { width: 26% !important; }
        table.att-table-admin th:nth-child(3),
        table.att-table-admin tbody tr.att-data-row > td:nth-child(3) { width: 30% !important; }
        table.att-table-admin th:nth-child(5),
        table.att-table-admin tbody tr.att-data-row > td:nth-child(5) { width: 12% !important; text-align: center !important; }

        /* Tabel Riwayat Pribadi (Staff/Kasir): tampil Tanggal, Masuk, Pulang, Status, v */
        table.att-table-self th:nth-child(4),
        table.att-table-self th:nth-child(5),
        table.att-table-self th:nth-child(6),
        table.att-table-self th:nth-child(7),
        table.att-table-self tbody tr.att-data-row > td:nth-child(4),
        table.att-table-self tbody tr.att-data-row > td:nth-child(5),
        table.att-table-self tbody tr.att-data-row > td:nth-child(6),
        table.att-table-self tbody tr.att-data-row > td:nth-child(7) {
            display: none !important;
        }
        table.att-table-self th:nth-child(9) { font-size: 0 !important; text-align: center !important; }
        table.att-table-self th:nth-child(1),
        table.att-table-self tbody tr.att-data-row > td:nth-child(1) { width: 28% !important; padding-left: 8px !important; }
        table.att-table-self th:nth-child(2),
        table.att-table-self tbody tr.att-data-row > td:nth-child(2) { width: 18% !important; }
        table.att-table-self th:nth-child(3),
        table.att-table-self tbody tr.att-data-row > td:nth-child(3) { width: 18% !important; }
        table.att-table-self th:nth-child(8),
        table.att-table-self tbody tr.att-data-row > td:nth-child(8) { width: 24% !important; }
        table.att-table-self th:nth-child(9),
        table.att-table-self tbody tr.att-data-row > td:nth-child(9) { width: 12% !important; text-align: center !important; }

        .att-actions-desktop {
            display: none !important;
        }
        .att-mob-toggle-btn {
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
        .att-mob-toggle-btn svg {
            transition: transform 0.2s ease;
        }
        .att-mob-toggle-btn.is-open {
            background: #eff6ff;
            border-color: #93c5fd;
            color: #1d6fe8;
        }
        .att-mob-toggle-btn.is-open svg {
            transform: rotate(180deg);
        }
        .att-mobile-detail-row.is-open {
            display: table-row !important;
        }
        .att-mobile-detail-cell {
            background: #f8fafc;
            padding: 10px 12px !important;
            border-bottom: 1px solid #e2e8f0;
        }
        .att-mob-detail-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px 12px;
            margin-bottom: 10px;
            font-size: 11.5px;
        }
        .att-mob-detail-lbl {
            font-size: 10px;
            font-weight: 600;
            color: #64748b;
            margin-bottom: 2px;
        }
        .att-mob-detail-val {
            font-weight: 600;
            color: #0f172a;
            word-break: break-word;
        }
        .att-mob-detail-actions {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
            padding-top: 8px;
            border-top: 1px dashed #cbd5e1;
        }
    }
</style>

{{-- Header Halaman Ringkas --}}
<div class="att-header">
    <div>
        <h1>Presensi Staff</h1>
        <div class="att-sub">
            {{ $totalPersonnel }} staff aktif &middot; Jam kerja {{ $config['work_start'] }}–{{ $config['work_end'] }} WIB
        </div>
    </div>

    @if($isAdmin)
        <div class="att-actions">
            <button type="button" class="att-btn att-btn-outline" onclick="openSettingsModal()">
                Pengaturan
            </button>
            <a href="{{ route('admin.attendance.export', ['month' => $selectedMonth, 'year' => $selectedYear]) }}" class="att-btn att-btn-outline">
                Ekspor Excel
            </a>
            <form action="{{ route('admin.attendance.mark-absent') }}" method="POST" style="margin:0;" onsubmit="return confirm('Tandai semua staff aktif yang belum presensi hari ini sebagai Alpa?');">
                @csrf
                <button type="submit" class="att-btn att-btn-outline" style="color:#dc2626;border-color:#fecaca;">
                    Tandai Alpa
                </button>
            </form>
            <button type="button" class="att-btn att-btn-outline" style="color:#64748b;" onclick="openResetAttendanceModal()">
                Reset
            </button>
            <button type="button" class="att-btn att-btn-blue" onclick="openManualModal()">
                + Catat Presensi
            </button>
        </div>
    @elseif($isManagerReadOnly)
        <div class="att-actions">
            <a href="{{ route('admin.attendance.export', ['month' => $selectedMonth, 'year' => $selectedYear]) }}" class="att-btn att-btn-outline">
                Ekspor Excel
            </a>
        </div>
    @endif
</div>

{{-- Kartu Presensi Mandiri Ringkas --}}
@if(! $isManagerReadOnly && $authUser)
    @php
        $selfInitials = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $authUser->name) ?: 'ST', 0, 2));
        $hasCheckedIn = $selfTodayAttendance && $selfTodayAttendance->check_in_at;
        $hasCheckedOut = $selfTodayAttendance && $selfTodayAttendance->check_out_at;
    @endphp
    <div class="clock-card">
        <div class="clock-left">
            <div class="clock-avatar">{{ $selfInitials }}</div>
            <div>
                <div class="clock-meta-title">{{ $authUser->name }} <span style="font-weight:500;color:#64748b;font-size:12.5px;">&middot; {{ $authUser->roleLabel() }}</span></div>
                <div class="clock-meta-sub">
                    @if($hasCheckedIn && $hasCheckedOut)
                        Selesai: Masuk <strong>{{ substr((string) $selfTodayAttendance->check_in_at, 0, 5) }}</strong> &middot; Pulang <strong>{{ substr((string) $selfTodayAttendance->check_out_at, 0, 5) }}</strong>
                    @elseif($hasCheckedIn)
                        Masuk pukul <strong>{{ substr((string) $selfTodayAttendance->check_in_at, 0, 5) }} WIB</strong>
                        <span class="att-pill {{ $selfTodayAttendance->statusBadgeClass() }}" style="margin-left:4px;">{{ $selfTodayAttendance->statusLabel() }}</span>
                    @else
                        Belum absen hari ini
                    @endif
                </div>
            </div>
        </div>

        <div class="clock-right">
            <div class="clock-live-time">
                <div class="clock-time-val" id="liveClockWib">--:--:-- WIB</div>
                <div class="clock-time-date">{{ now()->locale('id')->translatedFormat('l, d M Y') }}</div>
            </div>

            @if(! $hasCheckedIn)
                <button type="button" class="att-btn att-btn-green" onclick="openCameraModal('in')">
                    Absen Masuk
                </button>
            @elseif(! $hasCheckedOut)
                <button type="button" class="att-btn att-btn-blue" onclick="openCameraModal('out')">
                    Absen Pulang
                </button>
            @else
                <span class="att-pill badge-hadir" style="padding:7px 12px;font-size:12.5px;">Selesai</span>
            @endif
        </div>
    </div>
@endif

@if($isAdminOrManager)
    {{-- ================================================================ --}}
    {{-- TAMPILAN ADMIN / MANAGER: DAFTAR REKAP STAFF RINGKAS             --}}
    {{-- ================================================================ --}}
    <div class="att-card">
        <div class="att-toolbar">
            <form action="{{ route('admin.attendance.index') }}" method="GET" class="att-filter-group" data-no-loading="true">
                <select name="month" class="att-select" onchange="this.form.submit()">
                    @foreach($monthNames as $mNum => $mLabel)
                        <option value="{{ $mNum }}" {{ $selectedMonth === $mNum ? 'selected' : '' }}>{{ $mLabel }}</option>
                    @endforeach
                </select>
                <select name="year" class="att-select" onchange="this.form.submit()">
                    @for($y = now()->year - 1; $y <= now()->year + 1; $y++)
                        <option value="{{ $y }}" {{ $selectedYear === $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
                <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama staff..." class="att-input" style="min-width:180px;">
                <button type="submit" class="att-btn att-btn-outline" style="height:34px;">Cari</button>
            </form>

            <div style="font-size:12px;color:#64748b;">
                Target bulan ini: <strong>{{ $workingDaysTarget }} hari kerja</strong>
            </div>
        </div>

        <div class="att-table-wrap" style="overflow-x:auto;">
            <table class="att-table att-table-admin">
                <thead>
                    <tr>
                        <th>Staff</th>
                        <th>Hari Ini</th>
                        <th>Kehadiran Bulan Ini</th>
                        <th>Jam Kerja</th>
                        <th style="text-align:right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($staffSummaries as $name => $sum)
                        @php
                            $p = $sum['personnel'];
                            $todayRec = $sum['today_record'];
                        @endphp
                        <tr class="att-data-row">
                            <td>
                                <div style="font-weight:700;color:#0f172a;">{{ $p['name'] }}</div>
                                <div style="font-size:11.5px;color:#64748b;">{{ $p['role_title'] }}</div>
                            </td>
                            <td>
                                @if(! $todayRec)
                                    <span class="att-pill badge-belum">Belum Absen</span>
                                @elseif($todayRec->status === 'hadir')
                                    <span class="att-pill {{ $todayRec->statusBadgeClass() }}">
                                        {{ $todayRec->check_out_at ? 'Selesai' : 'Masuk ' . substr((string) $todayRec->check_in_at, 0, 5) }}
                                    </span>
                                @else
                                    <span class="att-pill {{ $todayRec->statusBadgeClass() }}">{{ $todayRec->statusLabel() }}</span>
                                @endif
                            </td>
                            <td>
                                <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                                    <span style="font-weight:700;color:#0f172a;">{{ $sum['present_days'] }} / {{ $sum['working_days_target'] }} hari</span>
                                    @if($sum['late_count'] > 0)
                                        <span class="att-pill badge-terlambat" style="font-size:10.5px;padding:1px 7px;">{{ $sum['late_count'] }}x telat</span>
                                    @endif
                                </div>
                            </td>
                            <td style="color:#475569;font-size:12.5px;white-space:nowrap;">
                                {{ $sum['total_work_label'] !== '0j 0m' ? $sum['total_work_label'] : '-' }}
                            </td>
                            <td style="text-align:right;white-space:nowrap;">
                                <div class="att-actions-desktop" style="display:inline-flex;align-items:center;gap:6px;">
                                    <button type="button" class="att-btn att-btn-outline" style="height:31px;padding:0 10px;font-size:12px;" onclick="openHistoryModal({{ json_encode($p['name']) }})">
                                        Riwayat
                                    </button>
                                    @if($isAdmin)
                                        <button type="button" class="att-btn att-btn-outline" style="height:31px;padding:0 10px;font-size:12px;color:#1d6fe8;border-color:#bfdbfe;" onclick="openManualModal({{ json_encode($p['name']) }}, {{ json_encode($p['role_title']) }}, {{ json_encode($p['user_id']) }})">
                                            + Catat
                                        </button>
                                    @endif
                                </div>

                                <button type="button"
                                        class="att-mob-toggle-btn"
                                        onclick="toggleAttMobDetail('attAdminMobDetail-{{ $loop->index }}', this)"
                                        aria-expanded="false"
                                        aria-label="Lihat detail presensi"
                                        title="Lihat detail">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <polyline points="6 9 12 15 18 9"></polyline>
                                    </svg>
                                </button>
                            </td>
                        </tr>

                        <tr id="attAdminMobDetail-{{ $loop->index }}" class="att-mobile-detail-row">
                            <td colspan="5" class="att-mobile-detail-cell">
                                <div class="att-mob-detail-grid">
                                    <div>
                                        <div class="att-mob-detail-lbl">Total Jam Kerja</div>
                                        <div class="att-mob-detail-val">{{ $sum['total_work_label'] !== '0j 0m' ? $sum['total_work_label'] : '-' }}</div>
                                    </div>
                                    <div>
                                        <div class="att-mob-detail-lbl">Rata-rata / Hari</div>
                                        <div class="att-mob-detail-val">{{ $sum['avg_hours_label'] ?? '-' }}</div>
                                    </div>
                                </div>
                                <div class="att-mob-detail-actions">
                                    <button type="button" class="att-btn att-btn-outline" style="height:31px;padding:0 10px;font-size:12px;" onclick="openHistoryModal({{ json_encode($p['name']) }})">
                                        Riwayat
                                    </button>
                                    @if($isAdmin)
                                        <button type="button" class="att-btn att-btn-outline" style="height:31px;padding:0 10px;font-size:12px;color:#1d6fe8;border-color:#bfdbfe;" onclick="openManualModal({{ json_encode($p['name']) }}, {{ json_encode($p['role_title']) }}, {{ json_encode($p['user_id']) }})">
                                            + Catat Presensi
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="text-align:center;padding:32px;color:#94a3b8;">
                                Tidak ada data staff ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@else
    {{-- ======================================================================= --}}
    {{-- TAMPILAN KASIR & STAFF PENGANTAR: RIWAYAT PRIBADI (Sesuai Mockup 1)     --}}
    {{-- ======================================================================= --}}
    @if($selfSummary)
        <div class="hist-kpi-grid">
            <div class="hist-kpi-box accent-green">
                <div class="hist-kpi-lbl">Total Jam Kerja</div>
                <div class="hist-kpi-val">{{ $selfSummary['total_work_label'] }}</div>
                <div class="hist-kpi-sub">Rata-rata: {{ $selfSummary['avg_hours_label'] }}</div>
            </div>
            <div class="hist-kpi-box">
                <div class="hist-kpi-lbl">Hadir Bulan Ini</div>
                <div class="hist-kpi-val" style="color:#15803d;">{{ $selfSummary['present_days'] }} <span style="font-size:12px;font-weight:500;color:#64748b;">Hari</span></div>
            </div>
            <div class="hist-kpi-box">
                <div class="hist-kpi-lbl">Tepat Waktu</div>
                <div class="hist-kpi-val">{{ $selfSummary['on_time_days'] }} <span style="font-size:12px;font-weight:500;color:#64748b;">Hari</span></div>
            </div>
            <div class="hist-kpi-box">
                <div class="hist-kpi-lbl">Terlambat</div>
                <div class="hist-kpi-val" style="color:#dc2626;">{{ $selfSummary['late_count'] }} <span style="font-size:12px;font-weight:500;color:#64748b;">Kali</span></div>
            </div>
            <div class="hist-kpi-box">
                <div class="hist-kpi-lbl">Izin &amp; Cuti</div>
                <div class="hist-kpi-val" style="color:#2563eb;">{{ $selfSummary['leave_days'] }} <span style="font-size:12px;font-weight:500;color:#64748b;">Hari</span></div>
            </div>
            <div class="hist-kpi-box">
                <div class="hist-kpi-lbl">Alpa (Tanpa Ket.)</div>
                <div class="hist-kpi-val">{{ $selfSummary['alpa_days'] }} <span style="font-size:12px;font-weight:500;color:#64748b;">Hari</span></div>
            </div>
        </div>

        <div class="att-card">
            <div class="att-toolbar">
                <div style="font-weight:700;font-size:14px;color:#0f172a;">Riwayat Presensi Harian ({{ $monthNames[$selectedMonth] ?? '' }} {{ $selectedYear }})</div>
                <form action="{{ route('admin.attendance.index') }}" method="GET" class="att-filter-group" data-no-loading="true">
                    <select name="month" class="att-select" onchange="this.form.submit()">
                        @foreach($monthNames as $mNum => $mLabel)
                            <option value="{{ $mNum }}" {{ $selectedMonth === $mNum ? 'selected' : '' }}>{{ $mLabel }}</option>
                        @endforeach
                    </select>
                    <select name="year" class="att-select" onchange="this.form.submit()">
                        @for($y = now()->year - 1; $y <= now()->year + 1; $y++)
                            <option value="{{ $y }}" {{ $selectedYear === $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endfor
                    </select>
                </form>
            </div>
            <div class="att-table-wrap" style="overflow-x:auto;">
                <table class="att-table att-table-self">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Masuk</th>
                            <th>Pulang</th>
                            <th>Durasi Kerja</th>
                            <th>Selfie Masuk</th>
                            <th>Selfie Pulang</th>
                            <th>Lokasi GPS</th>
                            <th>Status</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($selfSummary['logs'] as $log)
                            @php $dt = $log->date ? \Illuminate\Support\Carbon::parse($log->date) : null; @endphp
                            <tr class="att-data-row">
                                <td>
                                    <div style="font-weight:600;">{{ $dt ? $dt->day . ' ' . ($shortMonths[$dt->month] ?? '') . ' ' . $dt->year : '-' }}</div>
                                    <div style="font-size:11px;color:#64748b;">{{ $dt ? ($shortDays[$dt->format('l')] ?? '') : '' }}</div>
                                </td>
                                <td style="font-weight:600;">{{ $log->check_in_at ? substr((string) $log->check_in_at, 0, 5) : '-' }}</td>
                                <td style="font-weight:600;">{{ $log->check_out_at ? substr((string) $log->check_out_at, 0, 5) : '-' }}</td>
                                <td>
                                    @if($log->formattedDuration() === 'Belum Clock Out')
                                        <span style="font-style:italic;color:#94a3b8;font-size:12px;">Belum Clock Out</span>
                                    @elseif($log->formattedDuration() !== '-')
                                        <span class="badge-durasi">{{ $log->formattedDuration() }}</span>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>
                                    @if($log->check_in_photo)
                                        <img src="{{ asset('storage/' . $log->check_in_photo) }}" class="selfie-thumb" alt="Selfie Masuk" onclick="openPhotoLightbox(this.src)">
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>
                                    @if($log->check_out_photo)
                                        <img src="{{ asset('storage/' . $log->check_out_photo) }}" class="selfie-thumb out" alt="Selfie Pulang" onclick="openPhotoLightbox(this.src)">
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>
                                    @if($log->check_in_lat && $log->check_in_lng)
                                        <div><a href="https://www.google.com/maps?q={{ $log->check_in_lat }},{{ $log->check_in_lng }}" target="_blank" class="gps-link in">Peta Masuk</a></div>
                                    @endif
                                    @if($log->check_out_lat && $log->check_out_lng)
                                        <div><a href="https://www.google.com/maps?q={{ $log->check_out_lat }},{{ $log->check_out_lng }}" target="_blank" class="gps-link out">Peta Pulang</a></div>
                                    @endif
                                    @if(! $log->check_in_lat && ! $log->check_out_lat)
                                        -
                                    @endif
                                </td>
                                <td><span class="att-pill {{ $log->statusBadgeClass() }}">{{ $log->statusLabel() }}</span></td>
                                <td style="font-size:12px;color:#475569;">
                                    <span class="att-actions-desktop">{{ $log->notes ?: ($log->location_name ?: '-') }}</span>
                                    <button type="button"
                                            class="att-mob-toggle-btn"
                                            onclick="toggleAttMobDetail('attSelfMobDetail-{{ $log->id }}', this)"
                                            aria-expanded="false"
                                            aria-label="Lihat detail presensi"
                                            title="Lihat detail">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <polyline points="6 9 12 15 18 9"></polyline>
                                        </svg>
                                    </button>
                                </td>
                            </tr>

                            <tr id="attSelfMobDetail-{{ $log->id }}" class="att-mobile-detail-row">
                                <td colspan="9" class="att-mobile-detail-cell">
                                    <div class="att-mob-detail-grid">
                                        <div>
                                            <div class="att-mob-detail-lbl">Durasi Kerja</div>
                                            <div class="att-mob-detail-val">{{ $log->formattedDuration() }}</div>
                                        </div>
                                        <div>
                                            <div class="att-mob-detail-lbl">Lokasi GPS</div>
                                            <div class="att-mob-detail-val">
                                                @if($log->check_in_lat && $log->check_in_lng)
                                                    <a href="https://www.google.com/maps?q={{ $log->check_in_lat }},{{ $log->check_in_lng }}" target="_blank" class="gps-link in">Peta Masuk</a>
                                                @endif
                                                @if($log->check_out_lat && $log->check_out_lng)
                                                    <a href="https://www.google.com/maps?q={{ $log->check_out_lat }},{{ $log->check_out_lng }}" target="_blank" class="gps-link out" style="margin-left:6px;">Peta Pulang</a>
                                                @endif
                                                @if(! $log->check_in_lat && ! $log->check_out_lat)
                                                    -
                                                @endif
                                            </div>
                                        </div>
                                        @if($log->check_in_photo || $log->check_out_photo)
                                            <div style="grid-column:1 / -1;">
                                                <div class="att-mob-detail-lbl">Foto Selfie</div>
                                                <div style="display:flex;gap:8px;align-items:center;margin-top:4px;">
                                                    @if($log->check_in_photo)
                                                        <img src="{{ asset('storage/' . $log->check_in_photo) }}" class="selfie-thumb" alt="Selfie Masuk" onclick="openPhotoLightbox(this.src)">
                                                    @endif
                                                    @if($log->check_out_photo)
                                                        <img src="{{ asset('storage/' . $log->check_out_photo) }}" class="selfie-thumb out" alt="Selfie Pulang" onclick="openPhotoLightbox(this.src)">
                                                    @endif
                                                </div>
                                            </div>
                                        @endif
                                        <div style="grid-column:1 / -1;">
                                            <div class="att-mob-detail-lbl">Keterangan</div>
                                            <div class="att-mob-detail-val" style="font-weight:500;color:#475569;">{{ $log->notes ?: ($log->location_name ?: '-') }}</div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" style="text-align:center;padding:28px;color:#94a3b8;">Belum ada riwayat presensi pada bulan ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endif

{{-- ================================================================ --}}
{{-- MODAL 1: PRESENSI KAMERA LANGSUNG + GPS GEOFENCING               --}}
{{-- ================================================================ --}}
@if(! $isManagerReadOnly)
<div id="cameraClockModal" class="att-modal-backdrop">
    <div class="att-modal-panel" style="max-width:460px;">
        <div class="att-modal-head">
            <div>
                <h3 id="camModalTitle" style="margin:0;font-size:16px;font-weight:700;color:#0f172a;">Absen Masuk (Selfie + GPS)</h3>
                <div style="font-size:12px;color:#64748b;margin-top:2px;">Wajib kamera langsung di lokasi {{ $config['depot_name'] }} (radius maks. {{ $config['radius_meters'] }}m)</div>
            </div>
            <button type="button" class="att-modal-close" onclick="closeCameraModal()">&times;</button>
        </div>

        <div id="gpsStatusBox" class="gps-status-box">
            Mendeteksi lokasi GPS Anda...
        </div>

        <div class="cam-stage">
            <video id="cameraVideo" autoplay playsinline muted></video>
            <img id="cameraPreview" src="" alt="Preview Selfie" style="display:none;">
            <canvas id="cameraCanvas" style="display:none;"></canvas>
        </div>

        <div style="display:flex;gap:8px;margin-bottom:12px;">
            <button type="button" id="btnCapturePhoto" class="att-btn att-btn-blue" style="flex:1;justify-content:center;" onclick="captureSelfie()">
                Ambil Foto Selfie
            </button>
            <button type="button" id="btnRetakePhoto" class="att-btn att-btn-outline" style="flex:1;justify-content:center;display:none;" onclick="retakeSelfie()">
                Ambil Ulang
            </button>
            <button type="button" class="att-btn att-btn-outline" onclick="detectGpsLocation()">
                Refresh GPS
            </button>
        </div>

        <form id="clockActionForm" action="{{ route('admin.attendance.clock') }}" method="POST">
            @csrf
            <input type="hidden" name="action" id="clockActionInput" value="in">
            <input type="hidden" name="latitude" id="clockLatInput">
            <input type="hidden" name="longitude" id="clockLngInput">
            <input type="hidden" name="photo_data" id="clockPhotoInput">

            <div class="form-group" style="margin-bottom:14px;">
                <label class="form-label" for="clockNotes" style="font-size:12px;font-weight:600;">Catatan (Opsional)</label>
                <input type="text" id="clockNotes" name="notes" class="form-control" placeholder="Contoh: Shift pagi / siap antar">
            </div>

            <div style="display:flex;justify-content:flex-end;gap:8px;">
                <button type="button" class="att-btn att-btn-outline" onclick="closeCameraModal()">Batal</button>
                <button type="submit" id="btnSubmitClock" class="att-btn att-btn-green" disabled style="opacity:0.5;cursor:not-allowed;">
                    Kirim Presensi
                </button>
            </div>
        </form>
    </div>
</div>
@endif

{{-- ================================================================ --}}
{{-- MODAL 2: RIWAYAT ABSENSI DETAIL STAFF (Sesuai Mockup 1)          --}}
{{-- ================================================================ --}}
<div id="historyModal" class="att-modal-backdrop">
    <div class="att-modal-panel" style="max-width:960px;">
        <div class="att-modal-head">
            <div>
                <h3 id="histModalTitle" style="margin:0;font-size:17px;font-weight:800;color:#0f172a;">Riwayat Absensi</h3>
                <div id="histModalSub" style="font-size:12px;color:#64748b;margin-top:2px;">-</div>
            </div>
            <button type="button" class="att-modal-close" onclick="closeHistoryModal()">&times;</button>
        </div>

        <div style="border:1px solid #e2e8f0;border-radius:12px;padding:14px 16px;background:#fafcff;">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
                <div style="display:flex;align-items:center;gap:12px;">
                    <div id="histAvatar" class="clock-avatar">ST</div>
                    <div>
                        <div id="histStaffName" style="font-size:15px;font-weight:700;color:#0f172a;">-</div>
                        <div id="histStaffRole" style="font-size:12px;color:#64748b;">-</div>
                    </div>
                </div>
                <div style="display:flex;flex-direction:column;align-items:flex-end;gap:4px;">
                    <span class="att-pill badge-hadir">Status: Aktif</span>
                    <span id="histWorkScheme" class="att-pill" style="background:#f3e8ff;color:#7e22ce;">Skema: 6 Hari Kerja</span>
                </div>
            </div>

            <div class="hist-kpi-grid" style="margin-bottom:0;">
                <div class="hist-kpi-box accent-green">
                    <div class="hist-kpi-lbl">Total Jam Kerja</div>
                    <div id="histKpiWork" class="hist-kpi-val">0j 0m</div>
                    <div id="histKpiAvg" class="hist-kpi-sub">Rata-rata: 0j/hari</div>
                </div>
                <div class="hist-kpi-box">
                    <div class="hist-kpi-lbl">Hadir Bulan Ini</div>
                    <div id="histKpiPresent" class="hist-kpi-val" style="color:#15803d;">0 Hari</div>
                </div>
                <div class="hist-kpi-box">
                    <div class="hist-kpi-lbl">Tepat Waktu</div>
                    <div id="histKpiOnTime" class="hist-kpi-val">0 Hari</div>
                </div>
                <div class="hist-kpi-box">
                    <div class="hist-kpi-lbl">Terlambat</div>
                    <div id="histKpiLate" class="hist-kpi-val" style="color:#dc2626;">0 Kali</div>
                </div>
                <div class="hist-kpi-box">
                    <div class="hist-kpi-lbl">Izin &amp; Cuti</div>
                    <div id="histKpiLeave" class="hist-kpi-val" style="color:#2563eb;">0 Hari</div>
                </div>
                <div class="hist-kpi-box">
                    <div class="hist-kpi-lbl">Alpa (Tanpa Ket.)</div>
                    <div id="histKpiAlpa" class="hist-kpi-val">0 Hari</div>
                </div>
            </div>
        </div>

        <div style="display:flex;align-items:center;justify-content:space-between;margin:16px 0 8px 0;">
            <div style="font-size:14px;font-weight:700;color:#0f172a;">Riwayat Presensi Harian</div>
            <div id="histTotalCount" style="font-size:12px;color:#64748b;">Total: 0 Data</div>
        </div>

        <div class="att-card" style="margin-bottom:14px;">
            <div style="overflow-x:auto;">
                <table class="att-table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Masuk</th>
                            <th>Pulang</th>
                            <th>Durasi Kerja</th>
                            <th>Selfie Masuk</th>
                            <th>Selfie Pulang</th>
                            <th>Lokasi GPS</th>
                            <th>Status</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody id="histTableBody"></tbody>
                </table>
            </div>
        </div>

        <div style="display:flex;justify-content:flex-start;">
            <button type="button" class="att-btn att-btn-outline" onclick="closeHistoryModal()">Tutup</button>
        </div>
    </div>
</div>

{{-- ================================================================ --}}
{{-- MODAL 3: CATAT PRESENSI MANUAL (Izin / Sakit / Cuti / Manual)    --}}
{{-- ================================================================ --}}
@if($isAdmin)
<div id="manualModal" class="att-modal-backdrop">
    <div class="att-modal-panel" style="max-width:440px;">
        <div class="att-modal-head">
            <h3 style="margin:0;font-size:16px;font-weight:700;color:#0f172a;">Catat Presensi Manual</h3>
            <button type="button" class="att-modal-close" onclick="closeManualModal()">&times;</button>
        </div>

        <form action="{{ route('admin.attendance.store') }}" method="POST">
            @csrf
            <input type="hidden" name="user_id" id="manUserId">
            <input type="hidden" name="role_title" id="manRoleTitle" value="Staff">

            <div class="form-group" style="margin-bottom:10px;">
                <label class="form-label" style="font-size:12px;font-weight:600;">Nama Staff</label>
                <select name="staff_name" id="manStaffSelect" class="form-control" required onchange="syncManualRole(this)">
                    @foreach($personnelList as $p)
                        <option value="{{ $p['name'] }}" data-role="{{ $p['role_title'] }}" data-uid="{{ $p['user_id'] }}">{{ $p['name'] }} ({{ $p['role_title'] }})</option>
                    @endforeach
                </select>
            </div>

            <div class="form-group" style="margin-bottom:10px;">
                <label class="form-label" style="font-size:12px;font-weight:600;">Tanggal</label>
                <input type="date" name="date" class="form-control" required value="{{ now()->toDateString() }}">
            </div>

            <div class="form-group" style="margin-bottom:10px;">
                <label class="form-label" style="font-size:12px;font-weight:600;">Status Kehadiran</label>
                <select name="status" class="form-control" required>
                    <option value="hadir">Hadir</option>
                    <option value="izin">Izin</option>
                    <option value="sakit">Sakit</option>
                    <option value="libur">Cuti / Libur</option>
                    <option value="alpa">Alpa (Tanpa Keterangan)</option>
                </select>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:10px;">
                <div class="form-group">
                    <label class="form-label" style="font-size:12px;font-weight:600;">Jam Masuk</label>
                    <input type="time" name="check_in_at" class="form-control" value="{{ $config['work_start'] }}">
                </div>
                <div class="form-group">
                    <label class="form-label" style="font-size:12px;font-weight:600;">Jam Pulang</label>
                    <input type="time" name="check_out_at" class="form-control" value="{{ $config['work_end'] }}">
                </div>
            </div>

            <div class="form-group" style="margin-bottom:14px;">
                <label class="form-label" style="font-size:12px;font-weight:600;">Keterangan</label>
                <input type="text" name="notes" class="form-control" placeholder="Contoh: Pengajuan cuti disetujui / izin urusan keluarga">
            </div>

            <div style="display:flex;justify-content:flex-end;gap:8px;">
                <button type="button" class="att-btn att-btn-outline" onclick="closeManualModal()">Batal</button>
                <button type="submit" class="att-btn att-btn-emerald">Simpan Presensi</button>
            </div>
        </form>
    </div>
</div>

{{-- ================================================================ --}}
{{-- MODAL 4: PENGATURAN KETENTUAN PRESENSI                           --}}
{{-- ================================================================ --}}
<div id="settingsModal" class="att-modal-backdrop">
    <div class="att-modal-panel" style="max-width:480px;">
        <div class="att-modal-head">
            <div>
                <h3 style="margin:0;font-size:16px;font-weight:700;color:#0f172a;">Pengaturan Ketentuan Presensi</h3>
                <div style="font-size:12px;color:#64748b;margin-top:2px;">Atur jam kerja, toleransi terlambat, koordinat GPS &amp; radius depot.</div>
            </div>
            <button type="button" class="att-modal-close" onclick="closeSettingsModal()">&times;</button>
        </div>

        <form action="{{ route('admin.attendance.settings') }}" method="POST">
            @csrf

            <div class="form-group" style="margin-bottom:10px;">
                <label class="form-label" style="font-size:12px;font-weight:600;">Nama Lokasi Depot</label>
                <input type="text" name="depot_name" class="form-control" required value="{{ $config['depot_name'] }}">
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:10px;">
                <div class="form-group">
                    <label class="form-label" style="font-size:12px;font-weight:600;">Latitude Depot</label>
                    <input type="text" name="depot_lat" class="form-control" required value="{{ $config['depot_lat'] }}">
                </div>
                <div class="form-group">
                    <label class="form-label" style="font-size:12px;font-weight:600;">Longitude Depot</label>
                    <input type="text" name="depot_lng" class="form-control" required value="{{ $config['depot_lng'] }}">
                </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:10px;">
                <div class="form-group">
                    <label class="form-label" style="font-size:12px;font-weight:600;">Radius Maksimal (Meter)</label>
                    <input type="number" name="radius_meters" class="form-control" min="10" max="5000" required value="{{ $config['radius_meters'] }}">
                </div>
                <div class="form-group">
                    <label class="form-label" style="font-size:12px;font-weight:600;">Skema Hari Kerja</label>
                    <select name="work_days" class="form-control" required>
                        <option value="6" {{ $config['work_days'] === 6 ? 'selected' : '' }}>6 Hari Kerja (Senin - Sabtu)</option>
                        <option value="7" {{ $config['work_days'] === 7 ? 'selected' : '' }}>7 Hari Kerja (Setiap Hari)</option>
                        <option value="5" {{ $config['work_days'] === 5 ? 'selected' : '' }}>5 Hari Kerja (Senin - Jumat)</option>
                    </select>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px;margin-bottom:16px;">
                <div class="form-group">
                    <label class="form-label" style="font-size:12px;font-weight:600;">Jam Masuk</label>
                    <input type="time" name="work_start" class="form-control" required value="{{ $config['work_start'] }}">
                </div>
                <div class="form-group">
                    <label class="form-label" style="font-size:12px;font-weight:600;">Jam Pulang</label>
                    <input type="time" name="work_end" class="form-control" required value="{{ $config['work_end'] }}">
                </div>
                <div class="form-group">
                    <label class="form-label" style="font-size:12px;font-weight:600;">Toleransi (Mnt)</label>
                    <input type="number" name="late_tolerance" class="form-control" min="0" max="180" required value="{{ $config['late_tolerance'] }}">
                </div>
            </div>

            <div style="display:flex;justify-content:flex-end;gap:8px;">
                <button type="button" class="att-btn att-btn-outline" onclick="closeSettingsModal()">Batal</button>
                <button type="submit" class="att-btn att-btn-blue">Simpan Pengaturan</button>
            </div>
        </form>
    </div>
</div>
@endif

{{-- Lightbox Preview Selfie --}}
<div id="photoLightbox" class="att-modal-backdrop" onclick="this.style.display='none'">
    <img id="photoLightboxImg" src="" alt="Foto Selfie" style="max-width:92vw;max-height:88vh;border-radius:12px;box-shadow:0 20px 50px rgba(0,0,0,0.4);">
</div>

<script>
    const DEPOT_CONFIG = {
        name: @json($config['depot_name']),
        lat: {{ $config['depot_lat'] }},
        lng: {{ $config['depot_lng'] }},
        radius: {{ $config['radius_meters'] }}
    };
    const STAFF_HISTORIES = @json($staffHistoriesJson);

    let activeStream = null;
    let gpsIsValid = false;
    let photoIsCaptured = false;

    // Jam real-time WIB
    function updateLiveClock() {
        const el = document.getElementById('liveClockWib');
        if (!el) return;
        const now = new Date();
        const pad = n => String(n).padStart(2, '0');
        el.textContent = `${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())} WIB`;
    }
    updateLiveClock();
    setInterval(updateLiveClock, 1000);

    function haversineMeters(lat1, lng1, lat2, lng2) {
        const R = 6371000;
        const toRad = d => d * Math.PI / 180;
        const dLat = toRad(lat2 - lat1);
        const dLng = toRad(lng2 - lng1);
        const a = Math.sin(dLat / 2) ** 2 + Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLng / 2) ** 2;
        return Math.round(R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a)));
    }

    function updateSubmitState() {
        const btn = document.getElementById('btnSubmitClock');
        if (!btn) return;
        const ready = gpsIsValid && photoIsCaptured;
        btn.disabled = !ready;
        btn.style.opacity = ready ? '1' : '0.5';
        btn.style.cursor = ready ? 'pointer' : 'not-allowed';
    }

    async function openCameraModal(action) {
        document.getElementById('clockActionInput').value = action;
        document.getElementById('camModalTitle').textContent = action === 'in'
            ? 'Absen Masuk (Selfie + GPS)'
            : 'Absen Pulang (Selfie + GPS)';
        const btnSubmit = document.getElementById('btnSubmitClock');
        btnSubmit.textContent = action === 'in' ? 'Kirim Absen Masuk' : 'Kirim Absen Pulang';
        btnSubmit.className = 'att-btn ' + (action === 'in' ? 'att-btn-green' : 'att-btn-blue');

        gpsIsValid = false;
        photoIsCaptured = false;
        document.getElementById('clockPhotoInput').value = '';
        document.getElementById('cameraPreview').style.display = 'none';
        document.getElementById('cameraVideo').style.display = 'block';
        document.getElementById('btnCapturePhoto').style.display = 'inline-flex';
        document.getElementById('btnRetakePhoto').style.display = 'none';
        updateSubmitState();

        document.getElementById('cameraClockModal').style.display = 'flex';
        detectGpsLocation();
        await startCameraStream();
    }

    async function startCameraStream() {
        stopCameraStream();
        const video = document.getElementById('cameraVideo');
        try {
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                throw new Error('Browser tidak mendukung akses kamera langsung (pastikan membuka melalui HTTPS).');
            }
            activeStream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } },
                audio: false
            });
            video.srcObject = activeStream;
        } catch (err) {
            alert('Gagal membuka kamera: ' + err.message);
        }
    }

    function stopCameraStream() {
        if (activeStream) {
            activeStream.getTracks().forEach(t => t.stop());
            activeStream = null;
        }
    }

    function captureSelfie() {
        const video = document.getElementById('cameraVideo');
        const canvas = document.getElementById('cameraCanvas');
        const preview = document.getElementById('cameraPreview');
        if (!video.videoWidth) {
            alert('Kamera belum siap. Tunggu sebentar lalu coba lagi.');
            return;
        }
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        const ctx = canvas.getContext('2d');
        ctx.translate(canvas.width, 0);
        ctx.scale(-1, 1);
        ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

        const dataUrl = canvas.toDataURL('image/jpeg', 0.8);
        document.getElementById('clockPhotoInput').value = dataUrl;
        preview.src = dataUrl;
        preview.style.display = 'block';
        video.style.display = 'none';
        document.getElementById('btnCapturePhoto').style.display = 'none';
        document.getElementById('btnRetakePhoto').style.display = 'inline-flex';
        photoIsCaptured = true;
        updateSubmitState();
    }

    function retakeSelfie() {
        photoIsCaptured = false;
        document.getElementById('clockPhotoInput').value = '';
        document.getElementById('cameraPreview').style.display = 'none';
        document.getElementById('cameraVideo').style.display = 'block';
        document.getElementById('btnCapturePhoto').style.display = 'inline-flex';
        document.getElementById('btnRetakePhoto').style.display = 'none';
        updateSubmitState();
    }

    function detectGpsLocation() {
        const box = document.getElementById('gpsStatusBox');
        box.className = 'gps-status-box';
        box.textContent = 'Mendeteksi lokasi GPS Anda...';
        gpsIsValid = false;
        updateSubmitState();

        if (!navigator.geolocation) {
            box.className = 'gps-status-box err';
            box.textContent = 'Browser tidak mendukung GPS / Geolocation.';
            return;
        }

        navigator.geolocation.getCurrentPosition(
            (pos) => {
                const lat = pos.coords.latitude;
                const lng = pos.coords.longitude;
                const dist = haversineMeters(lat, lng, DEPOT_CONFIG.lat, DEPOT_CONFIG.lng);
                document.getElementById('clockLatInput').value = lat.toFixed(7);
                document.getElementById('clockLngInput').value = lng.toFixed(7);

                if (dist <= DEPOT_CONFIG.radius) {
                    gpsIsValid = true;
                    box.className = 'gps-status-box ok';
                    box.innerHTML = `<strong>Lokasi Valid:</strong> Jarak Anda <strong>${dist}m</strong> dari ${DEPOT_CONFIG.name} (maks. ${DEPOT_CONFIG.radius}m).`;
                } else {
                    gpsIsValid = false;
                    box.className = 'gps-status-box err';
                    box.innerHTML = `<strong>Di Luar Radius:</strong> Jarak Anda <strong>${dist}m</strong> dari ${DEPOT_CONFIG.name} (maks. ${DEPOT_CONFIG.radius}m). Mendekatlah ke depot lalu klik Refresh GPS.`;
                }
                updateSubmitState();
            },
            (err) => {
                gpsIsValid = false;
                box.className = 'gps-status-box err';
                box.textContent = 'Gagal membaca GPS (' + err.message + '). Pastikan izin lokasi & GPS aktif.';
                updateSubmitState();
            },
            { enableHighAccuracy: true, timeout: 12000, maximumAge: 0 }
        );
    }

    function closeCameraModal() {
        stopCameraStream();
        document.getElementById('cameraClockModal').style.display = 'none';
    }

    function openHistoryModal(staffName) {
        const data = STAFF_HISTORIES[staffName];
        if (!data) return;

        document.getElementById('histModalTitle').textContent = 'Riwayat Absensi: ' + data.name;
        document.getElementById('histModalSub').textContent = data.code + ' • ' + data.role_title;
        document.getElementById('histAvatar').textContent = data.initials;
        document.getElementById('histStaffName').textContent = data.name;
        document.getElementById('histStaffRole').textContent = data.code + ' • Peran: ' + data.role_title;
        document.getElementById('histWorkScheme').textContent = 'Skema: ' + data.work_days_scheme;

        document.getElementById('histKpiWork').textContent = data.total_work_label;
        document.getElementById('histKpiAvg').textContent = 'Rata-rata: ' + data.avg_hours_label;
        document.getElementById('histKpiPresent').textContent = data.present_days + ' Hari';
        document.getElementById('histKpiOnTime').textContent = data.on_time_days + ' Hari';
        document.getElementById('histKpiLate').textContent = data.late_count + ' Kali';
        document.getElementById('histKpiLeave').textContent = data.leave_days + ' Hari';
        document.getElementById('histKpiAlpa').textContent = data.alpa_days + ' Hari';
        document.getElementById('histTotalCount').textContent = 'Total: ' + data.rows.length + ' Data';

        const tbody = document.getElementById('histTableBody');
        tbody.innerHTML = '';
        if (data.rows.length === 0) {
            tbody.innerHTML = '<tr><td colspan="9" style="text-align:center;padding:24px;color:#94a3b8;">Belum ada data presensi pada bulan ini.</td></tr>';
        } else {
            data.rows.forEach(r => {
                const durHtml = r.duration === 'Belum Clock Out'
                    ? '<span style="font-style:italic;color:#94a3b8;font-size:12px;">Belum Clock Out</span>'
                    : (r.duration !== '-' ? `<span class="badge-durasi">${r.duration}</span>` : '-');
                const inImg = r.in_photo ? `<img src="${r.in_photo}" class="selfie-thumb" onclick="openPhotoLightbox('${r.in_photo}')">` : '-';
                const outImg = r.out_photo ? `<img src="${r.out_photo}" class="selfie-thumb out" onclick="openPhotoLightbox('${r.out_photo}')">` : '-';
                let gpsHtml = '';
                if (r.in_map) gpsHtml += `<div><a href="${r.in_map}" target="_blank" class="gps-link in">Peta Masuk</a></div>`;
                if (r.out_map) gpsHtml += `<div><a href="${r.out_map}" target="_blank" class="gps-link out">Peta Pulang</a></div>`;
                if (!gpsHtml) gpsHtml = '-';

                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td><div style="font-weight:600;">${r.date_text}</div><div style="font-size:11px;color:#64748b;">${r.day_name}</div></td>
                    <td style="font-weight:600;">${r.check_in}</td>
                    <td style="font-weight:600;">${r.check_out}</td>
                    <td>${durHtml}</td>
                    <td>${inImg}</td>
                    <td>${outImg}</td>
                    <td>${gpsHtml}</td>
                    <td><span class="att-pill ${r.badge_class}">${r.status_label}</span></td>
                    <td style="font-size:12px;color:#475569;">${r.notes}</td>
                `;
                tbody.appendChild(tr);
            });
        }

        document.getElementById('historyModal').style.display = 'flex';
    }

    function closeHistoryModal() {
        document.getElementById('historyModal').style.display = 'none';
    }

    function openManualModal(name, role, uid) {
        const modal = document.getElementById('manualModal');
        if (!modal) return;
        const sel = document.getElementById('manStaffSelect');
        if (name && sel) {
            sel.value = name;
            document.getElementById('manRoleTitle').value = role || 'Staff';
            document.getElementById('manUserId').value = uid || '';
        } else if (sel) {
            syncManualRole(sel);
        }
        modal.style.display = 'flex';
    }

    function syncManualRole(sel) {
        const opt = sel.options[sel.selectedIndex];
        if (!opt) return;
        document.getElementById('manRoleTitle').value = opt.dataset.role || 'Staff';
        document.getElementById('manUserId').value = opt.dataset.uid || '';
    }

    function closeManualModal() {
        const modal = document.getElementById('manualModal');
        if (modal) modal.style.display = 'none';
    }

    function openSettingsModal() {
        const modal = document.getElementById('settingsModal');
        if (modal) modal.style.display = 'flex';
    }

    function closeSettingsModal() {
        const modal = document.getElementById('settingsModal');
        if (modal) modal.style.display = 'none';
    }

    function syncResetAttendanceBtn() {
        const inp = document.getElementById('resetAttendanceConfirmInput');
        const btn = document.getElementById('btnSubmitResetAttendance');
        if (!inp || !btn) return;
        const ok = inp.value.trim().toUpperCase() === 'RESET';
        btn.disabled = !ok;
        btn.style.opacity = ok ? '1' : '0.45';
        btn.style.cursor = ok ? 'pointer' : 'not-allowed';
    }

    function openResetAttendanceModal() {
        const modal = document.getElementById('resetAttendanceModal');
        const inp = document.getElementById('resetAttendanceConfirmInput');
        if (inp) inp.value = '';
        syncResetAttendanceBtn();
        if (modal) modal.style.display = 'flex';
    }

    function closeResetAttendanceModal() {
        const modal = document.getElementById('resetAttendanceModal');
        if (modal) modal.style.display = 'none';
    }

    function openPhotoLightbox(src) {
        document.getElementById('photoLightboxImg').src = src;
        document.getElementById('photoLightbox').style.display = 'flex';
    }

    window.addEventListener('click', function(e) {
        if (e.target === document.getElementById('cameraClockModal')) closeCameraModal();
        if (e.target === document.getElementById('historyModal')) closeHistoryModal();
        if (e.target === document.getElementById('manualModal')) closeManualModal();
        if (e.target === document.getElementById('settingsModal')) closeSettingsModal();
        if (e.target === document.getElementById('resetAttendanceModal')) closeResetAttendanceModal();
    });
</script>

@if($isAdmin)
<div id="resetAttendanceModal" class="att-modal" style="display:none;">
    <div class="att-modal-box" style="max-width:440px;">
        <div class="att-modal-head">
            <h3 style="margin:0;font-size:15.5px;font-weight:700;color:#0f172a;">Reset Data Presensi</h3>
            <button type="button" class="att-modal-close" onclick="closeResetAttendanceModal()">&times;</button>
        </div>
        <form method="POST" action="{{ route('admin.attendance.reset') }}" style="padding:16px 20px 20px;">
            @csrf
            <input type="hidden" name="month" value="{{ $selectedMonth }}">
            <input type="hidden" name="year" value="{{ $selectedYear }}">

            <p style="font-size:12.5px;color:#64748b;margin:0 0 12px 0;">
                Pilih cakupan catatan presensi yang ingin dihapus. Data staff &amp; pengaturan tetap aman.
            </p>

            <div style="display:flex;flex-direction:column;gap:8px;margin-bottom:14px;">
                <label style="display:flex;align-items:flex-start;gap:8px;padding:10px 12px;border:1.5px solid #dbeafe;background:#f8fbff;border-radius:8px;cursor:pointer;">
                    <input type="radio" name="scope" value="today" style="margin-top:3px;">
                    <span>
                        <strong style="display:block;font-size:12.5px;color:#0f172a;">Presensi hari ini saja</strong>
                        <span style="display:block;font-size:11.5px;color:#64748b;">Menghapus catatan absen tanggal {{ now()->format('d/m/Y') }}.</span>
                    </span>
                </label>

                <label style="display:flex;align-items:flex-start;gap:8px;padding:10px 12px;border:1.5px solid #fde68a;background:#fffbeb;border-radius:8px;cursor:pointer;">
                    <input type="radio" name="scope" value="month" checked style="margin-top:3px;">
                    <span>
                        <strong style="display:block;font-size:12.5px;color:#92400e;">Presensi bulan {{ $monthNames[$selectedMonth] ?? $selectedMonth }} {{ $selectedYear }}</strong>
                        <span style="display:block;font-size:11.5px;color:#78350f;">Menghapus seluruh catatan absen pada bulan yang sedang dibuka.</span>
                    </span>
                </label>

                <label style="display:flex;align-items:flex-start;gap:8px;padding:10px 12px;border:1.5px solid #fecaca;background:#fff5f5;border-radius:8px;cursor:pointer;">
                    <input type="radio" name="scope" value="all" style="margin-top:3px;">
                    <span>
                        <strong style="display:block;font-size:12.5px;color:#991b1b;">Semua riwayat presensi</strong>
                        <span style="display:block;font-size:11.5px;color:#7f1d1d;">Mengosongkan seluruh catatan presensi semua bulan.</span>
                    </span>
                </label>
            </div>

            <div style="margin-bottom:14px;padding:10px 12px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;">
                <label for="resetAttendanceConfirmInput" style="display:block;font-size:12px;font-weight:600;color:#334155;margin-bottom:6px;">
                    Ketik <strong style="color:#dc2626;font-family:monospace;">RESET</strong> untuk konfirmasi:
                </label>
                <input type="text"
                       id="resetAttendanceConfirmInput"
                       autocomplete="off"
                       placeholder="Ketik RESET"
                       oninput="syncResetAttendanceBtn()"
                       class="att-input"
                       style="width:100%;font-weight:600;box-sizing:border-box;">
            </div>

            <div style="display:flex;justify-content:flex-end;gap:8px;">
                <button type="button" class="att-btn att-btn-outline" onclick="closeResetAttendanceModal()">Batal</button>
                <button type="submit" id="btnSubmitResetAttendance" class="att-btn att-btn-red" disabled style="opacity:0.45;cursor:not-allowed;">Reset Sekarang</button>
            </div>
        </form>
    </div>
</div>
@endif
<script>
    function toggleAttMobDetail(rowId, btn) {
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
