<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class Customer extends Model
{
    public const array GENDERS = [
        'laki_laki' => 'Laki-laki',
        'perempuan' => 'Perempuan',
    ];

    protected $fillable = [
        'customer_code',
        'import_batch_id',
        'gender',
        'name',
        'phone',
        'service_area',
        'address',
        'landmark',
        'maps_link',
        'special_notes',
        'is_blocked',
        'block_reason',
        'total_orders',
        'total_spent',
        'last_reminded_at',
        'remind_count',
    ];

    public function genderLabel(): ?string
    {
        return self::GENDERS[(string) $this->gender] ?? null;
    }

    protected static function booted(): void
    {
        static::creating(function (Customer $customer): void {
            if (empty($customer->customer_code) && Schema::hasColumn('customers', 'customer_code')) {
                $customer->customer_code = static::generateCustomerCode();
            }
        });
    }

    /**
     * Menghasilkan nomor ID pelanggan unik berformat CU-10066, CU-10067, dst.
     */
    public static function generateCustomerCode(): string
    {
        $maxSeq = 10065;

        try {
            if (Schema::hasColumn('customers', 'customer_code')) {
                $codes = static::query()
                    ->whereNotNull('customer_code')
                    ->pluck('customer_code');

                foreach ($codes as $code) {
                    if (preg_match('/^CU-(\d+)$/i', (string) $code, $matches)) {
                        $maxSeq = max($maxSeq, (int) $matches[1]);
                    }
                }
            }

            if (Schema::hasTable('orders')) {
                $orderCuNames = Order::query()
                    ->where('customer_name', 'like', 'CU-%')
                    ->distinct()
                    ->pluck('customer_name');

                foreach ($orderCuNames as $cuName) {
                    if (preg_match('/^CU-(\d+)$/i', (string) $cuName, $matches)) {
                        $maxSeq = max($maxSeq, (int) $matches[1]);
                    }
                }
            }
        } catch (\Throwable) {
        }

        $next = max($maxSeq, 10065) + 1;

        do {
            $candidate = 'CU-'.$next;
            $exists = Schema::hasColumn('customers', 'customer_code')
                && static::query()->where('customer_code', $candidate)->exists();
            $next++;
        } while ($exists);

        return $candidate;
    }

    /**
     * Membuat kunci telepon unik sementara untuk pelanggan tanpa nomor WA (walk-in / impor Excel).
     */
    public static function makePlaceholderPhone(?string $seed = null): string
    {
        $cleanSeed = $seed !== null
            ? trim((string) preg_replace('/[^A-Z0-9-]+/', '', strtoupper($seed)), '-')
            : '';

        if ($cleanSeed !== '') {
            $base = substr('WALKIN-'.$cleanSeed, 0, 22);
            $candidate = $base;
            $suffix = 1;
            while (static::query()->where('phone', $candidate)->exists()) {
                $candidate = substr($base, 0, 20).'-'.$suffix;
                $suffix++;
            }

            return $candidate;
        }

        return 'WALKIN-'.now()->format('ymdHis').'-'.strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));
    }

    public function ordersById(): HasMany
    {
        return $this->hasMany(Order::class, 'customer_id');
    }

    protected function casts(): array
    {
        return [
            'is_blocked' => 'boolean',
            'total_orders' => 'integer',
            'total_spent' => 'integer',
            'last_reminded_at' => 'datetime',
            'remind_count' => 'integer',
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'customer_phone', 'phone');
    }

    public function gallonLoans(): HasMany
    {
        return $this->hasMany(GallonLoan::class, 'customer_phone', 'phone');
    }

    /**
     * Menghitung prediksi cerdas kapan galon di rumah pelanggan diperkirakan habis
     * berdasarkan riwayat volume pemesanan dan interval waktu konsumsi.
     */
    public function getReorderPrediction(): array
    {
        $orders = $this->relationLoaded('orders')
            ? $this->orders->where('status', '!=', 'dibatalkan')->sortByDesc('created_at')->values()
            : $this->orders()->where('status', '!=', 'dibatalkan')->latest('created_at')->limit(6)->get();

        if ($orders->isEmpty()) {
            return [
                'has_data' => false,
                'status' => 'no_orders',
                'status_label' => 'Belum Ada Pesanan',
                'badge_class' => 'badge-belum',
                'days_remaining' => null,
                'estimated_runout_date' => null,
                'last_order' => null,
                'last_qty' => 0,
                'days_per_gallon' => 3.5,
                'is_urgent' => false,
                'is_overdue' => false,
                'is_reminded_today' => $this->isRemindedRecently(),
            ];
        }

        $lastOrder = $orders->first();
        $lastQty = max(1, (int) (($lastOrder->qty_isi_ulang + $lastOrder->qty_galon_baru) ?: $lastOrder->quantity));

        // Hitung estimasi rata-rata hari per galon dari riwayat pesanan sebelumnya
        $daysPerGallon = 3.5; // Standar depot: 1 galon untuk 3.5 hari per keluarga
        if ($orders->count() >= 2) {
            $rates = [];
            for ($i = 0; $i < min(4, $orders->count() - 1); $i++) {
                $newer = $orders[$i];
                $older = $orders[$i + 1];
                if ($newer->created_at && $older->created_at) {
                    $dayDiff = abs($newer->created_at->diffInDays($older->created_at));
                    $olderQty = max(1, (int) (($older->qty_isi_ulang + $older->qty_galon_baru) ?: $older->quantity));
                    if ($dayDiff >= 1 && $olderQty >= 1) {
                        $rate = $dayDiff / $olderQty;
                        if ($rate >= 0.5 && $rate <= 30) {
                            $rates[] = $rate;
                        }
                    }
                }
            }
            if (! empty($rates)) {
                $daysPerGallon = round(array_sum($rates) / count($rates), 1);
            }
        }

        $estimatedDurationDays = max(1, (int) round($lastQty * $daysPerGallon));
        $runoutDate = $lastOrder->created_at ? $lastOrder->created_at->copy()->addDays($estimatedDurationDays) : now();
        $today = now()->startOfDay();
        $runoutDay = $runoutDate->copy()->startOfDay();
        $daysRemaining = (int) $today->diffInDays($runoutDay, false);

        // Klasifikasi status
        if ($daysRemaining < -2) {
            $status = 'overdue';
            $statusLabel = 'Terlambat ('.abs($daysRemaining).' hari lalu)';
            $badgeClass = 'badge-dibatalkan';
            $isUrgent = true;
            $isOverdue = true;
        } elseif ($daysRemaining >= -2 && $daysRemaining <= 0) {
            $status = 'urgent_today';
            $statusLabel = $daysRemaining === 0 ? 'Habis Hari Ini' : 'Habis '.abs($daysRemaining).' hari lalu';
            $badgeClass = 'badge-baru';
            $isUrgent = true;
            $isOverdue = false;
        } elseif ($daysRemaining === 1) {
            $status = 'tomorrow';
            $statusLabel = 'Habis Besok (H-1)';
            $badgeClass = 'badge-diproses';
            $isUrgent = true;
            $isOverdue = false;
        } elseif ($daysRemaining === 2) {
            $status = 'soon';
            $statusLabel = 'Menipis (2 hari lagi)';
            $badgeClass = 'badge-dikonfirmasi';
            $isUrgent = false;
            $isOverdue = false;
        } else {
            $status = 'safe';
            $statusLabel = "Aman ({$daysRemaining} hari lagi)";
            $badgeClass = 'badge-selesai';
            $isUrgent = false;
            $isOverdue = false;
        }

        return [
            'has_data' => true,
            'status' => $status,
            'status_label' => $statusLabel,
            'badge_class' => $badgeClass,
            'days_remaining' => $daysRemaining,
            'estimated_runout_date' => $runoutDate,
            'last_order' => $lastOrder,
            'last_qty' => $lastQty,
            'days_per_gallon' => $daysPerGallon,
            'is_urgent' => $isUrgent,
            'is_overdue' => $isOverdue,
            'is_reminded_today' => $this->isRemindedRecently(),
        ];
    }

    /**
     * Memeriksa apakah pelanggan sudah pernah diingatkan hari ini.
     */
    public function isRemindedRecently(): bool
    {
        return $this->last_reminded_at && $this->last_reminded_at->isToday();
    }

    /**
     * Menghasilkan teks pesan WhatsApp pengingat galon ramah & personal.
     */
    public function getReorderReminderMessage(): string
    {
        $pred = $this->getReorderPrediction();
        $name = $this->name ?: 'Kak';
        $qty = $pred['last_qty'] ?: 1;
        $tgl = $pred['last_order'] && $pred['last_order']->created_at ? $pred['last_order']->created_at->format('d/m/Y') : '-';

        return "Halo Kak {$name}! 👋 Semoga harinya menyenangkan.\n\n"
            ."Berdasarkan catatan kami di Depot TOYA+, persediaan air galon Kakak diperkirakan sudah mulai menipis ({$qty} galon terakhir diantar tgl {$tgl}).\n\n"
            .'Mau kami siapkan dan antarkan air galon segar pegunungan hari ini? Cukup balas pesan ini ya Kak, kurir kami siap meluncur! 🛵💧';
    }

    /**
     * URL WhatsApp langsung dengan teks pengingat terenkripsi.
     */
    public function getReorderReminderUrl(): string
    {
        return $this->whatsappUrl($this->getReorderReminderMessage());
    }

    /**
     * Memeriksa apakah nomor HP/WA bersifat nyata (bukan kode walk-in/placeholder impor).
     */
    public static function isRealPhone(?string $phone): bool
    {
        $raw = trim((string) $phone);
        if ($raw === '' || preg_match('/^WALKIN-/i', $raw)) {
            return false;
        }

        $digits = preg_replace('/\D+/', '', $raw) ?? '';
        if (strlen($digits) < 9) {
            return false;
        }

        if (in_array($digits, ['6280000000000', '080000000000'], true)) {
            return false;
        }

        if (preg_match('/^(0+|6280+|080+)$/', $digits)) {
            return false;
        }

        return true;
    }

    /**
     * Memeriksa apakah pelanggan memiliki nomor HP/WA nyata (bukan kode walk-in otomatis).
     */
    public function hasRealPhone(): bool
    {
        return self::isRealPhone($this->phone);
    }

    public function whatsappUrl(?string $message = null): string
    {
        if (! $this->hasRealPhone()) {
            return '#';
        }

        $phone = Order::normalizePhone((string) $this->phone);
        $url = 'https://wa.me/'.$phone;

        if (! empty($message)) {
            $url .= '?text='.urlencode($message);
        }

        return $url;
    }

    /**
     * Format nomor HP lokal yang ramah dibaca pada tabel (mis. 0812-3456-7801).
     */
    public function displayPhone(): string
    {
        if (! $this->hasRealPhone()) {
            return '-';
        }

        $digits = preg_replace('/\D+/', '', (string) $this->phone) ?? '';
        if (str_starts_with($digits, '62')) {
            $digits = '0'.substr($digits, 2);
        }

        $len = strlen($digits);
        if ($len >= 10 && $len <= 13) {
            return substr($digits, 0, 4).'-'.substr($digits, 4, 4).'-'.substr($digits, 8);
        }

        return $digits !== '' ? $digits : (string) $this->phone;
    }

    /**
     * Label waktu order terakhir berbahasa Indonesia yang ringkas (Hari ini, Kemarin, X hari lalu).
     */
    public function lastOrderRelativeLabel(?\DateTimeInterface $lastOrderAt = null): string
    {
        $dt = $lastOrderAt
            ? Carbon::instance($lastOrderAt)
            : ($this->relationLoaded('orders')
                ? $this->orders->where('status', '!=', 'dibatalkan')->sortByDesc('created_at')->first()?->created_at
                : $this->orders()->where('status', '!=', 'dibatalkan')->latest('created_at')->value('created_at'));

        if (! $dt) {
            return '-';
        }

        $carbon = Carbon::parse($dt);
        $days = (int) $carbon->copy()->startOfDay()->diffInDays(now()->startOfDay(), false);

        if ($days <= 0) {
            return 'Hari ini';
        }
        if ($days === 1) {
            return 'Kemarin';
        }
        if ($days < 30) {
            return "{$days} hari lalu";
        }
        if ($days < 365) {
            $months = max(1, (int) floor($days / 30));

            return "{$months} bulan lalu";
        }

        return $carbon->format('d/m/Y');
    }

    /**
     * Klasifikasi segmen pelanggan terpadu (Loyal, Aktif, Perlu follow-up).
     *
     * @return array{key: string, label: string, bg: string, color: string}
     */
    public function segmentClassification(?array $prediction = null): array
    {
        $pred = $prediction ?? $this->getReorderPrediction();

        if ((int) $this->total_orders >= 5) {
            return [
                'key' => 'loyal',
                'label' => 'Loyal',
                'bg' => '#dcfce7',
                'color' => '#15803d',
            ];
        }

        if (! ($pred['has_data'] ?? false) || ($pred['is_overdue'] ?? false) || ($pred['is_urgent'] ?? false)) {
            return [
                'key' => 'follow_up',
                'label' => 'Perlu follow-up',
                'bg' => '#fef3c7',
                'color' => '#92400e',
            ];
        }

        return [
            'key' => 'aktif',
            'label' => 'Aktif',
            'bg' => '#e0f2fe',
            'color' => '#0369a1',
        ];
    }

    /**
     * Menghitung total sisa piutang aktif yang belum dibayar dari pesanan pelanggan.
     */
    public function unpaidReceivables(): int
    {
        $orders = $this->relationLoaded('orders') && $this->relationLoaded('ordersById')
            ? $this->orders->merge($this->ordersById)->unique('id')
            : $this->ordersById()->whereNotIn('status', ['dibatalkan', 'menunggu_konfirmasi'])->get()
                ->merge($this->orders()->whereNotIn('status', ['dibatalkan', 'menunggu_konfirmasi'])->get())
                ->unique('id');

        return (int) $orders->sum(function (Order $o): int {
            if (in_array($o->status, ['dibatalkan', 'menunggu_konfirmasi'], true)) {
                return 0;
            }

            $isUnpaid = in_array($o->payment_status, ['belum_dibayar', 'sebagian'], true)
                || ($o->payment_method === 'piutang' && $o->payment_status !== 'lunas');

            return $isUnpaid ? max(0, (int) $o->total - (int) ($o->paid_amount ?? 0)) : 0;
        });
    }

    /**
     * Menghitung jumlah pesanan yang masih memiliki sisa piutang belum lunas.
     */
    public function unpaidOrdersCount(): int
    {
        $orders = $this->relationLoaded('orders') && $this->relationLoaded('ordersById')
            ? $this->orders->merge($this->ordersById)->unique('id')
            : $this->ordersById()->whereNotIn('status', ['dibatalkan', 'menunggu_konfirmasi'])->get()
                ->merge($this->orders()->whereNotIn('status', ['dibatalkan', 'menunggu_konfirmasi'])->get())
                ->unique('id');

        return $orders->filter(function (Order $o): bool {
            if (in_array($o->status, ['dibatalkan', 'menunggu_konfirmasi'], true)) {
                return false;
            }

            $isUnpaid = in_array($o->payment_status, ['belum_dibayar', 'sebagian'], true)
                || ($o->payment_method === 'piutang' && $o->payment_status !== 'lunas');

            return $isUnpaid && ((int) $o->total - (int) ($o->paid_amount ?? 0)) > 0;
        })->count();
    }

    /**
     * Membuat tautan WhatsApp untuk konfirmasi penagihan piutang secara santun.
     */
    public function whatsappBillingReminderUrl(?int $unpaidAmount = null): ?string
    {
        $phone = $this->phone;
        if (! self::isRealPhone($phone)) {
            return null;
        }

        $clean = Order::normalizePhone((string) $phone);
        if ($clean === '' || strlen($clean) < 10) {
            return null;
        }

        $amount = $unpaidAmount ?? $this->unpaidReceivables();
        if ($amount <= 0) {
            return null;
        }

        $formatted = 'Rp '.number_format($amount, 0, ',', '.');
        $name = $this->name ?: 'Pelanggan';

        $text = "Halo Bapak/Ibu {$name}, salam dari Depot Air Minum TOYA+\n\n"
            ."Mengingatkan kembali perihal catatan tagihan pesanan air galon Anda sebesar *{$formatted}* yang saat ini belum tercatat lunas.\n\n"
            .'Bila sudah melakukan pembayaran atau ingin kami jemput pembayarannya saat pengantaran berikutnya, mohon konfirmasinya. Terima kasih banyak.';

        return 'https://wa.me/'.$clean.'?text='.rawurlencode($text);
    }
}
