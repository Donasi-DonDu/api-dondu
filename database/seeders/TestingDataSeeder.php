<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class TestingDataSeeder extends Seeder
{
    /**
     * Seed all testing data by delegating to DatabaseSeeder.
     */
    public function run(): void
    {
        $this->call(DatabaseSeeder::class);
    }
}
