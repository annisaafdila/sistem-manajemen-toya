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
        Schema::table('customers', function (Blueprint $table) {
            if (! Schema::hasColumn('customers', 'last_reminded_at')) {
                $table->timestamp('last_reminded_at')->nullable()->after('special_notes');
            }
            if (! Schema::hasColumn('customers', 'remind_count')) {
                $table->unsignedInteger('remind_count')->default(0)->after('last_reminded_at');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            if (Schema::hasColumn('customers', 'remind_count')) {
                $table->dropColumn('remind_count');
            }
            if (Schema::hasColumn('customers', 'last_reminded_at')) {
                $table->dropColumn('last_reminded_at');
            }
        });
    }
};
