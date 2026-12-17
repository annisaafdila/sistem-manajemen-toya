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
        if (! Schema::hasColumn('customers', 'gender')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->string('gender', 20)->nullable()->after('customer_code');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('customers', 'gender')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->dropColumn('gender');
            });
        }
    }
};
