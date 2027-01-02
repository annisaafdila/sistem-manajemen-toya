<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class Setting extends Model
{
    protected $fillable = [
        'key',
        'value',
        'group',
    ];

    protected static ?array $RuntimeCache = null;

    public static function defaults(): array
    {
        return [
            'business_name' => 'TOYA+ Air Minum Berkualitas',
            'admin_wa' => (string) env('TOYA_ADMIN_WA', '6281234567890'),
            'depot_address' => (string) env('TOYA_DEPOT_ADDRESS', 'Jl. Wayu, Tritih, Cilacap'),
            'operational_hours' => (string) env('TOYA_OPERATIONAL_HOURS', '07.00 - 17.00 WIB (Setiap Hari)'),
            'delivery_estimate' => '30 - 60 menit (Area Cilacap Utara)',
            'store_is_open' => '1',
            'store_closed_message' => 'Mohon maaf, Depot TOYA+ sedang tutup sementara. Silakan hubungi WhatsApp Admin untuk jadwal pengantaran berikutnya.',
            'base_shipping_cost' => (string) Order::SHIPPING_COST,
            'free_shipping_min_qty' => (string) env('TOYA_FREE_SHIPPING_MIN_QTY', Order::FREE_SHIPPING_MIN_QTY),
            'max_daily_orders' => (string) env('TOYA_MAX_DAILY_ORDERS', Order::MAX_ORDERS_PER_PHONE_PER_DAY),
            'courier_wage_per_gallon' => '500',
            'bank_name' => (string) env('TOYA_BANK_NAME', 'BRI'),
            'bank_account' => (string) env('TOYA_BANK_ACCOUNT', '010601088448505'),
            'bank_holder' => (string) env('TOYA_BANK_HOLDER', 'Via Via Anggraeni'),
            'bank_name_2' => '',
            'bank_account_2' => '',
            'bank_holder_2' => '',
            'app_logo' => 'images/logo-toya-transparan.png',
            'qris_image' => (string) env('TOYA_QRIS_IMAGE', 'images/qris-toya.svg'),
            'payment_cod_active' => '1',
            'payment_transfer_active' => '1',
            'payment_qris_active' => '0',
            'stock_water_ready' => '120',
            'stock_empty_gallons' => '85',
            'stock_min_alert' => '20',
            'empty_gallon_terms' => 'Galon kosong diambil atau ditukar langsung oleh kurir saat pengantaran.',
            'price_note_text' => 'Isi Ulang Rp 8.000/galon (tukar galon kosong) | Beli Kemasan Rp 10.000/galon (sudah termasuk isi + sewa galon).',
            'hero_tagline' => 'Kesegaran Alami untuk Keluarga',
            'promo_banner_text' => 'Gratis Ongkos Kirim untuk pemesanan minimal 5 galon di seluruh area layanan TOYA+.',
            'receipt_header_title' => 'TOYA+ Mata Air Pegunungan',
            'receipt_address' => 'Jl. Wayu, Tritih, Cilacap',
            'receipt_phone' => '0812-0000-0000',
            'receipt_footer_note' => 'Terima kasih atas pesanan Anda! Air murni, higienis & segar.',
            'wa_tpl_confirm' => 'Halo, Kak. Kami dari TOYA ingin mengonfirmasi pesanan nomor {kode}. Pesanan Kakak sedang kami tindak lanjuti. Terima kasih telah memilih TOYA.',
            'wa_tpl_delivering' => "Halo Bapak/Ibu *{nama}*,\nPesanan TOYA+ nomor *{kode}* ({rincian}) saat ini *SEDANG DIANTAR* oleh kurir kami menuju alamat Anda ({alamat}).\n\nMohon menyiapkan galon kosong untuk ditukar dan pembayaran sejumlah *Rp {total}* ({metode_bayar}). Terima kasih.",
            'wa_tpl_completed' => "Halo Bapak/Ibu *{nama}*,\nTerima kasih! Pesanan TOYA+ nomor *{kode}* telah *SELESAI* diterima.\n\nSampai jumpa pada pemesanan isi ulang berikutnya. Sehat dan segar selalu bersama TOYA+.",
            'wa_tpl_bill' => "Halo Bapak/Ibu *{nama}*,\nPengingat pembayaran pesanan TOYA+ nomor *{kode}* sejumlah *Rp {total}* ({metode_bayar}).\n\nAlamat: {alamat}\nMohon konfirmasi jika pembayaran sudah disiapkan. Terima kasih.",
            'attendance_depot_name' => StaffAttendance::DEFAULT_DEPOT_NAME,
            'attendance_depot_lat' => (string) StaffAttendance::DEFAULT_DEPOT_LAT,
            'attendance_depot_lng' => (string) StaffAttendance::DEFAULT_DEPOT_LNG,
            'attendance_radius_meters' => (string) StaffAttendance::DEFAULT_RADIUS_METERS,
            'attendance_work_start' => StaffAttendance::DEFAULT_WORK_START,
            'attendance_work_end' => StaffAttendance::DEFAULT_WORK_END,
            'attendance_late_tolerance' => (string) StaffAttendance::DEFAULT_LATE_TOLERANCE,
            'attendance_work_days' => (string) StaffAttendance::DEFAULT_WORK_DAYS,
        ];
    }

    public static function getAllMerged(): array
    {
        if (self::$RuntimeCache !== null) {
            return self::$RuntimeCache;
        }

        $defaults = self::defaults();

        try {
            if (Schema::hasTable('settings')) {
                $dbValues = self::query()->pluck('value', 'key')->toArray();
                self::$RuntimeCache = array_merge($defaults, array_filter($dbValues, fn ($v) => $v !== null));

                return self::$RuntimeCache;
            }
        } catch (\Throwable) {
            // Fallback ke default bila database belum siap
        }

        return $defaults;
    }

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $all = self::getAllMerged();

        return $all[$key] ?? $default;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return self::getValue($key, $default);
    }

    public static function setValue(string $key, mixed $value, string $group = 'general'): void
    {
        try {
            if (Schema::hasTable('settings')) {
                self::updateOrCreate(
                    ['key' => $key],
                    ['value' => (string) $value, 'group' => $group]
                );
                self::$RuntimeCache = null;
            }
        } catch (\Throwable) {
            // Abaikan bila tabel belum dimigrasi
        }
    }

    public static function flushCache(): void
    {
        self::$RuntimeCache = null;
    }

    /**
     * Mengambil alamat depot untuk tampilan nota & struk.
     */
    public static function receiptAddress(): string
    {
        $settings = self::getAllMerged();
        $receiptAddr = trim((string) ($settings['receipt_address'] ?? ''));
        if ($receiptAddr !== '' && $receiptAddr !== 'Jl. Wayu, Tritih, Cilacap') {
            return $receiptAddr;
        }

        $depotAddr = trim((string) ($settings['depot_address'] ?? ''));
        if ($depotAddr !== '') {
            return $depotAddr;
        }

        return $receiptAddr !== '' ? $receiptAddr : 'Jl. Wayu, Tritih, Cilacap';
    }

    /**
     * Mengambil nomor telepon resmi untuk tampilan nota & struk.
     * Jika No. Telp Struk masih berisi bawaan dummy (0812-0000-0000),
     * otomatis gunakan Nomor WhatsApp Admin bila sudah diisi.
     */
    public static function receiptPhone(): string
    {
        $settings = self::getAllMerged();
        $receiptPhone = trim((string) ($settings['receipt_phone'] ?? ''));
        if ($receiptPhone !== '' && $receiptPhone !== '0812-0000-0000') {
            return $receiptPhone;
        }

        $storePhone = trim((string) ($settings['store_phone'] ?? ''));
        if ($storePhone !== '' && $storePhone !== '0812-0000-0000') {
            return $storePhone;
        }

        $adminWa = trim((string) ($settings['admin_wa'] ?? ''));
        if ($adminWa !== '' && $adminWa !== '6281234567890' && $adminWa !== '0812-0000-0000') {
            if (preg_match('/^62(\d{7,})$/', $adminWa, $m)) {
                return '0'.$m[1];
            }

            return $adminWa;
        }

        return $receiptPhone !== '' ? $receiptPhone : '0812-0000-0000';
    }

    /**
     * Mengambil pesan kaki / ucapan terima kasih untuk nota & struk.
     */
    public static function receiptFooterNote(string $fallback = 'Terimakasih telah memilih toya'): string
    {
        $settings = self::getAllMerged();
        $note = trim((string) ($settings['receipt_footer_note'] ?? ''));

        return $note !== '' ? $note : $fallback;
    }

    /**
     * Daftar pertanyaan FAQ bawaan halaman depan TOYA+.
     *
     * @return array<int, array{question: string, answer: string}>
     */
    public static function defaultFaqItems(): array
    {
        return [
            [
                'question' => 'Bagaimana cara tukar galon?',
                'answer' => 'Siapkan galon kosong Anda. Kurir kami menukarnya dengan galon berisi saat mengantar — Anda cukup membayar harga isi ulang (Rp 8.000).',
            ],
            [
                'question' => 'Bayarnya bagaimana?',
                'answer' => 'Tunai saat barang sampai (COD), transfer, atau QRIS. Pembayaran dilakukan setelah pesanan dikonfirmasi lewat WhatsApp.',
            ],
            [
                'question' => 'Berapa lama diantar?',
                'answer' => 'Pesanan yang masuk sebelum 17.00 WIB diantar di hari yang sama, pada jam antar Senin–Sabtu.',
            ],
            [
                'question' => 'Area mana saja yang dilayani?',
                'answer' => 'Kecamatan Cilacap Utara dan sekitarnya. Gratis ongkir dalam radius 5 km (minimal 5 galon); di luar itu ongkir dikonfirmasi lewat WhatsApp.',
            ],
            [
                'question' => 'Bisa langganan?',
                'answer' => 'Bisa. Anda bisa memesan secara rutin untuk kebutuhan keluarga atau kantor, lalu hari dan jam antar kita sepakati lewat WhatsApp.',
            ],
            [
                'question' => 'Kalau galon rusak atau pecah?',
                'answer' => 'Beri tahu kami lewat WhatsApp saat pesan. Galon yang retak tidak bisa diisi ulang demi kebersihan — Anda bisa memilih Beli Kemasan Baru (Rp 10.000).',
            ],
        ];
    }

    /**
     * Ambil daftar FAQ tersimpan di pengaturan toko (fallback ke bawaan jika belum pernah diatur).
     *
     * @return array<int, array{question: string, answer: string}>
     */
    public static function faqItems(): array
    {
        $raw = self::getValue('faq_items');
        if (is_string($raw) && trim($raw) !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $clean = [];
                foreach ($decoded as $item) {
                    if (! is_array($item)) {
                        continue;
                    }
                    $q = trim((string) ($item['question'] ?? ''));
                    $a = trim((string) ($item['answer'] ?? ''));
                    if ($q !== '' && $a !== '') {
                        $clean[] = ['question' => $q, 'answer' => $a];
                    }
                }

                return $clean;
            }
        }

        return self::defaultFaqItems();
    }

    /**
     * Daftar kolom isian bawaan pada Formulir Pesanan pelanggan.
     *
     * @return array<int, array{key: string, label: string, placeholder: string, type: string, required: bool, is_core: bool}>
     */
    public static function defaultOrderFormFields(): array
    {
        return [
            [
                'key' => 'customer_name',
                'label' => 'Nama',
                'placeholder' => 'Nama lengkap Anda',
                'type' => 'text',
                'required' => true,
                'is_core' => true,
            ],
            [
                'key' => 'customer_phone',
                'label' => 'Nomor WhatsApp',
                'placeholder' => 'Contoh: 081234567890',
                'type' => 'tel',
                'required' => true,
                'is_core' => true,
            ],
            [
                'key' => 'address',
                'label' => 'Alamat antar',
                'placeholder' => 'Jalan, nomor rumah, patokan',
                'type' => 'textarea',
                'required' => true,
                'is_core' => true,
            ],
            [
                'key' => 'landmark',
                'label' => 'Patokan rumah',
                'placeholder' => 'Mis. pagar hitam, depan masjid',
                'type' => 'text',
                'required' => false,
                'is_core' => false,
            ],
            [
                'key' => 'delivery_date',
                'label' => 'Tanggal antar',
                'placeholder' => '',
                'type' => 'date',
                'required' => false,
                'is_core' => false,
            ],
            [
                'key' => 'notes',
                'label' => 'Catatan pesanan',
                'placeholder' => 'Mis. antar sore, titip di teras',
                'type' => 'textarea',
                'required' => false,
                'is_core' => false,
            ],
        ];
    }

    /**
     * Ambil daftar kolom Formulir Pesanan tersimpan di pengaturan toko.
     *
     * @return array<int, array{key: string, label: string, placeholder: string, type: string, required: bool, is_core: bool}>
     */
    public static function orderFormFields(): array
    {
        $raw = self::getValue('order_form_fields');
        if (is_string($raw) && trim($raw) !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded) && ! empty($decoded)) {
                $coreKeys = ['customer_name', 'customer_phone', 'address'];
                $clean = [];
                foreach ($decoded as $item) {
                    if (! is_array($item)) {
                        continue;
                    }
                    $key = preg_replace('/[^a-z0-9_]/', '_', strtolower(trim((string) ($item['key'] ?? '')))) ?? '';
                    $label = trim((string) ($item['label'] ?? ''));
                    if ($key === '' || $label === '') {
                        continue;
                    }
                    $type = in_array((string) ($item['type'] ?? 'text'), ['text', 'tel', 'number', 'textarea', 'date'], true)
                        ? (string) $item['type']
                        : 'text';
                    $isCore = in_array($key, $coreKeys, true);
                    $clean[] = [
                        'key' => $key,
                        'label' => $label,
                        'placeholder' => trim((string) ($item['placeholder'] ?? '')),
                        'type' => $type,
                        'required' => $isCore ? true : (bool) ($item['required'] ?? false),
                        'is_core' => $isCore,
                    ];
                }

                if (! empty($clean)) {
                    return $clean;
                }
            }
        }

        return self::defaultOrderFormFields();
    }
}
