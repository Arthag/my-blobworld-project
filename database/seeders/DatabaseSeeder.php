<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Demo data with a known password: local development only.
        if (app()->environment('local')) {
            $this->call(DemoSeeder::class);
        }
    }
}
