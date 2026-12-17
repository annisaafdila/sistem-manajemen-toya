<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

class Order extends Model
{
    public const PRICE_ISI_ULANG = 8000;

    public const PRICE_GALON_BARU = 10000;

    public const SHIPPING_COST = 2000;

    public const FREE_SHIPPING_MIN_QTY = 5;

    public const MAX_ORDERS_PER_PHONE_PER_DAY = 3;

    public const STATUSES = [
        'menunggu_konfirmasi' => 'Menunggu Konfirmasi',
        'dikonfirmasi' => 'Dikonfirmasi',
        'diproses' => 'Diproses',
        'dikirim' => 'Dalam Pengiriman',
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan',
    ];

    public const ORDER_SOURCES = [
        'website' => 'Website TOYA+',
        'whatsapp' => 'WhatsApp',
        'staff' => 'Staf Pengantar',
        'langsung' => 'Pembelian Langsung',
    ];

    public const PAYMENT_STATUSES = [
        'belum_dibayar' => 'Piutang',
        'sebagian' => 'Piutang Sebagian',
        'lunas' => 'Sudah Lunas',
        'dibatalkan' => 'Dibatalkan',
    ];

    protected $fillable = [
        'order_number',
        'invoice_number',
        'invoice_date',
        'customer_id',
        'customer_name',
        'customer_phone',
        'service_area',
        'address',
        'landmark',
        'maps_link',
        'notes',
        'product_type',
        'qty_isi_ulang',
        'qty_galon_baru',
        'quantity',
        'unit_price',
        'shipping_cost',
        'total',
        'delivery_method',
        'delivery_date',
        'courier_name',
        'cashier_name',
        'payment_method',
        'status',
        'processed_at',
        'shipped_at',
        'delivered_at',
        'completed_at',
        'cancel_reason',
        'is_flagged',
        'flag_note',
        'is_manual',
        'is_imported',
        'import_batch_id',
        'order_source',
        'cod_reconciled',
        'payment_status',
        'paid_amount',
        'paid_at',
        'payment_notes',
    ];

