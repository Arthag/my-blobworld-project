<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
| Milestone 10: community breeding (docs/decisions.md section 17).
|
| - `breeding_offers`: a player offers one of their Blobs for a fee. A Blob has at most one live offer
|   (partial unique index); the limit of three live offers per player is enforced by BreedingOfferService
|   under a lock on the player's row, because a count cannot be a constraint.
| - `breeding_sessions.offer_id` / `fee_paid`: which offer a session used and what the breeder paid.
| - The two "one active session per parent" unique indexes of Milestone 8 are replaced by plain indexes.
|   A community parent is free again at `ends_at` while the session itself stays active until collection,
|   and a unique index cannot depend on the clock. BreedingService enforces exclusivity under row locks.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('breeding_offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('blob_id')->constrained('blobs')->restrictOnDelete();
            $table->unsignedSmallInteger('fee');
            $table->timestampTz('withdrawn_at')->nullable();
            $table->timestampsTz();

            $table->index(['user_id', 'withdrawn_at']);
        });
        DB::statement('ALTER TABLE breeding_offers ADD CONSTRAINT breeding_offers_fee_check CHECK (fee BETWEEN 1 AND 100)');
        DB::statement('CREATE UNIQUE INDEX breeding_offers_one_live_per_blob ON breeding_offers (blob_id) WHERE withdrawn_at IS NULL');

        Schema::table('breeding_sessions', function (Blueprint $table) {
            $table->foreignId('offer_id')->nullable()->constrained('breeding_offers')->restrictOnDelete();
            $table->unsignedSmallInteger('fee_paid')->default(0);
        });
        DB::statement('ALTER TABLE breeding_sessions ADD CONSTRAINT breeding_sessions_fee_check CHECK ((offer_id IS NOT NULL) = (fee_paid > 0))');

        DB::statement('DROP INDEX IF EXISTS breeding_sessions_one_active_mother');
        DB::statement('DROP INDEX IF EXISTS breeding_sessions_one_active_father');
        DB::statement("CREATE INDEX breeding_sessions_active_mother ON breeding_sessions (mother_id) WHERE status = 'active'");
        DB::statement("CREATE INDEX breeding_sessions_active_father ON breeding_sessions (father_id) WHERE status = 'active'");
        // Statistics look up all sessions of a Blob, whatever the status.
        DB::statement('CREATE INDEX breeding_sessions_mother_id_index ON breeding_sessions (mother_id)');
        DB::statement('CREATE INDEX breeding_sessions_father_id_index ON breeding_sessions (father_id)');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS breeding_sessions_active_mother');
        DB::statement('DROP INDEX IF EXISTS breeding_sessions_active_father');
        DB::statement('DROP INDEX IF EXISTS breeding_sessions_mother_id_index');
        DB::statement('DROP INDEX IF EXISTS breeding_sessions_father_id_index');
        DB::statement("CREATE UNIQUE INDEX breeding_sessions_one_active_mother ON breeding_sessions (mother_id) WHERE status = 'active'");
        DB::statement("CREATE UNIQUE INDEX breeding_sessions_one_active_father ON breeding_sessions (father_id) WHERE status = 'active'");
        DB::statement('ALTER TABLE breeding_sessions DROP CONSTRAINT IF EXISTS breeding_sessions_fee_check');
        Schema::table('breeding_sessions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('offer_id');
            $table->dropColumn('fee_paid');
        });
        Schema::dropIfExists('breeding_offers');
    }
};
