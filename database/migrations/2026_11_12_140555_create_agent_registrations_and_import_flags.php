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
        if (! Schema::hasTable('agent_registrations')) {
            Schema::create('agent_registrations', function (Blueprint $table) {
                $table->id();
                $table->string('registration_code', 40)->unique();
                $table->string('applicant_name', 120);
                $table->string('business_name', 140);
                $table->string('business_type', 40)->default('warung');
                $table->string('phone', 25)->index();
                $table->string('service_area', 100)->nullable();
                $table->text('address');
                $table->unsignedInteger('weekly_estimate')->default(10);
                $table->text('notes')->nullable();
                $table->string('status', 30)->default('menunggu_verifikasi');
                $table->string('admin_notes')->nullable();
                $table->string('reviewed_by', 100)->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('orders') && ! Schema::hasColumn('orders', 'is_imported')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->boolean('is_imported')->default(false)->after('is_manual');
            });
        }

        if (Schema::hasTable('expenses') && ! Schema::hasColumn('expenses', 'is_imported')) {
            Schema::table('expenses', function (Blueprint $table) {
                $table->boolean('is_imported')->default(false)->after('created_by');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('expenses') && Schema::hasColumn('expenses', 'is_imported')) {
            Schema::table('expenses', function (Blueprint $table) {
                $table->dropColumn('is_imported');
            });
        }

        if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'is_imported')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('is_imported');
            });
        }

        Schema::dropIfExists('agent_registrations');
    }
};
