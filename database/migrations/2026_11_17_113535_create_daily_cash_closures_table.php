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
        Schema::create('daily_cash_closures', function (Blueprint $table) {
            $table->id();
            $table->date('closure_date')->unique();
            $table->integer('expected_amount')->default(0); // Uang seharusnya
            $table->integer('counted_amount')->default(0);  // Uang dihitung fisik
            $table->integer('difference_amount')->default(0); // Selisih (counted - expected)
            $table->string('status', 20)->default('pas'); // 'pas', 'lebih', 'kurang'
            $table->integer('sales_cash')->default(0);
            $table->integer('other_income_cash')->default(0);
            $table->integer('debt_payment_cash')->default(0);
            $table->integer('expense_cash')->default(0);
            $table->json('breakdown')->nullable();
            $table->text('notes')->nullable();
            $table->string('closed_by');
            $table->unsignedBigInteger('closed_by_user_id')->nullable();
            $table->dateTime('closed_at');
            $table->boolean('is_locked')->default(true);
            $table->string('unlocked_by')->nullable();
            $table->dateTime('unlocked_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('daily_cash_closures');
    }
};
