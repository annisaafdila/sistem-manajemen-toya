<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('orders') && ! Schema::hasColumn('orders', 'import_batch_id')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->unsignedBigInteger('import_batch_id')->nullable()->after('is_imported');
                $table->index('import_batch_id');
            });
        }

        if (Schema::hasTable('expenses') && ! Schema::hasColumn('expenses', 'import_batch_id')) {
            Schema::table('expenses', function (Blueprint $table): void {
                $table->unsignedBigInteger('import_batch_id')->nullable()->after('is_imported');
                $table->index('import_batch_id');
            });
        }

        if (! Schema::hasTable('activity_logs')) {
            return;
        }

        $importLogs = DB::table('activity_logs')
            ->where('action', 'Impor Spreadsheet Penjualan')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get(['id', 'created_at']);

        if ($importLogs->isEmpty()) {
            return;
        }

        $logWindows = $importLogs
            ->filter(fn ($log): bool => ! empty($log->created_at))
            ->map(fn ($log): array => [
                'id' => (int) $log->id,
                'ts' => Carbon::parse((string) $log->created_at)->getTimestamp(),
            ])
            ->values()
            ->all();

        if (empty($logWindows)) {
            return;
        }

        if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'import_batch_id') && Schema::hasTable('order_status_histories')) {
            $histories = DB::table('order_status_histories')
                ->where('note', 'like', 'Diimpor via Spreadsheet%')
                ->get(['order_id', 'created_at']);

            $ordersByBatch = [];
            foreach ($histories as $hist) {
                if (empty($hist->created_at)) {
                    continue;
                }
                $histTs = Carbon::parse((string) $hist->created_at)->getTimestamp();
                $bestLogId = null;
                $bestDiff = PHP_INT_MAX;

                foreach ($logWindows as $lw) {
                    $diff = abs($lw['ts'] - $histTs);
                    if ($diff <= 300 && $diff < $bestDiff) {
                        $bestDiff = $diff;
                        $bestLogId = $lw['id'];
                    }
                }

                if ($bestLogId !== null) {
                    $ordersByBatch[$bestLogId][] = (int) $hist->order_id;
                }
            }

            foreach ($ordersByBatch as $batchId => $orderIds) {
                foreach (array_chunk(array_values(array_unique($orderIds)), 500) as $chunk) {
                    DB::table('orders')
                        ->whereIn('id', $chunk)
                        ->whereNull('import_batch_id')
                        ->update(['import_batch_id' => $batchId]);
                }
            }
        }

        if (Schema::hasTable('expenses') && Schema::hasColumn('expenses', 'import_batch_id') && Schema::hasColumn('expenses', 'is_imported')) {
            $expenses = DB::table('expenses')
                ->where('is_imported', true)
                ->whereNull('import_batch_id')
                ->get(['id', 'created_at']);

            $expensesByBatch = [];
            foreach ($expenses as $exp) {
                if (empty($exp->created_at)) {
                    continue;
                }
                $expTs = Carbon::parse((string) $exp->created_at)->getTimestamp();
                $bestLogId = null;
                $bestDiff = PHP_INT_MAX;

                foreach ($logWindows as $lw) {
                    $diff = abs($lw['ts'] - $expTs);
                    if ($diff <= 300 && $diff < $bestDiff) {
                        $bestDiff = $diff;
                        $bestLogId = $lw['id'];
                    }
                }

                if ($bestLogId !== null) {
                    $expensesByBatch[$bestLogId][] = (int) $exp->id;
                }
            }

            foreach ($expensesByBatch as $batchId => $expIds) {
                foreach (array_chunk(array_values(array_unique($expIds)), 500) as $chunk) {
                    DB::table('expenses')
                        ->whereIn('id', $chunk)
                        ->whereNull('import_batch_id')
                        ->update(['import_batch_id' => $batchId]);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'import_batch_id')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->dropIndex(['import_batch_id']);
                $table->dropColumn('import_batch_id');
            });
        }

        if (Schema::hasTable('expenses') && Schema::hasColumn('expenses', 'import_batch_id')) {
            Schema::table('expenses', function (Blueprint $table): void {
                $table->dropIndex(['import_batch_id']);
                $table->dropColumn('import_batch_id');
            });
        }
    }
};
