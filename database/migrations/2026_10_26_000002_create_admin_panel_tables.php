<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Tambah kolom peran dan status pada tabel users
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'role')) {
                $table->string('role', 20)->default('owner')->after('password');
            }
            if (! Schema::hasColumn('users', 'phone')) {
                $table->string('phone', 25)->nullable()->after('role');
            }
            if (! Schema::hasColumn('users', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('phone');
            }
            if (! Schema::hasColumn('users', 'last_login_at')) {
                $table->timestamp('last_login_at')->nullable()->after('is_active');
            }
        });

        // 2. Tabel Pelanggan (customers)
        if (! Schema::hasTable('customers')) {
            Schema::create('customers', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('phone', 25)->unique();
                $table->string('service_area')->nullable();
                $table->text('address')->nullable();
                $table->string('landmark')->nullable();
                $table->string('maps_link', 500)->nullable();
                $table->text('special_notes')->nullable();
                $table->boolean('is_blocked')->default(false);
                $table->string('block_reason')->nullable();
                $table->unsignedInteger('total_orders')->default(0);
                $table->unsignedBigInteger('total_spent')->default(0);
                $table->timestamps();
            });
        }

        // 3. Tabel Produk (products) & Riwayat Harga (product_price_histories)
        if (! Schema::hasTable('products')) {
            Schema::create('products', function (Blueprint $table) {
                $table->id();
                $table->string('code', 50)->unique();
                $table->string('name');
                $table->unsignedBigInteger('price');
                $table->string('unit', 30)->default('galon');
                $table->string('price_description')->nullable();
                $table->string('photo')->nullable();
                $table->unsignedInteger('sort_order')->default(1);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('product_price_histories')) {
            Schema::create('product_price_histories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->unsignedBigInteger('old_price');
                $table->unsignedBigInteger('new_price');
                $table->string('changed_by')->nullable();
                $table->timestamps();
            });
        }

        // 4. Tabel Area Layanan (service_areas)
        if (! Schema::hasTable('service_areas')) {
            Schema::create('service_areas', function (Blueprint $table) {
                $table->id();
                $table->string('kecamatan')->default('Cilacap Utara');
                $table->string('desa');
                $table->unsignedBigInteger('shipping_cost')->default(2000);
                $table->string('delivery_schedule')->nullable()->default('Setiap Hari (07.00 - 17.00 WIB)');
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // 5. Update kolom tambahan pada tabel orders
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'customer_id')) {
                $table->unsignedBigInteger('customer_id')->nullable()->after('order_number');
            }
            if (! Schema::hasColumn('orders', 'courier_name')) {
                $table->string('courier_name', 100)->nullable()->after('delivery_date');
            }
            if (! Schema::hasColumn('orders', 'paid_at')) {
                $table->timestamp('paid_at')->nullable()->after('payment_status');
            }
            if (! Schema::hasColumn('orders', 'payment_notes')) {
                $table->string('payment_notes')->nullable()->after('paid_at');
            }
            if (! Schema::hasColumn('orders', 'cancel_reason')) {
                $table->string('cancel_reason')->nullable()->after('status');
            }
            if (! Schema::hasColumn('orders', 'is_flagged')) {
                $table->boolean('is_flagged')->default(false)->after('cancel_reason');
            }
            if (! Schema::hasColumn('orders', 'flag_note')) {
                $table->string('flag_note')->nullable()->after('is_flagged');
            }
            if (! Schema::hasColumn('orders', 'is_manual')) {
                $table->boolean('is_manual')->default(false)->after('flag_note');
            }
            if (! Schema::hasColumn('orders', 'cod_reconciled')) {
                $table->boolean('cod_reconciled')->default(false)->after('is_manual');
            }
        });

        // 6. Tabel Rincian Item Pesanan (order_items) & Riwayat Status (order_status_histories)
        if (! Schema::hasTable('order_items')) {
            Schema::create('order_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
                $table->string('product_code', 50)->nullable();
                $table->string('product_name');
                $table->unsignedInteger('quantity');
                $table->unsignedBigInteger('unit_price');
                $table->unsignedBigInteger('subtotal');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('order_status_histories')) {
            Schema::create('order_status_histories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
                $table->string('status', 40);
                $table->string('note')->nullable();
                $table->string('changed_by')->nullable();
                $table->timestamps();
            });
        }

        // 7. Tabel Log Mutasi Stok (stock_logs)
        if (! Schema::hasTable('stock_logs')) {
            Schema::create('stock_logs', function (Blueprint $table) {
                $table->id();
                $table->string('stock_type', 40); // air_siap_jual, galon_kosong
                $table->string('movement_type', 30); // masuk, keluar, penyesuaian
                $table->integer('quantity');
                $table->integer('balance_after')->default(0);
                $table->unsignedBigInteger('order_id')->nullable();
                $table->string('description')->nullable();
                $table->string('created_by')->nullable();
                $table->timestamps();
            });
        }

        // 8. Tabel Pelacakan Pinjaman Galon (gallon_loans)
        if (! Schema::hasTable('gallon_loans')) {
            Schema::create('gallon_loans', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('customer_id')->nullable();
                $table->unsignedBigInteger('order_id')->nullable();
                $table->string('customer_name');
                $table->string('customer_phone', 25)->index();
                $table->unsignedInteger('quantity_loaned');
                $table->unsignedInteger('quantity_returned')->default(0);
                $table->date('loan_date');
                $table->date('returned_date')->nullable();
                $table->string('status', 30)->default('dipinjam'); // dipinjam, sebagian_kembali, kembali
                $table->string('notes')->nullable();
                $table->timestamps();
            });
        }

        // 9. Tabel Pengeluaran Operasional (expenses)
        if (! Schema::hasTable('expenses')) {
            Schema::create('expenses', function (Blueprint $table) {
                $table->id();
                $table->string('category', 50); // listrik, bensin, bahan_baku, gaji, perawatan, lainnya
                $table->unsignedBigInteger('amount');
                $table->date('expense_date');
                $table->string('description');
                $table->string('created_by')->nullable();
                $table->timestamps();
            });
        }

        // 10. Tabel Pengaturan Sistem & Konten Website (settings)
        if (! Schema::hasTable('settings')) {
            Schema::create('settings', function (Blueprint $table) {
                $table->id();
                $table->string('key', 100)->unique();
                $table->text('value')->nullable();
                $table->string('group', 50)->default('general');
                $table->timestamps();
            });
        }

        // 11. Tabel Log Aktivitas Admin (activity_logs)
        if (! Schema::hasTable('activity_logs')) {
            Schema::create('activity_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('user_name')->default('Sistem');
                $table->string('user_role', 30)->nullable();
                $table->string('module', 50);
                $table->string('action', 100);
                $table->string('target_ref', 100)->nullable();
                $table->text('description')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('gallon_loans');
        Schema::dropIfExists('stock_logs');
        Schema::dropIfExists('order_status_histories');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('service_areas');
        Schema::dropIfExists('product_price_histories');
        Schema::dropIfExists('products');
        Schema::dropIfExists('customers');
    }
};