    protected function casts(): array
    {
        return [
            'delivery_date' => 'date',
            'invoice_date' => 'date',
            'paid_at' => 'datetime',
            'processed_at' => 'datetime',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
            'completed_at' => 'datetime',
            'qty_isi_ulang' => 'integer',
            'qty_galon_baru' => 'integer',
            'quantity' => 'integer',
            'unit_price' => 'integer',
            'shipping_cost' => 'integer',
            'total' => 'integer',
            'paid_amount' => 'integer',
            'is_flagged' => 'boolean',
            'is_manual' => 'boolean',
            'is_imported' => 'boolean',
            'cod_reconciled' => 'boolean',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->latest();
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Harga Isi Ulang aktif dari database (fallback ke konstanta).
     */
    public static function currentPriceIsiUlang(): int
    {
        try {
            if (Schema::hasTable('products')) {
                $price = Product::where('code', 'isi_ulang')->value('price');
                if ($price !== null && (int) $price >= 0) {
                    return (int) $price;
                }
            }
        } catch (\Throwable) {
        }

        $fromSetting = Setting::getValue('price_isi_ulang');
        if ($fromSetting !== null && is_numeric($fromSetting)) {
            return max(0, (int) $fromSetting);
        }

        return self::PRICE_ISI_ULANG;
    }

    /**
     * Harga Beli Kemasan aktif dari database (fallback ke konstanta).
     */
    public static function currentPriceGalonBaru(): int
    {
        try {
            if (Schema::hasTable('products')) {
                $price = Product::where('code', 'galon_baru')->value('price');
                if ($price !== null && (int) $price >= 0) {
                    return (int) $price;
                }
            }
        } catch (\Throwable) {
        }

        $fromSetting = Setting::getValue('price_galon_baru');
        if ($fromSetting !== null && is_numeric($fromSetting)) {
            return max(0, (int) $fromSetting);
        }

        return self::PRICE_GALON_BARU;
    }

    /**
     * Jumlah minimal galon untuk mendapatkan gratis ongkir.
     */
    public static function freeShippingMinQty(): int
    {
        $fromSetting = Setting::getValue('free_shipping_min_qty');
        if ($fromSetting !== null && is_numeric($fromSetting)) {
            return max(1, (int) $fromSetting);
        }

        return max(1, (int) env('TOYA_FREE_SHIPPING_MIN_QTY', self::FREE_SHIPPING_MIN_QTY));
    }

    /**
     * Tarif dasar ongkir dari pengaturan (fallback Rp 2.000).
     */
    public static function baseShippingCost(?string $serviceArea = null): int
    {
        if (! empty($serviceArea)) {
            try {
                if (Schema::hasTable('service_areas')) {
                    $area = ServiceArea::where('desa', $serviceArea)->first();
                    if ($area && $area->shipping_cost >= 0) {
                        return (int) $area->shipping_cost;
                    }
                }
            } catch (\Throwable) {
            }
        }

        $fromSetting = Setting::getValue('base_shipping_cost');
        if ($fromSetting !== null && is_numeric($fromSetting)) {
            return max(0, (int) $fromSetting);
        }

        return self::SHIPPING_COST;
    }

    /**
     * Hitung ongkos kirim secara dinamis.
     */
    public static function calculateShippingCost(string $deliveryMethod, int $totalQty, ?string $serviceArea = null): int
    {
        if ($deliveryMethod !== 'diantar' || $totalQty <= 0) {
            return 0;
        }

        if ($totalQty >= self::freeShippingMinQty()) {
            return 0;
        }

        return self::baseShippingCost($serviceArea);
    }

    /**
     * Informasi rekening bank untuk pembayaran Transfer.
     */
    public static function bankInfo(): array
    {
        return [
            'bank_name' => (string) Setting::getValue('bank_name', env('TOYA_BANK_NAME', 'BRI')),
            'account_number' => (string) Setting::getValue('bank_account', env('TOYA_BANK_ACCOUNT', '010601088448505')),
            'account_holder' => (string) Setting::getValue('bank_holder', env('TOYA_BANK_HOLDER', 'Via Via Anggraeni')),
        ];
    }

    /**
     * Path relatif gambar QRIS di dalam folder public.
     */
    public static function qrisImagePath(): string
    {
        return (string) Setting::getValue('qris_image', env('TOYA_QRIS_IMAGE', 'images/qris-toya.svg'));
    }

    /**
     * Daftar area Desa/Kecamatan yang dilayani pengantaran.
     */
    public static function serviceAreas(): array
    {
        try {
            if (Schema::hasTable('service_areas')) {
                $areas = ServiceArea::where('is_active', true)
                    ->orderBy('id')
                    ->pluck('desa')
                    ->toArray();

                if (! empty($areas)) {
                    return $areas;
                }
            }
        } catch (\Throwable) {
        }

        $fromSetting = (string) Setting::getValue('service_areas_text', '');
        if (trim($fromSetting) !== '') {
            $parsed = array_values(array_filter(array_map('trim', preg_split('/[,\n\r]+/', $fromSetting) ?: [])));
            if (! empty($parsed)) {
                return $parsed;
            }
        }

        $raw = (string) env(
            'TOYA_SERVICE_AREAS',
            'Desa Sukamaju, Desa Sukamakmur, Desa Mekarsari, Desa Karanganyar, Area Sekitar Depot (Radius ≤ 3 km)'
        );

        return array_values(array_filter(array_map('trim', explode(',', $raw))));
    }

    /**
     * Normalisasi nomor WhatsApp: hanya angka, ubah awalan 08xxx menjadi 628xxx.
     */
    public static function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }

        return $digits;
    }

