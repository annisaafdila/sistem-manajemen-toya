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
        if (! Schema::hasTable('customers')) {
            return;
        }

        try {
            Schema::table('customers', function (Blueprint $table): void {
                $table->dropUnique(['phone']);
                $table->index('phone');
            });
        } catch (Throwable) {
        }

        if (! Schema::hasColumn('customers', 'import_batch_id')) {
            Schema::table('customers', function (Blueprint $table): void {
                $table->unsignedBigInteger('import_batch_id')->nullable()->after('customer_code');
                $table->index('import_batch_id');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('customers')) {
            return;
        }

        if (Schema::hasColumn('customers', 'import_batch_id')) {
            Schema::table('customers', function (Blueprint $table): void {
                $table->dropIndex(['import_batch_id']);
                $table->dropColumn('import_batch_id');
            });
        }
    }
};
