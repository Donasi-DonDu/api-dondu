<?php

namespace Database\Seeders;

use App\Models\Campaign;
use App\Models\CampaignItemRequirement;
use App\Models\FundraiserApplication;
use App\Models\ItemDonation;
use App\Models\ItemDonationLocation;
use App\Models\Location;
use App\Models\MoneyDonation;
use App\Models\Notification;
use App\Models\User;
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
            ItemCategorySeeder::class,
            LocationSeeder::class,
            SettingSeeder::class,
        ]);

        // Create 10 random users
        User::factory(10)->create();

        // Create 5 random campaigns
        $campaigns = Campaign::factory(5)->create();

        // Create fundraiser applications for some users
        FundraiserApplication::factory(3)->create();

        // Create item requirements for each campaign
        foreach ($campaigns as $campaign) {
            CampaignItemRequirement::factory(rand(2, 5))->create(['campaign_id' => $campaign->id]);

            // Create locations for each campaign
            Location::factory(rand(1, 3))->create(['campaign_id' => $campaign->id]);

            // Create item donations for each campaign
            ItemDonation::factory(rand(1, 3))->create(['campaign_id' => $campaign->id]);
        }

        // Create item donation locations
        ItemDonation::all()->each(function ($itemDonation) {
            ItemDonationLocation::factory(rand(1, 2))->create([
                'item_donation_id' => $itemDonation->id,
            ]);
        });

        // Create money donations
        MoneyDonation::factory(15)->paid()->create();

        // Create notifications
        Notification::factory(20)->create();
    }
}
