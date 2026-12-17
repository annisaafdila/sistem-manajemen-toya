<?php

use App\Models\InventoryItem;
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
        if (! Schema::hasTable('inventory_items')) {
            Schema::create('inventory_items', function (Blueprint $table) {
                $table->id();
                $table->string('code', 30)->unique();
                $table->string('name', 150);
                $table->string('unit', 30)->default('Galon');
                $table->unsignedInteger('purchase_price')->default(0);
                $table->unsignedInteger('selling_price')->default(0);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (DB::table('inventory_items')->count() === 0) {
            $now = now();
            $rows = array_map(static fn (array $item): array => array_merge($item, [
                'created_at' => $now,
                'updated_at' => $now,
            ]), InventoryItem::defaultItems());

            DB::table('inventory_items')->insert($rows);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inventory_items');
    }
};
