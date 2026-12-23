<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Item definitions. Names and descriptions are translations (lang/{locale}/items.php), keyed by `key`.
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->string('key', 60)->unique();
            $table->string('category', 30);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestampsTz();
        });

        // What a player owns: one row per item type with a quantity.
        Schema::create('inventory_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('quantity')->default(0);
            $table->timestampsTz();

            $table->unique(['user_id', 'item_id']);
        });

        DB::statement('ALTER TABLE inventory_items ADD CONSTRAINT inventory_items_quantity_check CHECK (quantity >= 0)');

        // Initial fruit catalog (docs/decisions.md 3.8). Keep in sync with App\Enums\FruitType.
        $now = now();
        foreach (['fruit_blue_moon', 'fruit_rainbow', 'fruit_black', 'fruit_bright'] as $order => $key) {
            DB::table('items')->insert([
                'key' => $key, 'category' => 'fruit', 'sort_order' => $order,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_items');
        Schema::dropIfExists('items');
    }
};
