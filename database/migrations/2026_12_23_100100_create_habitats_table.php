<?php

use App\Enums\HabitatType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
| Places that hold Blobs. See docs/decisions.md 3.1.1 for why this is a table with real foreign
| keys and not a polymorphic location_type/location_id pair.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('habitats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->unsignedSmallInteger('capacity');
            // 1-based number within the player's habitats of the same type ("Blob Box 2").
            $table->unsignedSmallInteger('position')->default(1);
            $table->timestampsTz();

            // Lets blobs reference (user_id, id), so a Blob can only live in its owner's habitat.
            $table->unique(['user_id', 'id']);
            $table->unique(['user_id', 'type', 'position']);
        });

        $types = implode(', ', array_map(fn (HabitatType $type) => "'{$type->value}'", HabitatType::cases()));
        DB::statement("ALTER TABLE habitats ADD CONSTRAINT habitats_type_check CHECK (type IN ({$types}))");
        DB::statement('ALTER TABLE habitats ADD CONSTRAINT habitats_capacity_check CHECK (capacity >= 1)');
    }

    public function down(): void
    {
        Schema::dropIfExists('habitats');
    }
};
