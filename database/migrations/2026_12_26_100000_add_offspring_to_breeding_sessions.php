<?php

use App\Enums\BlobGender;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
| Milestone 8: the offspring is generated once when the session starts and stored here, so a page
| refresh, the end of the timer and the collection can never change it. The birthday is `ends_at`.
| The columns are never sent to the browser before the timer has finished.
|
| The partial unique indexes are the database backstop for "a Blob is in one active session at a time"
| and "the Breeding Box holds one pair". They replace the Milestone 3 decision to leave this open,
| which only concerned community parents (Milestone 10).
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('breeding_sessions', function (Blueprint $table) {
            $table->string('offspring_gender', 10)->nullable();
            $table->jsonb('offspring_genes')->nullable();
        });

        // The table has no rows before Milestone 8, so the columns can be required right away.
        DB::statement('ALTER TABLE breeding_sessions ALTER COLUMN offspring_gender SET NOT NULL');
        DB::statement('ALTER TABLE breeding_sessions ALTER COLUMN offspring_genes SET NOT NULL');

        $genders = implode(', ', array_map(fn (BlobGender $gender) => "'{$gender->value}'", BlobGender::cases()));
        DB::statement("ALTER TABLE breeding_sessions ADD CONSTRAINT breeding_sessions_offspring_gender_check CHECK (offspring_gender IN ({$genders}))");
        DB::statement("ALTER TABLE breeding_sessions ADD CONSTRAINT breeding_sessions_offspring_genes_check CHECK (jsonb_typeof(offspring_genes) = 'object')");

        DB::statement("CREATE UNIQUE INDEX breeding_sessions_one_active_mother ON breeding_sessions (mother_id) WHERE status = 'active'");
        DB::statement("CREATE UNIQUE INDEX breeding_sessions_one_active_father ON breeding_sessions (father_id) WHERE status = 'active'");
        DB::statement("CREATE UNIQUE INDEX breeding_sessions_one_active_per_player ON breeding_sessions (user_id) WHERE status = 'active'");
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS breeding_sessions_one_active_mother');
        DB::statement('DROP INDEX IF EXISTS breeding_sessions_one_active_father');
        DB::statement('DROP INDEX IF EXISTS breeding_sessions_one_active_per_player');
        Schema::table('breeding_sessions', function (Blueprint $table) {
            $table->dropColumn(['offspring_gender', 'offspring_genes']);
        });
    }
};
