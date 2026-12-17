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
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'service_area')) {
                $table->string('service_area')->nullable()->after('customer_phone');
            }
            if (! Schema::hasColumn('orders', 'landmark')) {
                $table->string('landmark')->nullable()->after('address');
            }
            if (! Schema::hasColumn('orders', 'maps_link')) {
                $table->string('maps_link', 500)->nullable()->after('landmark');
            }
            if (! Schema::hasColumn('orders', 'qty_isi_ulang')) {
                $table->unsignedInteger('qty_isi_ulang')->default(0)->after('product_type');
            }
            if (! Schema::hasColumn('orders', 'qty_galon_baru')) {
                $table->unsignedInteger('qty_galon_baru')->default(0)->after('qty_isi_ulang');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $columns = array_filter(
                ['service_area', 'landmark', 'maps_link', 'qty_isi_ulang', 'qty_galon_baru'],
                fn (string $col) => Schema::hasColumn('orders', $col)
            );

            if (! empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
