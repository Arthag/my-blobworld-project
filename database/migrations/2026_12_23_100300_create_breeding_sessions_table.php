<?php

use App\Enums\BreedingSessionStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
| Only the table exists in Milestone 3; breeding logic comes with Milestone 8.
|
| Deliberately no unique index preventing a Blob from being in two active sessions: whether a
| community parent may be used concurrently is an open design question (game-design.md section 14).
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('breeding_sessions', function (Blueprint $table) {
            $table->id();
            // The player who started the session (the breeder).
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            // A session always has exactly two parents: this is the Breeding Box "capacity".
            $table->foreignId('mother_id')->constrained('blobs')->restrictOnDelete();
            $table->foreignId('father_id')->constrained('blobs')->restrictOnDelete();
            $table->foreignId('offspring_id')->nullable()->unique()->constrained('blobs')->restrictOnDelete();
            $table->timestampTz('started_at');
            $table->timestampTz('ends_at');
            $table->timestampTz('collected_at')->nullable();
            $table->string('status', 20)->default(BreedingSessionStatus::Active->value);
            $table->timestampsTz();

            $table->index(['user_id', 'status']);
        });

        $statuses = implode(', ', array_map(fn (BreedingSessionStatus $s) => "'{$s->value}'", BreedingSessionStatus::cases()));
        DB::statement("ALTER TABLE breeding_sessions ADD CONSTRAINT breeding_sessions_status_check CHECK (status IN ({$statuses}))");
        DB::statement('ALTER TABLE breeding_sessions ADD CONSTRAINT breeding_sessions_time_check CHECK (ends_at > started_at)');
        DB::statement('ALTER TABLE breeding_sessions ADD CONSTRAINT breeding_sessions_parents_check CHECK (mother_id <> father_id)');
        DB::statement("ALTER TABLE breeding_sessions ADD CONSTRAINT breeding_sessions_collected_check CHECK ((status = 'collected') = (collected_at IS NOT NULL))");
    }

    public function down(): void
    {
        Schema::dropIfExists('breeding_sessions');
    }
};
