<?php

namespace App\Support;

use App\Models\Expense;
use App\Models\Order;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class ChartFormatter
{
    /**
     * Format angka rupiah ringkas bergaya analitik (mis. Rp 44,4 jt atau -Rp 1,2 jt).
     */
    public static function compactRupiah(int $amount): string
    {
        $prefix = $amount < 0 ? '-Rp ' : 'Rp ';
        $abs = abs($amount);

        if ($abs >= 1000000000) {
            $val = rtrim(rtrim(number_format($abs / 1000000000, 1, ',', '.'), '0'), ',');

            return $prefix.$val.' M';
        }

        if ($abs >= 1000000) {
            $val = rtrim(rtrim(number_format($abs / 1000000, 1, ',', '.'), '0'), ',');

            return $prefix.$val.' jt';
        }

        return $prefix.number_format($abs, 0, ',', '.');
    }

    /**
     * Menghitung skala sumbu Y yang rapi dan mudah dibaca untuk grafik.
     *
     * @return array{max: int, step: int, ticks: array<int, array{value: int, label: string}>}
     */
    public static function niceAxisScale(int $rawMax, int $intervals = 3, int $defaultMax = 600, bool $millionsOnly = false): array
    {
        if ($rawMax <= 0) {
            $step = (int) round($defaultMax / $intervals);
        } else {
            $rawStep = $rawMax / $intervals;
            $magnitude = (int) pow(10, floor(log10(max(1, $rawStep))));
            $fraction = $rawStep / max(1, $magnitude);

            if ($fraction <= 1) {
                $niceFraction = 1;
            } elseif ($fraction <= 1.5) {
                $niceFraction = 1.5;
            } elseif ($fraction <= 2) {
                $niceFraction = 2;
            } elseif ($fraction <= 2.5) {
                $niceFraction = 2.5;
            } elseif ($fraction <= 5) {
                $niceFraction = 5;
            } else {
                $niceFraction = 10;
            }

            $step = (int) max(1, ceil($niceFraction * $magnitude));
        }

        $maxVal = $step * $intervals;
        $ticks = [];

        for ($i = $intervals; $i >= 0; $i--) {
            $val = $i * $step;
            if ($val === 0) {
                $label = '0';
            } elseif ($millionsOnly) {
                $label = rtrim(rtrim(number_format($val / 1000000, 1, ',', '.'), '0'), ',');
            } elseif ($val >= 1000000) {
                $label = rtrim(rtrim(number_format($val / 1000000, 1, ',', '.'), '0'), ',').' jt';
            } elseif ($val >= 10000) {
                $label = number_format((int) round($val / 1000), 0, ',', '.').' rb';
            } else {
                $label = number_format($val, 0, ',', '.');
            }

            $ticks[] = [
                'value' => $val,
                'label' => $label,
            ];
        }

        return [
            'max' => max(1, $maxVal),
            'step' => max(1, $step),
            'ticks' => $ticks,
        ];
    }

    /**
     * Daftar lengkap nama bulan berbahasa Indonesia.
     *
     * @return array<int, string>
     */
    public static function monthNames(): array
    {
        return [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];
    }

    /**
     * Mengumpulkan daftar tahun unik yang memiliki data pesanan atau pengeluaran.
     *
     * @return Collection<int, int>
     */
    public static function availableYears(int $selectedYear): Collection
    {
        $currentYear = (int) now()->year;
        $years = collect(range($currentYear, max(2024, $currentYear - 2)))
            ->push($selectedYear);

        try {
            $orderYears = Order::query()
                ->selectRaw('YEAR(created_at) as yr')
                ->distinct()
                ->pluck('yr')
                ->filter()
                ->map(fn ($y) => (int) $y);
            $years = $years->merge($orderYears);

            if (Schema::hasTable('expenses')) {
                $expYears = Expense::query()
                    ->selectRaw('YEAR(expense_date) as yr')
                    ->distinct()
                    ->pluck('yr')
                    ->filter()
                    ->map(fn ($y) => (int) $y);
                $years = $years->merge($expYears);
            }
        } catch (\Throwable) {
            try {
                $dates = Order::pluck('created_at')->filter()->map(fn ($d) => (int) Carbon::parse($d)->year);
                $years = $years->merge($dates);

                if (Schema::hasTable('expenses')) {
                    $expDates = Expense::pluck('expense_date')->filter()->map(fn ($d) => (int) Carbon::parse($d)->year);
                    $years = $years->merge($expDates);
                }
            } catch (\Throwable) {
            }
        }

        return $years->unique()->sortDesc()->values();
    }
}
