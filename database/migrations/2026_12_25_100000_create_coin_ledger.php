<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Cached balance. The ledger is the record; CoinService changes both in one transaction.
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('coins')->default(0);
        });

        Schema::create('coin_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            // Positive = credit, negative = debit. Whole coins only.
            $table->bigInteger('amount');
            $table->bigInteger('balance_after');
            $table->string('reason', 40);
            // Append-only: there is no updated_at.
            $table->timestampTz('created_at');

            $table->index(['user_id', 'id']);
        });

        DB::statement('ALTER TABLE users ADD CONSTRAINT users_coins_check CHECK (coins >= 0)');
        DB::statement('ALTER TABLE coin_transactions ADD CONSTRAINT coin_transactions_amount_check CHECK (amount <> 0)');
        DB::statement('ALTER TABLE coin_transactions ADD CONSTRAINT coin_transactions_balance_check CHECK (balance_after >= 0)');

        // The database itself refuses to rewrite history.
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION coin_transactions_append_only() RETURNS trigger AS $$
            BEGIN
                RAISE EXCEPTION 'coin_transactions is append-only';
            END;
            $$ LANGUAGE plpgsql
        SQL);
        DB::unprepared('CREATE TRIGGER coin_transactions_no_change BEFORE UPDATE OR DELETE ON coin_transactions FOR EACH ROW EXECUTE FUNCTION coin_transactions_append_only()');
    }

    public function down(): void
    {
        Schema::dropIfExists('coin_transactions');
        DB::unprepared('DROP FUNCTION IF EXISTS coin_transactions_append_only()');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('coins');
        });
    }
};
