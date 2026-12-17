<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('customers', 'customer_code')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->string('customer_code', 20)->nullable()->unique()->after('id');
            });
        }

        // Backfill kode unik pelanggan untuk pelanggan yang sudah ada.
        $customers = DB::table('customers')
            ->select('id', 'phone', 'customer_code')
            ->orderBy('id')
            ->get();

        $nextSeq = 1;
        foreach ($customers as $cust) {
            if (! empty($cust->customer_code)) {
                if (preg_match('/^PLG-(\d+)$/', (string) $cust->customer_code, $m)) {
                    $nextSeq = max($nextSeq, ((int) $m[1]) + 1);
                }

                continue;
            }

            $code = 'PLG-'.str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
            $nextSeq++;

            DB::table('customers')
                ->where('id', $cust->id)
                ->update(['customer_code' => $code]);

            if (! empty($cust->phone) && Schema::hasColumn('orders', 'customer_id')) {
                DB::table('orders')
                    ->whereNull('customer_id')
                    ->where('customer_phone', $cust->phone)
                    ->update(['customer_id' => $cust->id]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('customers', 'customer_code')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->dropUnique(['customer_code']);
                $table->dropColumn('customer_code');
            });
        }
    }
};
