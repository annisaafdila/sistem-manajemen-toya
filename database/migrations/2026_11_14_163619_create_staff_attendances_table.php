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
        if (! Schema::hasTable('staff_attendances')) {
            Schema::create('staff_attendances', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('staff_name', 100);
                $table->string('role_title', 60)->default('Staff');
                $table->date('date')->index();
                $table->string('status', 20)->default('hadir'); // hadir, izin, sakit, libur, alpa
                $table->time('check_in_at')->nullable();
                $table->time('check_out_at')->nullable();
                $table->string('notes', 255)->nullable();
                $table->string('recorded_by', 100)->nullable();
                $table->timestamps();

                $table->unique(['staff_name', 'date']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('staff_attendances');
    }
};
