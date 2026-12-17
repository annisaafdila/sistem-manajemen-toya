<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tank_refills', function (Blueprint $table) {
            $table->id();
            $table->date('refill_date')->index();
            $table->unsignedInteger('tank_volume_liters')->default(5000);
            $table->unsignedBigInteger('cost')->default(0);
            $table->string('supplier_name', 120)->nullable();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('expense_id')->nullable()->index();
            $table->string('recorded_by', 100)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tank_refills');
    }
};
