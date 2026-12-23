<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
| A Blob without its own name stores NULL and shows the default name for its gender ("Newborn female")
| in the viewer's language (Blob::displayName). Storing an English text would make the default name
| impossible to localize. Whether players can rename Blobs is still open (game-design.md section 19).
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('blobs', function (Blueprint $table) {
            $table->string('name')->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('blobs')->whereNull('name')->update(['name' => 'Newborn']);

        Schema::table('blobs', function (Blueprint $table) {
            $table->string('name')->nullable(false)->change();
        });
    }
};
