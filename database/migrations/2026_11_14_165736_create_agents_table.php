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
        if (! Schema::hasTable('agents')) {
            Schema::create('agents', function (Blueprint $table) {
                $table->id();
                $table->string('name', 120);
                $table->string('phone', 25);
                $table->string('service_area', 100)->nullable();
                $table->unsignedInteger('special_price')->default(6000);
                $table->unsignedInteger('monthly_gallons')->default(0);
                $table->unsignedBigInteger('debt')->default(0);
                $table->text('address')->nullable();
                $table->text('notes')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (DB::table('agents')->count() === 0) {
            $now = now();
            DB::table('agents')->insert([
                [
                    'name' => 'Warung Asep',
                    'phone' => '0857-1010-3345',
                    'service_area' => 'Dusun 3',
                    'special_price' => 6000,
                    'monthly_gallons' => 66,
                    'debt' => 0,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'name' => 'Toko Berkah',
                    'phone' => '0812-1000-2001',
                    'service_area' => 'Dusun 1',
                    'special_price' => 6000,
                    'monthly_gallons' => 54,
                    'debt' => 0,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'name' => 'Warung Bu Eha',
                    'phone' => '0813-1000-2002',
                    'service_area' => 'Dusun 2',
                    'special_price' => 6000,
                    'monthly_gallons' => 54,
                    'debt' => 0,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'name' => 'Kios Jaya',
                    'phone' => '0857-1000-2003',
                    'service_area' => 'Dusun 3',
                    'special_price' => 7000,
                    'monthly_gallons' => 54,
                    'debt' => 85000,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('agents');
    }
};
