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
        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                if (! Schema::hasColumn('orders', 'invoice_number')) {
                    $table->string('invoice_number', 50)->nullable()->unique()->after('order_number');
                }
                if (! Schema::hasColumn('orders', 'invoice_date')) {
                    $table->date('invoice_date')->nullable()->after('invoice_number');
                }
                if (! Schema::hasColumn('orders', 'cashier_name')) {
                    $table->string('cashier_name', 100)->nullable()->after('courier_name');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                if (Schema::hasColumn('orders', 'invoice_number')) {
                    $table->dropColumn('invoice_number');
                }
                if (Schema::hasColumn('orders', 'invoice_date')) {
                    $table->dropColumn('invoice_date');
                }
                if (Schema::hasColumn('orders', 'cashier_name')) {
                    $table->dropColumn('cashier_name');
                }
            });
        }
    }
};
