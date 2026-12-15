<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            CampaignCategorySeeder::class,
            ItemCategorySeeder::class,
            CampaignSeeder::class,
            MoneyDonationSeeder::class,
            ItemDonationSeeder::class,
        ]);
    }
}
