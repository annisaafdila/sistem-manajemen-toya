<?php

namespace App\Support;

use App\Models\Courier;
use App\Models\Income;
use App\Models\InventoryItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\ServiceArea;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class AdminBootstrap
{
    /**
     * Memastikan tabel migrasi, akun admin awal, produk awal,
     * area layanan awal, dan pengaturan dasar tersedia di database.
     */
    public static function ensureCatalogAndSettings(): void
    {
        try {
            // Jika tabel pendukung admin belum dimigrasi, jalankan migrate otomatis secara aman
            if (
                ! Schema::hasTable('users') ||
                ! Schema::hasTable('products') ||
                ! Schema::hasTable('orders') ||
                ! Schema::hasColumn('orders', 'qty_isi_ulang') ||
                ! Schema::hasColumn('orders', 'customer_id') ||
                ! Schema::hasColumn('orders', 'order_source') ||
                ! Schema::hasColumn('orders', 'landmark') ||
                ! Schema::hasColumn('orders', 'maps_link') ||
                ! Schema::hasColumn('expenses', 'receipt_path') ||
                (Schema::hasTable('activity_logs') && ! Schema::hasColumn('activity_logs', 'obstacle')) ||
                (Schema::hasTable('customers') && ! Schema::hasColumn('customers', 'last_reminded_at'))
            ) {
                try {
                    Artisan::call('migrate', ['--force' => true]);
                } catch (\Throwable) {
                }
            }

            if (Schema::hasTable('users') && User::count() === 0) {
                $hasRole = Schema::hasColumn('users', 'role');
                $adminEmail = (string) env('ADMIN_EMAIL', 'admin@toya.id');
                $adminPass = (string) env('ADMIN_PASSWORD', 'admin123');

                $defaultAccounts = [
                    [
                        'email' => $adminEmail,
                        'name' => (string) env('ADMIN_NAME', 'Admin TOYA'),
                        'pass' => $adminPass,
                        'role' => 'admin',
                    ],
                    [
                        'email' => 'admin@toyaplus.id',
                        'name' => 'Admin TOYA+',
                        'pass' => 'admin123',
                        'role' => 'admin',
                    ],
                    [
                        'email' => 'owner@toyaplus.id',
                        'name' => 'Owner TOYA+',
                        'pass' => 'admin123',
                        'role' => 'admin',
                    ],
                    [
                        'email' => 'manager@toyaplus.id',
                        'name' => 'Manager TOYA+',
                        'pass' => 'manager123',
                        'role' => 'manager',
                    ],
                    [
                        'email' => 'staff@toyaplus.id',
                        'name' => 'Dedi',
                        'pass' => 'staff123',
                        'role' => 'staff',
                    ],
                    [
                        'email' => 'kasir@toyaplus.id',
                        'name' => 'Rini',
                        'pass' => 'kasir123',
                        'role' => 'kasir',
                    ],
                ];

                foreach ($defaultAccounts as $acc) {
                    $attrs = [
                        'name' => $acc['name'],
                        'email' => $acc['email'],
                        'password' => Hash::make($acc['pass']),
                    ];
                    if ($hasRole) {
                        $attrs['role'] = $acc['role'];
                        $attrs['is_active'] = true;
                    }
                    User::create($attrs);
                }
            }

            if (Schema::hasTable('products') && Product::count() === 0) {
                Product::create([
                    'code' => 'isi_ulang',
                    'name' => 'Isi Ulang Air Galon',
                    'price' => Order::PRICE_ISI_ULANG,
                    'unit' => 'galon',
                    'price_description' => 'Isi ulang air minum galon 19 liter dengan penukaran galon kosong.',
                    'photo' => 'images/design 4.png',
                    'sort_order' => 1,
                    'is_active' => true,
                ]);

                Product::create([
                    'code' => 'galon_baru',
                    'name' => 'Beli Kemasan Galon',
                    'price' => Order::PRICE_GALON_BARU,
                    'unit' => 'galon',
                    'price_description' => 'Sudah termasuk isi air dan sewa galon. Galon dikembalikan saat isi ulang berikutnya sesuai ketentuan TOYA.',
                    'photo' => 'images/design 4.png',
                    'sort_order' => 2,
                    'is_active' => true,
                ]);
            }

            if (Schema::hasTable('inventory_items') && ! Setting::getValue('inventory_items_seeded_once')) {
                if (InventoryItem::count() === 0) {
                    foreach (InventoryItem::defaultItems() as $itemData) {
                        InventoryItem::create($itemData);
                    }
                }
                Setting::setValue('inventory_items_seeded_once', '1');
            }

            if (Schema::hasTable('couriers') && ! Setting::getValue('couriers_seeded_once')) {
                if (Courier::count() === 0) {
                    foreach (Courier::defaultCouriers() as $courierData) {
                        Courier::create($courierData);
                    }
                }
                Setting::setValue('couriers_seeded_once', '1');
            }

            Courier::syncAllMissingUserAccounts();

            if (Schema::hasTable('agents') && ! Setting::getValue('agents_seeded_once')) {
                Setting::setValue('agents_seeded_once', '1');
            }

            if (Schema::hasTable('incomes') && ! Setting::getValue('incomes_seeded_once')) {
                if (Income::count() === 0) {
                    Income::create([
                        'income_date' => now()->toDateString(),
                        'category' => 'tutup_segel',
                        'description' => 'Penjualan 100 pcs tutup & segel galon cadangan',
                        'amount' => 25000,
                        'payment_method' => 'tunai',
                        'created_by' => 'Admin TOYA',
                    ]);
                    Income::create([
                        'income_date' => now()->subDay()->toDateString(),
                        'category' => 'cuci_toren',
                        'description' => 'Jasa cuci dan sterilisasi toren penampungan air Pak RW',
                        'amount' => 150000,
                        'payment_method' => 'transfer',
                        'created_by' => 'Admin TOYA',
                    ]);
                }
                Setting::setValue('incomes_seeded_once', '1');
            }

            if (Schema::hasTable('service_areas') && ServiceArea::count() === 0) {
                $defaultDesas = [
                    'Desa Sukamaju',
                    'Desa Sukamakmur',
                    'Desa Mekarsari',
                    'Desa Karanganyar',
                    'Area Sekitar Depot (Radius ≤ 3 km)',
                ];

                foreach ($defaultDesas as $desa) {
                    ServiceArea::create([
                        'kecamatan' => 'Cilacap Utara',
                        'desa' => $desa,
                        'shipping_cost' => Order::SHIPPING_COST,
                        'delivery_schedule' => 'Setiap Hari (07.00 - 17.00 WIB)',
                        'is_active' => true,
                    ]);
                }
            }

            if (Schema::hasTable('settings') && Setting::count() === 0) {
                foreach (Setting::defaults() as $key => $val) {
                    Setting::create([
                        'key' => $key,
                        'value' => (string) $val,
                        'group' => 'general',
                    ]);
                }
                Setting::flushCache();
            }

            // Seed 2 data contoh pesanan baru menunggu konfirmasi (Bu Lilis & Pak Dede)
            if (Schema::hasTable('orders') && ! app()->runningUnitTests() && ! Setting::getValue('sample_incoming_orders_seeded')) {
                if (Order::where('status', 'menunggu_konfirmasi')->count() === 0) {
                    Order::create([
                        'order_number' => 'TY-'.now()->format('Ymd').'-LILIS1',
                        'customer_name' => 'Bu Lilis',
                        'customer_phone' => '0856-1234-5501',
                        'quantity' => 3,
                        'qty_isi_ulang' => 3,
                        'qty_galon_baru' => 0,
                        'unit_price' => 7000,
                        'shipping_cost' => 0,
                        'total' => 21000,
                        'delivery_method' => 'diantar',
                        'service_area' => 'Dusun 2',
                        'address' => 'Dusun 2, RT 02 / RW 01',
                        'payment_method' => 'transfer',
                        'payment_status' => 'belum_dibayar',
                        'status' => 'menunggu_konfirmasi',
                        'order_source' => 'website',
                        'notes' => 'Tolong antar sore',
                        'created_at' => now()->subMinutes(25),
                        'updated_at' => now()->subMinutes(25),
                    ]);

                    Order::create([
                        'order_number' => 'TY-'.now()->format('Ymd').'-DEDE02',
                        'customer_name' => 'Pak Dede',
                        'customer_phone' => '0813-2200-4412',
                        'quantity' => 2,
                        'qty_isi_ulang' => 2,
                        'qty_galon_baru' => 0,
                        'unit_price' => 7000,
                        'shipping_cost' => 2000,
                        'total' => 16000,
                        'delivery_method' => 'diantar',
                        'service_area' => 'Dusun 2',
                        'address' => 'Dusun 2 Gang Melati',
                        'payment_method' => 'tunai',
                        'payment_status' => 'belum_dibayar',
                        'status' => 'menunggu_konfirmasi',
                        'order_source' => 'whatsapp',
                        'created_at' => now()->subMinutes(12),
                        'updated_at' => now()->subMinutes(12),
                    ]);
                }
                Setting::setValue('sample_incoming_orders_seeded', '1', 'general');
            }
        } catch (\Throwable) {
            // Abaikan bila koneksi DB belum aktif
        }
    }

    public static function ensureDefaultData(): void
    {
        self::ensureCatalogAndSettings();
    }
}
