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
        Schema::create('courier_payrolls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('courier_id')->nullable()->constrained('couriers')->nullOnDelete();
            $table->string('courier_name', 100);
            $table->unsignedSmallInteger('month');
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('rate_per_gallon')->default(500);
            $table->unsignedInteger('total_orders')->default(0);
            $table->unsignedInteger('total_gallons')->default(0);
            $table->unsignedInteger('base_wage')->default(0);
            $table->json('additions')->nullable();
            $table->json('deductions')->nullable();
            $table->unsignedInteger('total_additions')->default(0);
            $table->unsignedInteger('total_deductions')->default(0);
            $table->integer('net_wage')->default(0);
            $table->text('notes')->nullable();
            $table->string('created_by', 100)->nullable();
            $table->timestamps();

            $table->unique(['courier_name', 'month', 'year']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('courier_payrolls');
    }
};
