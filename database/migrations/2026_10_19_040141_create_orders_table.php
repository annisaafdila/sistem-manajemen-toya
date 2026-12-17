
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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();

            // Nomor pesanan
            $table->string('order_number')->unique();

            // Data pelanggan
            $table->string('customer_name');
            $table->string('customer_phone', 20)->index();
            $table->string('service_area')->nullable();
            $table->text('address')->nullable();
            $table->string('landmark')->nullable();
            $table->string('maps_link', 500)->nullable();
            $table->text('notes')->nullable();

            // Detail produk
            $table->string('product_type')->default('isi_ulang');
            $table->unsignedInteger('qty_isi_ulang')->default(0);
            $table->unsignedInteger('qty_galon_baru')->default(0);
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('unit_price')->default(0);
            $table->unsignedBigInteger('shipping_cost')->default(0);
            $table->unsignedBigInteger('total');

            // Pengiriman dan pembayaran
            $table->string('delivery_method');
            $table->date('delivery_date')->nullable();
            $table->string('payment_method');

            // Status pesanan
            $table->string('status')
                ->default('menunggu_konfirmasi');

            $table->string('payment_status')
                ->default('belum_dibayar');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
