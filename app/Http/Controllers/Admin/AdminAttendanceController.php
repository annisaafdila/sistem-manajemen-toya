<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Courier;
use App\Models\Setting;
use App\Models\StaffAttendance;
use App\Models\User;
use App\Support\AdminBootstrap;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminAttendanceController extends Controller
{
    /**
     * Halaman Utama Presensi Staff (Selfie Kamera + GPS Geofencing + Rekap Bulanan).
     */
    public function index(Request $request): View
    {
        AdminBootstrap::ensureCatalogAndSettings();

        $authUser = Auth::user();
        $isAdminOrManager = $authUser && ($authUser->isAdmin() || $authUser->isManager());
        $config = StaffAttendance::config();

        $selectedDate = $request->query('date', Carbon::today()->toDateString());
        try {
            $parsedDate = Carbon::parse($selectedDate);
        } catch (\Throwable) {
            $parsedDate = Carbon::today();
            $selectedDate = $parsedDate->toDateString();
        }

        $activeTab = $request->query('tab', 'harian');
        $search = trim((string) $request->query('q', ''));
        $selectedMonth = (int) $request->query('month', Carbon::today()->month);
        $selectedYear = (int) $request->query('year', Carbon::today()->year);
        if ($selectedMonth < 1 || $selectedMonth > 12) {
            $selectedMonth = Carbon::today()->month;
        }

        // 1. Daftar seluruh personel aktif (Admin, Kasir, Staff Pengantar / Kurir)
        $personnelList = $this->collectActivePersonnel();

        // 2. Data presensi pada tanggal terpilih & hari ini
        $todayStr = Carbon::today()->toDateString();
        $attendances = collect();
        $todayAttendances = collect();
        $monthAttendancesAll = collect();

        if (Schema::hasTable('staff_attendances')) {
            $attendances = StaffAttendance::whereDate('date', $selectedDate)
                ->get()
                ->keyBy('staff_name');

            $todayAttendances = StaffAttendance::whereDate('date', $todayStr)
                ->get()
                ->keyBy('staff_name');

            $monthAttendancesAll = StaffAttendance::whereYear('date', $selectedYear)
                ->whereMonth('date', $selectedMonth)
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->get();
        }

        // Tambahkan personel custom yang pernah tercatat
        foreach ($attendances as $name => $att) {
            if (! $personnelList->contains('name', $name)) {
                $personnelList->push([
                    'user_id' => $att->user_id,
                    'code' => 'STF-'.str_pad((string) ($personnelList->count() + 1), 3, '0', STR_PAD_LEFT),
                    'name' => $att->staff_name,
                    'role_title' => $att->role_title ?: 'Staff',
                    'type' => 'custom',
                ]);
            }
        }

        // Filter pencarian nama / peran
        if ($search !== '') {
            $personnelList = $personnelList->filter(function ($item) use ($search) {
                return str_contains(strtolower($item['name']), strtolower($search))
                    || str_contains(strtolower($item['role_title']), strtolower($search));
            })->values();
        }

        // 3. Presensi hari ini untuk pengguna yang sedang login
        $selfTodayAttendance = null;
        if ($authUser && Schema::hasTable('staff_attendances')) {
            $selfTodayAttendance = StaffAttendance::whereDate('date', $todayStr)
                ->where(function ($q) use ($authUser) {
                    $q->where('user_id', $authUser->id)
                        ->orWhere('staff_name', $authUser->name);
                })
                ->first();
        }

        // 4. Hitung statistik per personel untuk bulan terpilih (sesuai Mockup 1 & 2)
        $workingDaysTarget = StaffAttendance::workingDaysInMonth($selectedYear, $selectedMonth, $config['work_days']);
        $staffSummaries = [];

        foreach ($personnelList as $p) {
            $staffName = $p['name'];
            $userId = $p['user_id'];

            $logs = $monthAttendancesAll->filter(function (StaffAttendance $row) use ($staffName, $userId) {
                if ($userId && $row->user_id && (int) $row->user_id === (int) $userId) {
                    return true;
                }

                return strtolower(trim($row->staff_name)) === strtolower(trim($staffName));
            })->values();

            $presentDays = $logs->where('status', 'hadir')->count();
            $lateCount = $logs->where('status', 'hadir')->where('is_late', true)->count();
            $onTimeDays = max(0, $presentDays - $lateCount);
            $leaveDays = $logs->whereIn('status', ['izin', 'sakit', 'libur'])->count();
            $alpaDays = $logs->where('status', 'alpa')->count();

            $totalWorkMinutes = 0;
            foreach ($logs->where('status', 'hadir') as $row) {
                if ((int) $row->work_minutes > 0) {
                    $totalWorkMinutes += (int) $row->work_minutes;
                } elseif ($row->check_in_at && $row->check_out_at) {
                    try {
                        $in = Carbon::parse($row->check_in_at);
                        $out = Carbon::parse($row->check_out_at);
                        if ($out->gt($in)) {
                            $totalWorkMinutes += (int) $in->diffInMinutes($out);
                        }
                    } catch (\Throwable) {
                    }
                }
            }

            $totalHours = intdiv($totalWorkMinutes, 60);
            $remMins = $totalWorkMinutes % 60;
            $avgHours = $presentDays > 0 ? round(($totalWorkMinutes / 60) / $presentDays, 1) : 0;
            $attendanceRate = min(100, (int) round(($presentDays / max(1, $workingDaysTarget)) * 100));

            $todayRec = $todayAttendances->get($staffName);
            if (! $todayRec && $userId) {
                $todayRec = $todayAttendances->first(fn ($r) => (int) $r->user_id === (int) $userId);
            }

            $staffSummaries[$staffName] = [
                'personnel' => $p,
                'today_record' => $todayRec,
                'selected_date_record' => $attendances->get($staffName),
                'present_days' => $presentDays,
                'on_time_days' => $onTimeDays,
                'late_count' => $lateCount,
                'leave_days' => $leaveDays,
                'alpa_days' => $alpaDays,
                'total_work_minutes' => $totalWorkMinutes,
                'total_work_label' => "{$totalHours}j {$remMins}m",
                'avg_hours_label' => "{$avgHours}j/hari",
                'working_days_target' => $workingDaysTarget,
                'attendance_rate' => $attendanceRate,
                'logs' => $logs,
            ];
        }

        // Statistik pribadi untuk Kasir / Staff Pengantar
        $selfSummary = null;
        if ($authUser) {
            $selfSummary = $staffSummaries[$authUser->name] ?? null;
            if (! $selfSummary) {
                $selfLogs = $monthAttendancesAll->filter(
                    fn (StaffAttendance $row) => ($row->user_id && (int) $row->user_id === (int) $authUser->id)
                        || strtolower(trim($row->staff_name)) === strtolower(trim($authUser->name))
                )->values();

                $presentDays = $selfLogs->where('status', 'hadir')->count();
                $lateCount = $selfLogs->where('status', 'hadir')->where('is_late', true)->count();
                $totalWorkMinutes = (int) $selfLogs->where('status', 'hadir')->sum('work_minutes');
                $totalHours = intdiv($totalWorkMinutes, 60);
                $remMins = $totalWorkMinutes % 60;
                $avgHours = $presentDays > 0 ? round(($totalWorkMinutes / 60) / $presentDays, 1) : 0;

                $selfSummary = [
                    'personnel' => [
                        'user_id' => $authUser->id,
                        'code' => 'STF-'.str_pad((string) $authUser->id, 3, '0', STR_PAD_LEFT),
                        'name' => $authUser->name,
                        'role_title' => $authUser->roleLabel(),
                        'type' => 'user',
                    ],
                    'today_record' => $selfTodayAttendance,
                    'present_days' => $presentDays,
                    'on_time_days' => max(0, $presentDays - $lateCount),
                    'late_count' => $lateCount,
                    'leave_days' => $selfLogs->whereIn('status', ['izin', 'sakit', 'libur'])->count(),
                    'alpa_days' => $selfLogs->where('status', 'alpa')->count(),
                    'total_work_minutes' => $totalWorkMinutes,
                    'total_work_label' => "{$totalHours}j {$remMins}m",
                    'avg_hours_label' => "{$avgHours}j/hari",
                    'working_days_target' => $workingDaysTarget,
                    'attendance_rate' => min(100, (int) round(($presentDays / max(1, $workingDaysTarget)) * 100)),
                    'logs' => $selfLogs,
                ];
            }
        }

        // Hitung ringkasan harian untuk kompatibilitas
        $totalPersonnel = $personnelList->count();
        $countHadir = 0;
        $countIzin = 0;
        $countSakit = 0;
        $countLibur = 0;
        $countBelum = 0;

        foreach ($personnelList as $p) {
            $rec = $attendances->get($p['name']);
            if (! $rec) {
                $countBelum++;
            } elseif ($rec->status === 'hadir') {
                $countHadir++;
            } elseif ($rec->status === 'izin') {
                $countIzin++;
            } elseif ($rec->status === 'sakit') {
                $countSakit++;
            } elseif (in_array($rec->status, ['libur', 'alpa'], true)) {
                $countLibur++;
            }
        }

        $monthNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        return view('admin.attendance.index', [
            'config' => $config,
            'isAdminOrManager' => $isAdminOrManager,
            'selfTodayAttendance' => $selfTodayAttendance,
            'selfSummary' => $selfSummary,
            'staffSummaries' => $staffSummaries,
            'workingDaysTarget' => $workingDaysTarget,
            'selectedDate' => $selectedDate,
            'parsedDate' => $parsedDate,
            'activeTab' => $activeTab,
            'search' => $search,
            'personnelList' => $personnelList,
            'attendances' => $attendances,
            'totalPersonnel' => $totalPersonnel,
            'countHadir' => $countHadir,
            'countIzin' => $countIzin,
            'countSakit' => $countSakit,
            'countLibur' => $countLibur,
            'countBelum' => $countBelum,
            'selectedMonth' => $selectedMonth,
            'selectedYear' => $selectedYear,
            'monthNames' => $monthNames,
        ]);
    }

    /**
     * Presensi Mandiri Masuk / Pulang menggunakan Kamera Langsung (Selfie) + Validasi GPS Depot Air TOYA.
     */
    public function clockAction(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if (! $user) {
            return redirect()->route('admin.login');
        }

        if (method_exists($user, 'isManager') && $user->isManager()) {
            return back()->with('error', 'Akun Manager hanya memiliki akses baca saja.');
        }

        $data = $request->validate([
            'action' => ['required', Rule::in(['in', 'out'])],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'photo_data' => ['required', 'string', 'min:100'],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [
            'latitude.required' => 'Lokasi GPS wajib aktif untuk melakukan presensi.',
            'longitude.required' => 'Lokasi GPS wajib aktif untuk melakukan presensi.',
            'photo_data.required' => 'Foto selfie dari kamera langsung wajib diambil.',
        ]);

        $config = StaffAttendance::config();
        $lat = (float) $data['latitude'];
        $lng = (float) $data['longitude'];
        $distance = StaffAttendance::haversineDistance($lat, $lng, $config['depot_lat'], $config['depot_lng']);

        if ($distance > $config['radius_meters']) {
            return back()->with(
                'error',
                "Presensi ditolak: jarak Anda {$distance} meter dari {$config['depot_name']} (maksimal {$config['radius_meters']} meter). Pastikan Anda berada di lokasi depot dan GPS aktif."
            );
        }

        // Decode & simpan foto selfie kamera langsung
        $photoPath = $this->storeBase64Selfie($data['photo_data'], $data['action'], (int) $user->id);
        if (! $photoPath) {
            return back()->with('error', 'Foto selfie tidak valid. Silakan ambil ulang foto menggunakan kamera.');
        }

        $today = Carbon::today()->toDateString();
        $now = Carbon::now();
        $nowTime = $now->format('H:i:s');

        $existing = StaffAttendance::whereDate('date', $today)
            ->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                    ->orWhere('staff_name', $user->name);
            })
            ->first();

        if ($data['action'] === 'in') {
            if ($existing && $existing->check_in_at) {
                Storage::disk('public')->delete($photoPath);

                return back()->with('error', 'Anda sudah melakukan Absen Masuk hari ini pada pukul '.substr((string) $existing->check_in_at, 0, 5).' WIB.');
            }

            // Cek keterlambatan terhadap jam masuk + toleransi
            $workStart = Carbon::parse($today.' '.$config['work_start'].':00');
            $deadline = $workStart->copy()->addMinutes($config['late_tolerance']);
            $isLate = $now->gt($deadline);
            $lateMinutes = $isLate ? (int) $workStart->diffInMinutes($now) : 0;

            $roleTitle = match ($user->role) {
                'admin', 'owner' => 'Admin',
                'kasir' => 'Kasir',
                'staff' => 'Staff Pengantar',
                default => $user->roleLabel(),
            };

            $payload = [
                'user_id' => $user->id,
                'staff_name' => $user->name,
                'role_title' => $roleTitle,
                'date' => $today,
                'status' => 'hadir',
                'is_late' => $isLate,
                'late_minutes' => $lateMinutes,
                'check_in_at' => $nowTime,
                'check_in_photo' => $photoPath,
                'check_in_lat' => $lat,
                'check_in_lng' => $lng,
                'check_in_distance' => $distance,
                'location_name' => "Presensi di {$config['depot_name']}",
                'notes' => ($data['notes'] ?? null) ?: "Presensi di {$config['depot_name']}",
                'recorded_by' => $user->name,
            ];

            if ($existing) {
                $existing->update($payload);
            } else {
                StaffAttendance::create($payload);
            }

            $statusWord = $isLate ? "Terlambat {$lateMinutes} menit" : 'Tepat Waktu';
            ActivityLog::record(
                'presensi',
                'Absen Masuk (Selfie + GPS)',
                "{$user->name} ({$roleTitle}) absen masuk pukul {$now->format('H:i')} WIB ({$statusWord}, jarak {$distance}m dari {$config['depot_name']})."
            );

            return redirect()->route('admin.attendance.index')
                ->with('success', "Absen Masuk berhasil tercatat pukul {$now->format('H:i')} WIB ({$statusWord}, jarak {$distance}m).");
        }

        // Action === 'out' (Absen Pulang)
        if (! $existing || ! $existing->check_in_at) {
            Storage::disk('public')->delete($photoPath);

            return back()->with('error', 'Anda belum melakukan Absen Masuk hari ini.');
        }

        if ($existing->check_out_at) {
            Storage::disk('public')->delete($photoPath);

            return back()->with('error', 'Anda sudah melakukan Absen Pulang hari ini pada pukul '.substr((string) $existing->check_out_at, 0, 5).' WIB.');
        }

        $checkInCarbon = Carbon::parse($today.' '.$existing->check_in_at);
        $workMinutes = $now->gt($checkInCarbon) ? (int) $checkInCarbon->diffInMinutes($now) : 0;

        $existing->update([
            'check_out_at' => $nowTime,
            'check_out_photo' => $photoPath,
            'check_out_lat' => $lat,
            'check_out_lng' => $lng,
            'check_out_distance' => $distance,
            'work_minutes' => $workMinutes,
            'notes' => ($data['notes'] ?? null) ?: ($existing->notes ?: "Presensi di {$config['depot_name']}"),
        ]);

        $hours = intdiv($workMinutes, 60);
        $mins = $workMinutes % 60;

        ActivityLog::record(
            'presensi',
            'Absen Pulang (Selfie + GPS)',
            "{$user->name} absen pulang pukul {$now->format('H:i')} WIB (durasi kerja {$hours}j {$mins}m, jarak {$distance}m dari {$config['depot_name']})."
        );

        return redirect()->route('admin.attendance.index')
            ->with('success', "Absen Pulang berhasil tercatat pukul {$now->format('H:i')} WIB (Durasi kerja: {$hours}j {$mins}m).");
    }

    /**
     * Perbarui pengaturan ketentuan presensi (jam kerja, toleransi, koordinat, radius).
     */
    public function updateSettings(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if (! $user || ! $user->isAdmin()) {
            return back()->with('error', 'Hanya Admin / Owner yang dapat mengubah pengaturan presensi.');
        }

        $data = $request->validate([
            'depot_name' => ['required', 'string', 'max:100'],
            'depot_lat' => ['required', 'numeric', 'between:-90,90'],
            'depot_lng' => ['required', 'numeric', 'between:-180,180'],
            'radius_meters' => ['required', 'integer', 'min:10', 'max:5000'],
            'work_start' => ['required', 'date_format:H:i'],
            'work_end' => ['required', 'date_format:H:i'],
            'late_tolerance' => ['required', 'integer', 'min:0', 'max:180'],
            'work_days' => ['required', 'integer', Rule::in([5, 6, 7])],
        ]);

        Setting::setValue('attendance_depot_name', $data['depot_name'], 'attendance');
        Setting::setValue('attendance_depot_lat', (string) $data['depot_lat'], 'attendance');
        Setting::setValue('attendance_depot_lng', (string) $data['depot_lng'], 'attendance');
        Setting::setValue('attendance_radius_meters', (int) $data['radius_meters'], 'attendance');
        Setting::setValue('attendance_work_start', $data['work_start'], 'attendance');
        Setting::setValue('attendance_work_end', $data['work_end'], 'attendance');
        Setting::setValue('attendance_late_tolerance', (int) $data['late_tolerance'], 'attendance');
        Setting::setValue('attendance_work_days', (int) $data['work_days'], 'attendance');

        ActivityLog::record(
            'presensi',
            'Ubah Pengaturan Presensi',
            "Memperbarui ketentuan presensi: Jam {$data['work_start']}-{$data['work_end']} WIB, toleransi {$data['late_tolerance']} menit, radius {$data['radius_meters']}m, skema {$data['work_days']} hari kerja."
        );

        return redirect()->route('admin.attendance.index')
            ->with('success', 'Pengaturan ketentuan presensi berhasil disimpan.');
    }

    /**
     * Tandai semua staff aktif yang belum presensi hari ini sebagai Alpa.
     */
    public function markAbsentToday(): RedirectResponse
    {
        $user = Auth::user();
        if (! $user || ! $user->isAdmin()) {
            return back()->with('error', 'Hanya Admin / Owner yang dapat menandai alpa massal.');
        }

        $today = Carbon::today()->toDateString();
        $personnelList = $this->collectActivePersonnel();
        $markedCount = 0;

        foreach ($personnelList as $p) {
            $exists = StaffAttendance::whereDate('date', $today)
                ->where('staff_name', $p['name'])
                ->exists();

            if (! $exists) {
                StaffAttendance::create([
                    'user_id' => $p['user_id'],
                    'staff_name' => $p['name'],
                    'role_title' => $p['role_title'],
                    'date' => $today,
                    'status' => 'alpa',
                    'notes' => 'Ditandai Alpa (tanpa keterangan)',
                    'recorded_by' => $user->name,
                ]);
                $markedCount++;
            }
        }

        ActivityLog::record(
            'presensi',
            'Tandai Alpa Hari Ini',
            "Menandai {$markedCount} staff yang belum presensi hari ini sebagai Alpa oleh {$user->name}."
        );

        return redirect()->route('admin.attendance.index')
            ->with('success', $markedCount > 0
                ? "{$markedCount} staff yang belum presensi hari ini berhasil ditandai Alpa."
                : 'Semua staff sudah memiliki catatan presensi hari ini.');
    }

    /**
     * Unduh Rekap Presensi Bulanan (CSV kompatibel Microsoft Excel).
     */
    public function exportMonthly(Request $request): StreamedResponse
    {
        $month = (int) $request->query('month', Carbon::today()->month);
        $year = (int) $request->query('year', Carbon::today()->year);

        $rows = StaffAttendance::whereYear('date', $year)
            ->whereMonth('date', $month)
            ->orderByDesc('date')
            ->orderBy('staff_name')
            ->get();

        $filename = sprintf('rekap-presensi-toya-%04d-%02d.csv', $year, $month);

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM agar Excel membaca karakter dengan rapi
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'Tanggal',
                'Nama Staff',
                'Peran',
                'Jam Masuk',
                'Jam Pulang',
                'Durasi Kerja',
                'Status',
                'Jarak Masuk (m)',
                'Jarak Pulang (m)',
                'Keterangan',
            ]);

            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row->date ? $row->date->format('d/m/Y') : '-',
                    $row->staff_name,
                    $row->role_title,
                    $row->check_in_at ? substr((string) $row->check_in_at, 0, 5) : '-',
                    $row->check_out_at ? substr((string) $row->check_out_at, 0, 5) : '-',
                    $row->formattedDuration(),
                    $row->statusLabel(),
                    $row->check_in_distance !== null ? $row->check_in_distance : '-',
                    $row->check_out_distance !== null ? $row->check_out_distance : '-',
                    $row->notes ?: '-',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Catat status presensi cepat dengan satu tombol (Hadir, Izin, Sakit, Libur).
     */
    public function quickMark(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'staff_name' => ['required', 'string', 'max:100'],
            'role_title' => ['nullable', 'string', 'max:60'],
            'user_id' => ['nullable', 'integer'],
            'date' => ['required', 'date'],
            'status' => ['required', Rule::in(['hadir', 'izin', 'sakit', 'libur', 'alpa'])],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $adminName = Auth::user()?->name ?? 'Admin';
        $nowTime = Carbon::now()->format('H:i:s');
        $config = StaffAttendance::config();

        $existing = StaffAttendance::where('staff_name', $data['staff_name'])
            ->whereDate('date', $data['date'])
            ->first();

        $isLate = false;
        $lateMinutes = 0;
        if ($data['status'] === 'hadir') {
            $checkInTime = $existing?->check_in_at ?? $nowTime;
            $workStart = Carbon::parse($data['date'].' '.$config['work_start'].':00');
            $deadline = $workStart->copy()->addMinutes($config['late_tolerance']);
            $actualIn = Carbon::parse($data['date'].' '.$checkInTime);
            $isLate = $actualIn->gt($deadline);
            $lateMinutes = $isLate ? (int) $workStart->diffInMinutes($actualIn) : 0;
        }

        $payload = [
            'user_id' => ($data['user_id'] ?? null) ?: ($existing?->user_id),
            'role_title' => ($data['role_title'] ?? null) ?: ($existing?->role_title ?? 'Staff'),
            'status' => $data['status'],
            'is_late' => $isLate,
            'late_minutes' => $lateMinutes,
            'notes' => $data['notes'] ?? $existing?->notes,
            'recorded_by' => $adminName,
        ];

        if ($data['status'] === 'hadir' && ! $existing?->check_in_at) {
            $payload['check_in_at'] = $nowTime;
        }

        if ($existing) {
            $existing->update($payload);
            $attendance = $existing;
        } else {
            $attendance = StaffAttendance::create(array_merge([
                'staff_name' => $data['staff_name'],
                'date' => $data['date'],
            ], $payload));
        }

        ActivityLog::record(
            'presensi',
            'Catat Presensi Staff',
            "Presensi {$attendance->staff_name} pada tanggal ".Carbon::parse($data['date'])->format('d/m/Y')." dicatat sebagai [{$attendance->statusLabel()}] oleh {$adminName}."
        );

        return redirect()
            ->route('admin.attendance.index', ['date' => $data['date']])
            ->with('success', "Presensi {$attendance->staff_name} berhasil dicatat sebagai {$attendance->statusLabel()}.");
    }

    /**
     * Catat atau ubah presensi lengkap (termasuk jam masuk, jam pulang, status izin/sakit/cuti/alpa, dan catatan).
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'staff_name' => ['required', 'string', 'max:100'],
            'role_title' => ['nullable', 'string', 'max:60'],
            'user_id' => ['nullable', 'integer'],
            'date' => ['required', 'date'],
            'status' => ['required', Rule::in(['hadir', 'izin', 'sakit', 'libur', 'alpa'])],
            'check_in_at' => ['nullable', 'string', 'max:10'],
            'check_out_at' => ['nullable', 'string', 'max:10'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $adminName = Auth::user()?->name ?? 'Admin';
        $config = StaffAttendance::config();

        $checkIn = $data['check_in_at'] ?: ($data['status'] === 'hadir' ? Carbon::now()->format('H:i') : null);
        $checkOut = $data['check_out_at'] ?: null;

        $isLate = false;
        $lateMinutes = 0;
        $workMinutes = 0;

        if ($data['status'] === 'hadir' && $checkIn) {
            try {
                $workStart = Carbon::parse($data['date'].' '.$config['work_start'].':00');
                $deadline = $workStart->copy()->addMinutes($config['late_tolerance']);
                $actualIn = Carbon::parse($data['date'].' '.$checkIn);
                $isLate = $actualIn->gt($deadline);
                $lateMinutes = $isLate ? (int) $workStart->diffInMinutes($actualIn) : 0;

                if ($checkOut) {
                    $actualOut = Carbon::parse($data['date'].' '.$checkOut);
                    if ($actualOut->gt($actualIn)) {
                        $workMinutes = (int) $actualIn->diffInMinutes($actualOut);
                    }
                }
            } catch (\Throwable) {
            }
        }

        $attendance = StaffAttendance::updateOrCreate(
            [
                'staff_name' => $data['staff_name'],
                'date' => $data['date'],
            ],
            [
                'user_id' => $data['user_id'] ?? null,
                'role_title' => $data['role_title'] ?? 'Staff',
                'status' => $data['status'],
                'is_late' => $isLate,
                'late_minutes' => $lateMinutes,
                'work_minutes' => $workMinutes,
                'check_in_at' => $checkIn,
                'check_out_at' => $checkOut,
                'notes' => $data['notes'] ?? null,
                'recorded_by' => $adminName,
            ]
        );

        ActivityLog::record(
            'presensi',
            'Simpan Presensi Staff',
            "Menyimpan detail presensi {$attendance->staff_name} pada ".Carbon::parse($data['date'])->format('d/m/Y')." ({$attendance->statusLabel()}) oleh {$adminName}."
        );

        return redirect()
            ->route('admin.attendance.index', ['date' => $data['date']])
            ->with('success', "Detail presensi {$attendance->staff_name} berhasil disimpan.");
    }

    /**
     * Hapus catatan presensi.
     */
    public function destroy(StaffAttendance $attendance): RedirectResponse
    {
        $date = $attendance->date ? $attendance->date->toDateString() : Carbon::today()->toDateString();
        $name = $attendance->staff_name;

        if ($attendance->check_in_photo) {
            Storage::disk('public')->delete($attendance->check_in_photo);
        }
        if ($attendance->check_out_photo) {
            Storage::disk('public')->delete($attendance->check_out_photo);
        }

        $attendance->delete();

        $adminName = Auth::user()?->name ?? 'Admin';
        ActivityLog::record(
            'presensi',
            'Hapus Presensi Staff',
            "Menghapus catatan presensi {$name} tanggal {$date} oleh {$adminName}."
        );

        return redirect()
            ->route('admin.attendance.index', ['date' => $date])
            ->with('success', "Catatan presensi {$name} berhasil dihapus.");
    }

    /**
     * Kumpulkan daftar aktif Admin, Kasir, Staff Pengantar, dan Kurir.
     */
    protected function collectActivePersonnel()
    {
        $list = collect();
        $seq = 1;

        if (Schema::hasTable('users')) {
            $users = User::where('is_active', true)
                ->whereIn('role', ['admin', 'owner', 'kasir', 'staff'])
                ->orderBy('id')
                ->get();

            foreach ($users as $u) {
                $roleTitle = match ($u->role) {
                    'admin', 'owner' => 'Admin',
                    'kasir' => 'Kasir',
                    default => 'Staff Pengantar',
                };
                $list->push([
                    'user_id' => $u->id,
                    'code' => 'TOYA-'.str_pad((string) $seq++, 3, '0', STR_PAD_LEFT),
                    'name' => $u->name,
                    'role_title' => $roleTitle,
                    'type' => 'user',
                ]);
            }
        }

        if (Schema::hasTable('couriers')) {
            $couriers = Courier::where('is_active', true)->orderBy('id')->get();
            foreach ($couriers as $c) {
                if (! $list->contains(fn ($item) => strtolower($item['name']) === strtolower($c->name))) {
                    $list->push([
                        'user_id' => null,
                        'code' => 'TOYA-'.str_pad((string) $seq++, 3, '0', STR_PAD_LEFT),
                        'name' => $c->name,
                        'role_title' => $c->role_title ?: 'Staff Pengantar',
                        'type' => 'courier',
                    ]);
                }
            }
        }

        return $list;
    }

    /**
     * Simpan gambar base64 selfie ke storage publik.
     */
    protected function storeBase64Selfie(string $dataUri, string $action, int $userId): ?string
    {
        if (! preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,(.+)$/', $dataUri, $matches)) {
            return null;
        }

        $ext = $matches[1] === 'jpeg' ? 'jpg' : $matches[1];
        $binary = base64_decode($matches[2], true);
        if ($binary === false || strlen($binary) < 100) {
            return null;
        }

        $filename = sprintf(
            'attendance/selfie-%s-%d-%s.%s',
            $action,
            $userId,
            now()->format('Ymd-His').'-'.substr(bin2hex(random_bytes(3)), 0, 6),
            $ext
        );

        Storage::disk('public')->put($filename, $binary);

        return $filename;
    }

    /**
     * Mereset catatan presensi (hari ini, bulan terpilih, atau semua riwayat) khusus Admin.
     */
    public function reset(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if (! $user || ! $user->isAdmin()) {
            return back()->with('error', 'Hanya Admin yang dapat mereset data presensi.');
        }

        $scope = (string) $request->input('scope', 'month');
        $month = (int) $request->input('month', now()->month);
        $year = (int) $request->input('year', now()->year);

        $query = StaffAttendance::query();
        $scopeLabel = 'seluruh riwayat';

        if ($scope === 'today') {
            $query->whereDate('date', now()->toDateString());
            $scopeLabel = 'hari ini ('.now()->format('d/m/Y').')';
        } elseif ($scope === 'month') {
            $query->whereYear('date', $year)->whereMonth('date', $month);
            $scopeLabel = sprintf('bulan %02d/%04d', $month, $year);
        }

        $rows = $query->get();
        $deletedCount = $rows->count();

        foreach ($rows as $row) {
            if ($row->check_in_photo && Storage::disk('public')->exists($row->check_in_photo)) {
                Storage::disk('public')->delete($row->check_in_photo);
            }
            if ($row->check_out_photo && Storage::disk('public')->exists($row->check_out_photo)) {
                Storage::disk('public')->delete($row->check_out_photo);
            }
            $row->delete();
        }

        ActivityLog::record(
            'presensi',
            'Reset Data Presensi',
            "Mereset {$deletedCount} catatan presensi ({$scopeLabel}) oleh {$user->name}."
        );

        return redirect()
            ->route('admin.attendance.index', ['month' => $month, 'year' => $year])
            ->with('success', "Berhasil mereset {$deletedCount} catatan presensi ({$scopeLabel}).");
    }
}
