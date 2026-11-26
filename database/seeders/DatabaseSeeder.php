<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database: always the single admin, plus sample data
     * everywhere except production.
     */
    public function run(): void
    {
        $this->call(AdminSeeder::class);

        if (! app()->isProduction()) {
            $this->call(SampleDataSeeder::class);
        }
    }
}