    /**
     * Label status pesanan yang konsisten.
     */
    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst(str_replace('_', ' ', (string) $this->status));
    }

    /**
     * Waktu tercatat untuk status aktif saat ini (jam real-time).
     */
    public function currentStatusTime(string $format = 'H:i \W\I\B'): string
    {
        $time = match ($this->status) {
            'diproses' => $this->processed_at ?? $this->updated_at,
            'dikirim' => $this->shipped_at ?? $this->updated_at,
            'selesai' => $this->completed_at ?? $this->updated_at,
            default => $this->created_at,
        };

        return $time ? $time->format($format) : '-';
    }

    public function processedAtTime(string $format = 'H:i \W\I\B'): ?string
    {
        return $this->processed_at ? $this->processed_at->format($format) : null;
    }

    public function shippedAtTime(string $format = 'H:i \W\I\B'): ?string
    {
        return $this->shipped_at ? $this->shipped_at->format($format) : null;
    }

    public function completedAtTime(string $format = 'H:i \W\I\B'): ?string
    {
        return $this->completed_at ? $this->completed_at->format($format) : null;
    }

    /**
     * Label ringkas status untuk tabel admin.
     */
    public function adminStatusBadgeLabel(): string
    {
        return $this->statusLabel();
    }

    /**
     * Daftar status berikutnya yang diizinkan berdasarkan status saat ini dan metode pengiriman.
     * Pesanan yang sudah selesai atau dibatalkan tidak dapat diubah kembali.
     * Pesanan ambil_sendiri tidak melewati status dikirim (Dalam Pengiriman).
     */
    public function allowedNextStatuses(): array
    {
        if (in_array($this->status, ['selesai', 'dibatalkan'], true)) {
            return [];
        }

        $isCourier = $this->delivery_method === 'diantar';

        return match ($this->status) {
            'menunggu_konfirmasi' => ['dikonfirmasi', 'diproses', 'dibatalkan'],
            'dikonfirmasi' => $isCourier
                ? ['diproses', 'dikirim', 'selesai', 'dibatalkan']
                : ['diproses', 'selesai', 'dibatalkan'],
            'diproses' => $isCourier
                ? ['dikirim', 'selesai', 'dibatalkan']
                : ['selesai', 'dibatalkan'],
            'dikirim' => ['selesai', 'dibatalkan'],
            default => [],
        };
    }

    public function canTransitionTo(string $targetStatus): bool
    {
        return in_array($targetStatus, $this->allowedNextStatuses(), true);
    }

    /**
     * Mengecek apakah pesanan ini merupakan pesanan gratis / free (mis. kuota galon karyawan, promosi, dsb).
     */
    public function isFreeOrder(): bool
    {
        if ((int) $this->total === 0) {
            return true;
        }

        if (strtolower((string) $this->product_type) === 'free') {
            return true;
        }

        if (in_array(strtolower((string) $this->payment_method), ['free', 'gratis'], true)) {
            return true;
        }

        if (str_contains(strtolower((string) $this->notes), 'free') || str_contains(strtolower((string) $this->notes), 'gratis')) {
            return true;
        }

        if ($this->relationLoaded('items')) {
            foreach ($this->items as $item) {
                if (strtolower((string) $item->product_code) === 'free' || ((int) $item->unit_price === 0 && (int) $item->subtotal === 0)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Harga satuan historis untuk produk Isi Ulang pada pesanan ini.
     */
    public function historicalPriceIsiUlang(): int
    {
        if ($this->isFreeOrder()) {
            return 0;
        }

        if ($this->product_type === 'isi_ulang' && $this->unit_price > 0) {
            return (int) $this->unit_price;
        }

        return self::PRICE_ISI_ULANG;
    }

    /**
     * Harga satuan historis untuk produk Beli Kemasan pada pesanan ini.
     */
    public function historicalPriceGalonBaru(): int
    {
        if ($this->isFreeOrder()) {
            return 0;
        }

        if ($this->product_type === 'galon_baru' && $this->unit_price > 0) {
            return (int) $this->unit_price;
        }

        return self::PRICE_GALON_BARU;
    }

    /**
     * Subtotal produk sebelum ongkos kirim.
     */
    public function productSubtotal(): int
    {
        return max(0, (int) $this->total - (int) $this->shipping_cost);
    }

    /**
     * Label status pembayaran.
     */
    public function paymentStatusLabel(): string
    {
        return match ($this->payment_status) {
            'lunas' => 'Sudah Lunas',
            'sebagian' => 'Piutang Sebagian',
            'belum_dibayar' => 'Piutang',
            'dibatalkan' => 'Dibatalkan',
            default => ucfirst(str_replace('_', ' ', (string) $this->payment_status)),
        };
    }

    /**
     * Label metode pembayaran.
     */
    public function paymentMethodLabel(): string
    {
        return match ($this->payment_method) {
            'cod', 'tunai' => 'COD / Tunai',
            'transfer' => 'Transfer Bank',
            'qris' => 'QRIS',
            'piutang' => 'Setelah Kirim (Piutang)',
            default => strtoupper((string) $this->payment_method),
        };
    }

    /**
     * Sumber pesanan terstandar (website, whatsapp, langsung).
     */
    public function orderSourceKey(): string
    {
        $src = strtolower(trim((string) ($this->order_source ?? '')));
        if (in_array($src, ['website', 'whatsapp', 'langsung', 'staff'], true)) {
            return $src;
        }

        if ($this->is_manual) {
            return $this->delivery_method === 'ambil_sendiri' ? 'langsung' : 'whatsapp';
        }

        return 'website';
    }

    /**
     * Label sumber pesanan (Website TOYA+, WhatsApp, Pembelian Langsung).
     */
    public function orderSourceLabel(): string
    {
        return self::ORDER_SOURCES[$this->orderSourceKey()] ?? 'Website TOYA+';
    }

    /**
     * Nominal yang sudah dibayarkan dari pesanan ini.
     */
    public function effectivePaidAmount(): int
    {
        if ($this->status === 'dibatalkan' || $this->payment_status === 'dibatalkan') {
            return 0;
        }
        if ($this->payment_status === 'lunas') {
            return (int) $this->total;
        }
        if ($this->payment_status === 'sebagian') {
            return min((int) $this->total, max(0, (int) ($this->paid_amount ?? 0)));
        }

        return 0;
    }

    /**
     * Sisa piutang / tagihan yang belum dibayar pada pesanan ini.
     */
    public function remainingReceivable(): int
    {
        if ($this->status === 'dibatalkan' || $this->payment_status === 'dibatalkan') {
            return 0;
        }

        return max(0, (int) $this->total - $this->effectivePaidAmount());
    }

    /**
     * Memeriksa apakah pesanan ini merupakan piutang yang menunggak lebih dari ambang batas hari (default 30 hari / 1 bulan).
     */
    public function isOverdueReceivable(int $daysThreshold = 30): bool
    {
        if ($this->payment_status === 'lunas' || $this->status === 'dibatalkan') {
            return false;
        }

        if ($this->remainingReceivable() <= 0) {
            return false;
        }

        $date = $this->invoice_date ?? $this->created_at;
        if (! $date) {
            return false;
        }

        return (int) $date->diffInDays(now()) >= $daysThreshold;
    }

    /**
     * Jumlah hari menunggak sejak tanggal transaksi.
     */
    public function receivableDaysCount(): int
    {
        $date = $this->invoice_date ?? $this->created_at;
        if (! $date) {
            return 0;
        }

        return max(0, (int) $date->diffInDays(now()));
    }

    /**
     * Mengambil nomor WhatsApp pelanggan yang valid (format 62...) dari pesanan atau profil pelanggan.
     * Mengembalikan null jika hanya berisi placeholder / kosong.
     */
    public function resolvedRealPhone(): ?string
    {
        $candidate = null;
        if (Customer::isRealPhone($this->customer_phone)) {
            $candidate = (string) $this->customer_phone;
        } elseif ($this->customer && Customer::isRealPhone($this->customer->phone)) {
            $candidate = (string) $this->customer->phone;
        }

        if ($candidate === null) {
            return null;
        }

        $normalized = self::normalizePhone($candidate);

        return ($normalized !== '' && strlen($normalized) >= 10) ? $normalized : null;
    }

    /**
     * URL tautan WhatsApp untuk mengingatkan tagihan piutang secara sopan dan terperinci.
     */
    public function receivableReminderWhatsAppUrl(): ?string
    {
        $cleanPhone = $this->resolvedRealPhone();
        if (! $cleanPhone) {
            return null;
        }

        $remainingAmount = $this->remainingReceivable();
        if ($remainingAmount <= 0) {
            return null;
        }

        $customerName = $this->customer_name ?: ($this->customer?->name ?? 'Pelanggan');
        $orderNumber = $this->order_number;
        $orderDate = ($this->invoice_date ?? $this->created_at ?? now())->translatedFormat('d F Y');
        $days = $this->receivableDaysCount();
        $remaining = number_format($remainingAmount, 0, ',', '.');

        $message = "Halo Bapak/Ibu {$customerName},\n\n"
            ."Kami dari Depot Air Minum TOYA+ menginformasikan perihal pesanan galon *{$orderNumber}* pada tanggal *{$orderDate}* "
            ."dengan sisa tagihan *Rp {$remaining}* yang telah tercatat berjalan {$days} hari.\n\n"
            ."Pembayaran dapat dititipkan langsung kepada kurir saat pengantaran galon berikutnya atau melalui transfer ke rekening depot kami.\n\n"
            .'Apabila Bapak/Ibu sudah melakukan pembayaran, mohon abaikan pesan ini. Terima kasih banyak atas kepercayaan dan kerjasamanya bersama TOYA+.';

        return 'https://wa.me/'.$cleanPhone.'?text='.rawurlencode($message);
    }

    /**
     * Label metode pengiriman.
     */
    public function deliveryMethodLabel(): string
    {
        return $this->delivery_method === 'diantar' ? 'Diantar Kurir' : 'Ambil Sendiri';
    }

    /**
     * Ringkasan teks produk yang dipesan.
     */
    public function productSummaryText(): string
    {
        if ($this->isFreeOrder()) {
            $qty = (int) ($this->qty_isi_ulang ?: ($this->quantity ?: 1));

            return $qty.' galon Isi Ulang (Free)';
        }

        $parts = [];

        if ($this->qty_isi_ulang > 0) {
            $parts[] = $this->qty_isi_ulang.' galon Isi Ulang (Rp '.number_format($this->qty_isi_ulang * $this->historicalPriceIsiUlang(), 0, ',', '.').')';
        }

        if ($this->qty_galon_baru > 0) {
            $parts[] = $this->qty_galon_baru.' galon Beli Kemasan [isi + sewa galon] (Rp '.number_format($this->qty_galon_baru * $this->historicalPriceGalonBaru(), 0, ',', '.').')';
        }

        if (empty($parts)) {
            $label = $this->product_type === 'galon_baru' ? 'Beli Kemasan (isi + sewa galon)' : 'Air Isi Ulang';
            $parts[] = $this->quantity.' galon '.$label;
        }

        return implode(' + ', $parts);
    }

    /**
     * Alias untuk productSummaryText.
     */
    public function productSummary(): string
    {
        return $this->productSummaryText();
    }

    /**
     * Menghasilkan pesan WhatsApp siap kirim untuk pesanan ini (dari pelanggan ke admin).
     */
    public function whatsappMessage(): string
    {
        $deliveryName = $this->delivery_method === 'diantar'
            ? 'Diantar ke alamat'
            : 'Ambil sendiri di depot';

        $paymentNames = [
            'cod' => 'Bayar di Tempat (COD)',
            'transfer' => 'Transfer Bank',
            'qris' => 'QRIS',
        ];

        $addressLine = $this->delivery_method === 'diantar'
            ? trim(($this->service_area ? '['.$this->service_area.'] ' : '').($this->address ?? '-'))
            : 'Ambil sendiri di depot';

        if ($this->delivery_method !== 'diantar') {
            $shippingLabel = 'Rp 0 (Ambil Sendiri)';
        } elseif ($this->shipping_cost === 0) {
            $shippingLabel = 'GRATIS (Promo ≥ '.self::freeShippingMinQty().' galon)';
        } else {
            $shippingLabel = 'Rp '.number_format($this->shipping_cost, 0, ',', '.');
        }

        $productLines = ['*RINCIAN PRODUK*'];
        if ($this->qty_isi_ulang > 0) {
            $subIsi = $this->qty_isi_ulang * $this->historicalPriceIsiUlang();
            $productLines[] = '- Isi Ulang : '.$this->qty_isi_ulang.' galon x Rp '.number_format($this->historicalPriceIsiUlang(), 0, ',', '.').' = Rp '.number_format($subIsi, 0, ',', '.');
        }
        if ($this->qty_galon_baru > 0) {
            $subBaru = $this->qty_galon_baru * $this->historicalPriceGalonBaru();
            $productLines[] = '- Beli Kemasan (isi + sewa galon) : '.$this->qty_galon_baru.' galon x Rp '.number_format($this->historicalPriceGalonBaru(), 0, ',', '.').' = Rp '.number_format($subBaru, 0, ',', '.');
        }
        if ($this->qty_isi_ulang === 0 && $this->qty_galon_baru === 0) {
            $productLines[] = '- Jumlah : '.$this->quantity.' galon';
        }
        $productLines[] = 'Total Galon : '.$this->quantity.' galon';
        $productLines[] = 'Ongkir      : '.$shippingLabel;
        $productLines[] = '*Total Bayar: Rp '.number_format($this->total, 0, ',', '.').'*';

        if ($this->qty_isi_ulang > 0) {
            $productLines[] = '_Ketentuan: '.$this->qty_isi_ulang.' galon kosong diambil/ditukar saat '.($this->delivery_method === 'diantar' ? 'pengantaran' : 'pengambilan di depot').'._';
        }

        $deliveryLines = [
            '*PENGIRIMAN*',
            'Metode      : '.$deliveryName,
            'Area Layanan: '.($this->delivery_method === 'diantar' ? ($this->service_area ?: '-') : 'Depot TOYA+'),
            'Alamat      : '.$addressLine,
        ];

        if ($this->delivery_method === 'diantar') {
            $deliveryLines[] = 'Patokan     : '.($this->landmark ?: '-');
            if (! empty($this->maps_link)) {
                $deliveryLines[] = 'Lokasi Maps : '.$this->maps_link;
            }
            $deliveryLines[] = 'Tgl Kirim   : '.($this->delivery_date ? $this->delivery_date->format('d/m/Y') : 'Hari ini');
        } else {
            $deliveryLines[] = 'Tgl Ambil   : '.($this->delivery_date ? $this->delivery_date->format('d/m/Y') : 'Hari ini');
        }

        $bank = self::bankInfo();
        $paymentLines = [
            '*PEMBAYARAN*',
            'Metode      : '.($paymentNames[$this->payment_method] ?? $this->payment_method),
        ];

        if ($this->payment_method === 'transfer') {
            $paymentLines[] = 'Rekening    : '.$bank['bank_name'].' '.$bank['account_number'].' a.n. '.$bank['account_holder'];
            $paymentLines[] = '_Bukti transfer akan dikirimkan melalui ruang percakapan ini._';
        } elseif ($this->payment_method === 'qris') {
            $paymentLines[] = 'Info QRIS   : Pembayaran via Scan QRIS TOYA+';
            $paymentLines[] = '_Bukti pembayaran QRIS akan dikirimkan melalui ruang percakapan ini._';
        }

        return implode("\n", array_merge([
            '*PESANAN BARU TOYA+*',
            '',
            '*DETAIL PESANAN*',
            'No. Pesanan : '.$this->order_number,
            'Nama        : '.$this->customer_name,
            'WA Pelanggan: '.$this->customer_phone,
            '',
        ], $productLines, [''], $deliveryLines, [''], $paymentLines, [
            '',
            'Catatan     : '.($this->notes ?: '-'),
            '',
            '_Mohon konfirmasi pesanan ini. Terima kasih._',
        ]));
    }

    /**
     * Menghasilkan URL wa.me ke nomor admin.
     */
    public function whatsappUrl(): ?string
    {
        $rawAdmin = (string) Setting::getValue('admin_wa', env('TOYA_ADMIN_WA', ''));
        $adminWhatsApp = self::normalizePhone($rawAdmin);

        if (empty($adminWhatsApp)) {
            return null;
        }

        return 'https://wa.me/'.$adminWhatsApp.'?text='.urlencode($this->whatsappMessage());
    }

    /**
     * Tombol 1: Hubungi Pelanggan via WhatsApp (draft konfirmasi sesuai spesifikasi Bagian 5).
     */
    public function adminConfirmationWhatsappUrl(): string
    {
        $phone = self::normalizePhone((string) $this->customer_phone);
        $tpl = (string) Setting::getValue('wa_tpl_confirm', '');

        if (! empty($tpl)) {
            $message = str_replace(
                ['{nama}', '{kode}', '{rincian}', '{total}', '{tanggal}', '{alamat}'],
                [
                    $this->customer_name ?: 'Pelanggan',
                    $this->order_number,
                    $this->productSummary(),
                    number_format($this->total, 0, ',', '.'),
                    $this->created_at?->translatedFormat('d F Y') ?? now()->translatedFormat('d F Y'),
                    $this->address ?: ($this->service_area ?: '-'),
                ],
                $tpl
            );
        } else {
            $message = "Halo, Kak. Kami dari TOYA ingin mengonfirmasi pesanan nomor {$this->order_number}. Pesanan Kakak sedang kami tindak lanjuti. Terima kasih telah memilih TOYA.";
        }

        return 'https://wa.me/'.$phone.'?text='.urlencode($message);
    }

    /**
     * Tombol 2: Kirim Informasi Status (draft berdasarkan status pesanan saat ini).
     */
    public function adminStatusWhatsappUrl(): string
    {
        $phone = self::normalizePhone((string) $this->customer_phone);
        $statusLabel = $this->statusLabel();

        if ($this->status === 'dikirim' && ! empty(Setting::getValue('wa_tpl_delivering'))) {
            $message = str_replace(
                ['{nama}', '{kode}', '{rincian}', '{total}', '{alamat}', '{metode_bayar}'],
                [
                    $this->customer_name ?: 'Pelanggan',
                    $this->order_number,
                    $this->productSummary(),
                    number_format($this->total, 0, ',', '.'),
                    $this->address ?: ($this->service_area ?: '-'),
                    $this->payment_method === 'cod' ? 'COD / Bayar di Tempat' : ucfirst($this->payment_method ?? 'Tunai'),
                ],
                (string) Setting::getValue('wa_tpl_delivering')
            );

            return 'https://wa.me/'.$phone.'?text='.urlencode($message);
        }

        if ($this->status === 'selesai' && ! empty(Setting::getValue('wa_tpl_completed'))) {
            $message = str_replace(
                ['{nama}', '{kode}', '{total}'],
                [
                    $this->customer_name ?: 'Pelanggan',
                    $this->order_number,
                    number_format($this->total, 0, ',', '.'),
                ],
                (string) Setting::getValue('wa_tpl_completed')
            );

            return 'https://wa.me/'.$phone.'?text='.urlencode($message);
        }

        $detailStatus = match ($this->status) {
            'menunggu_konfirmasi' => "Pesanan Kakak telah kami terima di sistem dengan status *{$statusLabel}* dan segera kami periksa.",
            'dikonfirmasi' => "Pesanan Kakak telah *{$statusLabel}*. Total pembayaran sebesar Rp ".number_format($this->total, 0, ',', '.').'.',
            'diproses' => "Pesanan Kakak saat ini sedang *{$statusLabel}* (disiapkan di depot TOYA).",
            'dikirim' => "Pesanan Kakak saat ini *{$statusLabel}* oleh kurir kami menuju alamat tujuan. Mohon menyiapkan galon kosong jika memesan isi ulang.",
            'selesai' => "Pesanan Kakak telah *{$statusLabel}*. Terima kasih atas kepercayaan Kakak memilih air minum TOYA.",
            'dibatalkan' => "Pesanan Kakak dengan nomor {$this->order_number} berstatus *{$statusLabel}*".($this->cancel_reason ? " ({$this->cancel_reason})." : '.'),
            default => "Status pesanan Kakak saat ini: *{$statusLabel}*.",
        };

        $message = "Halo, Kak {$this->customer_name}. Kami dari TOYA menginformasikan pembaruan untuk pesanan nomor {$this->order_number}.\n\n{$detailStatus}\n\nTerima kasih telah memilih TOYA.";

        return 'https://wa.me/'.$phone.'?text='.urlencode($message);
    }

    /**
     * Alias kompatibilitas untuk pemanggilan lama.
     */
    public function customerWhatsappUrl(string $templateType = 'confirm'): string
    {
        return $templateType === 'confirm'
            ? $this->adminConfirmationWhatsappUrl()
            : $this->adminStatusWhatsappUrl();
    }

    /**
     * Nama petugas / kasir yang memproses pesanan.
     */
    public function operatorName(): string
    {
        if (! empty($this->cashier_name)) {
            return $this->cashier_name;
        }

        if (auth()->check() && ! empty(auth()->user()->name)) {
            return auth()->user()->name;
        }

        try {
            if ($this->relationLoaded('statusHistories') || method_exists($this, 'statusHistories')) {
                $histName = $this->statusHistories()->whereNotNull('changed_by')->value('changed_by');
                if (! empty($histName)) {
                    return $histName;
                }
            }
        } catch (\Throwable) {
        }

        return 'Admin TOYA+';
    }

    /**
     * Menghasilkan nomor nota berurutan sesuai format: NOTA/TOYA/YYYY/MM/XXXX
     * Dibuat otomatis saat pesanan Selesai atau Lunas, atau saat dicetak/dikirim.
     */
    public function generateInvoiceNumber(?string $operatorName = null): string
    {
        if (! empty($this->invoice_number)) {
            if ($operatorName && empty($this->cashier_name)) {
                $this->updateQuietly(['cashier_name' => $operatorName]);
            }

            return $this->invoice_number;
        }

        $yearMonth = now()->format('Y/m');
        $prefix = "NOTA/TOYA/{$yearMonth}/";

        // Ambil nomor urut tertinggi pada bulan & tahun berjalan
        $latest = self::where('invoice_number', 'LIKE', $prefix.'%')
            ->orderByDesc('invoice_number')
            ->value('invoice_number');

        $nextSeq = 1;
        if ($latest && preg_match('/\/(\d{4,})$/', $latest, $matches)) {
            $nextSeq = ((int) $matches[1]) + 1;
        }

        $invoiceNumber = $prefix.str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);

        $invoiceDate = $this->invoice_date
            ? $this->invoice_date->toDateString()
            : ($this->created_at ? $this->created_at->toDateString() : now()->toDateString());

        $upd = [
            'invoice_number' => $invoiceNumber,
            'invoice_date' => $invoiceDate,
        ];

        $effectiveCashier = $operatorName ?: (auth()->check() ? auth()->user()->name : null);
        if ($effectiveCashier) {
            $upd['cashier_name'] = $effectiveCashier;
        }

        $this->update($upd);

        return $invoiceNumber;
    }

    /**
     * Memastikan pesanan telah memiliki nomor nota (jika belum, otomatis di-generate).
     */
    public function ensureInvoiceNumber(?string $operatorName = null): string
    {
        return $this->invoice_number ?: $this->generateInvoiceNumber($operatorName);
    }

    /**
     * Menghasilkan teks Nota Penjualan Galon siap kirim ke WhatsApp pelanggan
     * sesuai spesifikasi Bagian 6 (Nota).
     */
    public function whatsappNotaMessage(?string $operatorName = null): string
    {
        $invNum = $this->ensureInvoiceNumber($operatorName);
        $dateStr = $this->invoice_date
            ? $this->invoice_date->format('d-m-Y')
            : ($this->created_at ? $this->created_at->format('d-m-Y') : now()->format('d-m-Y'));
        $customer = $this->customer_name ?: 'Pelanggan TOYA+';
        $petugas = $operatorName ?: $this->operatorName();

        $divider = '------------------------------------------';

        $lines = [];
        $lines[] = '*TOYA+*';
        $lines[] = '*Nota Penjualan Galon*';
        $lines[] = $divider;
        $lines[] = 'No Nota : '.$invNum;
        $lines[] = 'Tanggal : '.$dateStr;
        $lines[] = 'Pelanggan: '.$customer;
        if ($this->delivery_method === 'diantar' && $this->courier_name && $this->courier_name !== 'Belum ditentukan') {
            $lines[] = 'Pengantar: '.$this->courier_name;
        }
        $lines[] = $divider;

        // Rincian Item (Isi Ulang, Beli Kemasan, dll)
        $hasDetailedItems = false;
        $priceIsiUlang = self::currentPriceIsiUlang();
        $priceGalonBaru = self::currentPriceGalonBaru();

        if ($this->qty_isi_ulang > 0) {
            $hasDetailedItems = true;
            $subtotalIsi = $this->qty_isi_ulang * $priceIsiUlang;
            $lines[] = sprintf(
                'Isi Ulang    %d x %-9s = %s',
                $this->qty_isi_ulang,
                number_format($priceIsiUlang, 0, ',', '.'),
                number_format($subtotalIsi, 0, ',', '.')
            );
        }

        if ($this->qty_galon_baru > 0) {
            $hasDetailedItems = true;
            $subtotalBaru = $this->qty_galon_baru * $priceGalonBaru;
            $lines[] = sprintf(
                'Beli Kemasan %d x %-9s = %s',
                $this->qty_galon_baru,
                number_format($priceGalonBaru, 0, ',', '.'),
                number_format($subtotalBaru, 0, ',', '.')
            );
        }

        if (! $hasDetailedItems) {
            $subtotal = max(0, $this->total - $this->shipping_cost);
            $lines[] = sprintf(
                '%-12s %d x %-9s = %s',
                $this->productSummaryText(),
                $this->quantity,
                number_format($this->unit_price, 0, ',', '.'),
                number_format($subtotal, 0, ',', '.')
            );
        }

        $lines[] = sprintf('Ongkir                     =  %s', number_format($this->shipping_cost, 0, ',', '.'));
        $lines[] = $divider;
        $lines[] = sprintf('*TOTAL                      = %s*', number_format($this->total, 0, ',', '.'));

        $payMethod = match ($this->payment_method) {
            'cod' => 'COD',
            'transfer' => 'TRANSFER',
            'qris' => 'QRIS',
            'tunai' => 'TUNAI',
            'piutang' => 'PIUTANG',
            default => strtoupper((string) ($this->payment_method ?? 'COD')),
        };
        $payStatus = $this->payment_status === 'lunas' ? 'LUNAS' : strtoupper($this->paymentStatusLabel());

        $lines[] = sprintf('Bayar : %-11s Status : %s', $payMethod, $payStatus);
        $lines[] = 'Petugas: '.$petugas;
        if ($this->delivery_method === 'diantar' && $this->courier_name && $this->courier_name !== 'Belum ditentukan') {
            $lines[] = 'Kurir  : '.$this->courier_name;
        }
        $lines[] = '';
        $lines[] = 'Terimakasih telah memilih toya';

        return implode("\n", $lines);
    }

    /**
     * Link WhatsApp direct wa.me untuk mengirim nota penjualan ke pelanggan.
     */
    public function whatsappNotaUrl(?string $operatorName = null): string
    {
        $phone = $this->resolvedRealPhone() ?? '';
        $msg = $this->whatsappNotaMessage($operatorName);

        return 'https://wa.me/'.$phone.'?text='.urlencode($msg);
    }
}
