<?php

use App\Enums\BlobGender;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blobs', function (Blueprint $table) {
            $table->id();
            // Blobs are never hard-deleted: released Blobs keep their row so descendants keep their ancestry.
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('gender', 10);
            $table->timestampTz('birthday');
            $table->jsonb('genes');

            // Original Blobs have no recorded parents.
            $table->foreignId('mother_id')->nullable()->constrained('blobs')->restrictOnDelete();
            $table->foreignId('father_id')->nullable()->constrained('blobs')->restrictOnDelete();

            // Location. NULL habitat_id means "not in any habitat" (e.g. released).
            $table->unsignedBigInteger('habitat_id')->nullable();
            $table->unsignedSmallInteger('slot')->nullable();
            $table->timestampTz('released_at')->nullable();

            $table->timestampsTz();

            // A Blob can only be placed in a habitat owned by the same user.
            $table->foreign(['user_id', 'habitat_id'])
                ->references(['user_id', 'id'])->on('habitats')
                ->restrictOnDelete();
            // The database refuses two Blobs in one slot. NULLs are distinct, so unplaced Blobs are fine.
            $table->unique(['habitat_id', 'slot']);

            $table->index(['user_id', 'released_at']);
        });

        $genders = implode(', ', array_map(fn (BlobGender $gender) => "'{$gender->value}'", BlobGender::cases()));
        DB::statement("ALTER TABLE blobs ADD CONSTRAINT blobs_gender_check CHECK (gender IN ({$genders}))");
        DB::statement("ALTER TABLE blobs ADD CONSTRAINT blobs_genes_check CHECK (jsonb_typeof(genes) = 'object')");
        DB::statement('ALTER TABLE blobs ADD CONSTRAINT blobs_slot_check CHECK ((habitat_id IS NULL) = (slot IS NULL))');
        DB::statement('ALTER TABLE blobs ADD CONSTRAINT blobs_slot_range_check CHECK (slot IS NULL OR slot >= 0)');
        DB::statement('ALTER TABLE blobs ADD CONSTRAINT blobs_released_check CHECK (released_at IS NULL OR habitat_id IS NULL)');
        DB::statement('ALTER TABLE blobs ADD CONSTRAINT blobs_parents_check CHECK ((mother_id IS NULL OR mother_id <> id) AND (father_id IS NULL OR father_id <> id))');
    }

    public function down(): void
    {
        Schema::dropIfExists('blobs');
    }
};
