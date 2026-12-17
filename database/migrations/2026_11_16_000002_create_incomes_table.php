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
        if (! Schema::hasTable('incomes')) {
            Schema::create('incomes', function (Blueprint $table) {
                $table->id();
                $table->date('income_date');
                $table->string('category', 50); // tutup_segel, tisu_galon, galon_kosong, cuci_toren, dispenser_pompa, aksesoris, lainnya
                $table->string('description');
                $table->unsignedBigInteger('amount');
                $table->string('payment_method', 20)->default('tunai');
                $table->string('receipt_path')->nullable();
                $table->string('created_by')->nullable();
                $table->boolean('is_imported')->default(false);
                $table->string('import_batch_id')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('incomes');
    }
};
