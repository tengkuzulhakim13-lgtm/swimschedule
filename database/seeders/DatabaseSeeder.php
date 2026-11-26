<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database: always the single admin.
     */
    public function run(): void
    {
        $this->call(AdminSeeder::class);
    }
}
