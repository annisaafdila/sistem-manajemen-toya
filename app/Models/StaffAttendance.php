<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class StaffAttendance extends Model
{
    use HasFactory;

    public const DEFAULT_DEPOT_LAT = -7.6659843;

    public const DEFAULT_DEPOT_LNG = 109.0372358;

    public const DEFAULT_DEPOT_NAME = 'Depot Air TOYA';

    public const DEFAULT_RADIUS_METERS = 30;

    public const DEFAULT_WORK_START = '08:00';

    public const DEFAULT_WORK_END = '17:00';

    public const DEFAULT_LATE_TOLERANCE = 15;

    public const DEFAULT_WORK_DAYS = 6;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'staff_name',
        'role_title',
        'date',
        'status',
        'is_late',
        'late_minutes',
        'work_minutes',
        'check_in_at',
        'check_in_photo',
        'check_in_lat',
        'check_in_lng',
        'check_in_distance',
        'check_out_at',
        'check_out_photo',
        'check_out_lat',
        'check_out_lng',
        'check_out_distance',
        'notes',
        'location_name',
        'recorded_by',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'date' => 'date',
        'is_late' => 'boolean',
        'late_minutes' => 'integer',
        'work_minutes' => 'integer',
        'check_in_lat' => 'float',
        'check_in_lng' => 'float',
        'check_in_distance' => 'integer',
        'check_out_lat' => 'float',
        'check_out_lng' => 'float',
        'check_out_distance' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Ambil konfigurasi presensi aktif dari tabel settings.
     *
     * @return array{depot_name: string, depot_lat: float, depot_lng: float, radius_meters: int, work_start: string, work_end: string, late_tolerance: int, work_days: int}
     */
    public static function config(): array
    {
        return [
            'depot_name' => (string) Setting::getValue('attendance_depot_name', self::DEFAULT_DEPOT_NAME),
            'depot_lat' => (float) Setting::getValue('attendance_depot_lat', self::DEFAULT_DEPOT_LAT),
            'depot_lng' => (float) Setting::getValue('attendance_depot_lng', self::DEFAULT_DEPOT_LNG),
            'radius_meters' => max(10, (int) Setting::getValue('attendance_radius_meters', self::DEFAULT_RADIUS_METERS)),
            'work_start' => (string) Setting::getValue('attendance_work_start', self::DEFAULT_WORK_START),
            'work_end' => (string) Setting::getValue('attendance_work_end', self::DEFAULT_WORK_END),
            'late_tolerance' => max(0, (int) Setting::getValue('attendance_late_tolerance', self::DEFAULT_LATE_TOLERANCE)),
            'work_days' => in_array((int) Setting::getValue('attendance_work_days', self::DEFAULT_WORK_DAYS), [5, 6, 7], true)
                ? (int) Setting::getValue('attendance_work_days', self::DEFAULT_WORK_DAYS)
                : self::DEFAULT_WORK_DAYS,
        ];
    }

    /**
     * Hitung jarak (meter) antara 2 titik koordinat GPS menggunakan rumus Haversine.
     */
    public static function haversineDistance(float $lat1, float $lng1, float $lat2, float $lng2): int
    {
        $earthRadius = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
            * sin($dLng / 2) * sin($dLng / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return (int) round($earthRadius * $c);
    }

    /**
     * Hitung jumlah hari kerja dalam bulan tertentu (Senin-Sabtu untuk 6 hari kerja).
     */
    public static function workingDaysInMonth(int $year, int $month, int $workDaysPerWeek = 6, bool $upToToday = true): int
    {
        $start = Carbon::create($year, $month, 1)->startOfDay();
        $end = $start->copy()->endOfMonth()->startOfDay();
        $today = Carbon::today();

        if ($upToToday && $year === $today->year && $month === $today->month && $today->lt($end)) {
            $end = $today->copy();
        }

        $count = 0;
        $cursor = $start->copy();
        while ($cursor->lte($end)) {
            $dayOfWeek = $cursor->dayOfWeekIso; // 1 = Senin ... 7 = Minggu
            if ($workDaysPerWeek === 7) {
                $count++;
            } elseif ($workDaysPerWeek === 5 && $dayOfWeek <= 5) {
                $count++;
            } elseif ($workDaysPerWeek === 6 && $dayOfWeek <= 6) {
                $count++;
            }
            $cursor->addDay();
        }

        return max(1, $count);
    }

    /**
     * Format durasi kerja (misal: "8j 22m").
     */
    public function formattedDuration(): string
    {
        if ($this->status !== 'hadir') {
            return '-';
        }

        if ($this->check_in_at && ! $this->check_out_at) {
            return 'Belum Clock Out';
        }

        $minutes = (int) $this->work_minutes;
        if ($minutes <= 0 && $this->check_in_at && $this->check_out_at) {
            try {
                $in = Carbon::parse($this->check_in_at);
                $out = Carbon::parse($this->check_out_at);
                if ($out->gt($in)) {
                    $minutes = (int) $in->diffInMinutes($out);
                }
            } catch (\Throwable) {
                $minutes = 0;
            }
        }

        if ($minutes <= 0) {
            return '-';
        }

        $hours = intdiv($minutes, 60);
        $mins = $minutes % 60;

        return "{$hours}j {$mins}m";
    }

    /**
     * Label status bahasa Indonesia yang rapi.
     */
    public function statusLabel(): string
    {
        return match ($this->status) {
            'hadir' => $this->is_late ? 'Terlambat' : 'Tepat Waktu',
            'izin' => 'Izin',
            'sakit' => 'Sakit',
            'libur' => 'Cuti',
            'alpa' => 'Alpa',
            default => ucfirst((string) $this->status),
        };
    }

    /**
     * Badge status CSS class.
     */
    public function statusBadgeClass(): string
    {
        if ($this->status === 'hadir') {
            return $this->is_late ? 'badge-terlambat' : 'badge-hadir';
        }

        return match ($this->status) {
            'izin' => 'badge-izin',
            'sakit' => 'badge-sakit',
            'libur' => 'badge-libur',
            'alpa' => 'badge-alpa',
            default => 'badge-default',
        };
    }
}
