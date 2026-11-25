<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Campaign;
use App\Models\FundraiserApplication;
use App\Models\MoneyDonation;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            CampaignCategorySeeder::class,
        ]);

        User::factory(10)->create();
        Campaign::factory(5)->create();
        FundraiserApplication::factory(3)->create();
        MoneyDonation::factory(15)->create();
    }
}
