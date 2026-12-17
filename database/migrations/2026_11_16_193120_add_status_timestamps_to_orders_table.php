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
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'processed_at')) {
                $table->timestamp('processed_at')->nullable()->after('status');
            }
            if (! Schema::hasColumn('orders', 'shipped_at')) {
                $table->timestamp('shipped_at')->nullable()->after('processed_at');
            }
            if (! Schema::hasColumn('orders', 'completed_at')) {
                $table->timestamp('completed_at')->nullable()->after('shipped_at');
            }
        });

        // Backfill timestamp dari riwayat status atau timestamp order
        try {
            if (Schema::hasTable('order_status_histories')) {
                $histories = DB::table('order_status_histories')
                    ->whereIn('status', ['diproses', 'dikirim', 'selesai'])
                    ->orderBy('created_at', 'asc')
                    ->get();

                foreach ($histories as $h) {
                    if ($h->status === 'diproses') {
                        DB::table('orders')->where('id', $h->order_id)->whereNull('processed_at')->update(['processed_at' => $h->created_at]);
                    } elseif ($h->status === 'dikirim') {
                        DB::table('orders')->where('id', $h->order_id)->whereNull('shipped_at')->update(['shipped_at' => $h->created_at]);
                    } elseif ($h->status === 'selesai') {
                        DB::table('orders')->where('id', $h->order_id)->whereNull('completed_at')->update(['completed_at' => $h->created_at]);
                    }
                }
            }

            // Fallback untuk pesanan yang belum terisi timestamp statusnya
            DB::table('orders')
                ->whereIn('status', ['diproses', 'dikirim', 'selesai'])
                ->whereNull('processed_at')
                ->update(['processed_at' => DB::raw('created_at')]);

            DB::table('orders')
                ->whereIn('status', ['dikirim', 'selesai'])
                ->whereNull('shipped_at')
                ->update(['shipped_at' => DB::raw('updated_at')]);

            DB::table('orders')
                ->where('status', 'selesai')
                ->whereNull('completed_at')
                ->update(['completed_at' => DB::raw('updated_at')]);
        } catch (Throwable) {
            // Abaikan jika migrasi dijalankan pada database kosong
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $colsToDrop = [];
            if (Schema::hasColumn('orders', 'completed_at')) {
                $colsToDrop[] = 'completed_at';
            }
            if (Schema::hasColumn('orders', 'shipped_at')) {
                $colsToDrop[] = 'shipped_at';
            }
            if (Schema::hasColumn('orders', 'processed_at')) {
                $colsToDrop[] = 'processed_at';
            }
            if (! empty($colsToDrop)) {
                $table->dropColumn($colsToDrop);
            }
        });
    }
};
