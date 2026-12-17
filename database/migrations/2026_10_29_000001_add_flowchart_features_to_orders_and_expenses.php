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
                if (! Schema::hasColumn('orders', 'order_source')) {
                    $table->string('order_source', 30)->default('website')->after('is_manual');
                }
                if (! Schema::hasColumn('orders', 'paid_amount')) {
                    $table->unsignedBigInteger('paid_amount')->default(0)->after('payment_status');
                }
            });
        }

        if (Schema::hasTable('expenses')) {
            Schema::table('expenses', function (Blueprint $table) {
                if (! Schema::hasColumn('expenses', 'receipt_path')) {
                    $table->string('receipt_path', 500)->nullable()->after('description');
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
                if (Schema::hasColumn('orders', 'order_source')) {
                    $table->dropColumn('order_source');
                }
                if (Schema::hasColumn('orders', 'paid_amount')) {
                    $table->dropColumn('paid_amount');
                }
            });
        }

        if (Schema::hasTable('expenses')) {
            Schema::table('expenses', function (Blueprint $table) {
                if (Schema::hasColumn('expenses', 'receipt_path')) {
                    $table->dropColumn('receipt_path');
                }
            });
        }
    }
};
