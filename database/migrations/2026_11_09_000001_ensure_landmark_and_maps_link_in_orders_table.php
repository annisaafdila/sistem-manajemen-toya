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
            if (! Schema::hasColumn('orders', 'landmark')) {
                $table->string('landmark')->nullable()->after('address');
            }
            if (! Schema::hasColumn('orders', 'maps_link')) {
                $table->string('maps_link', 500)->nullable()->after('landmark');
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
                ['landmark', 'maps_link'],
                fn (string $col) => Schema::hasColumn('orders', $col)
            );

            if (! empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
