<?php

namespace Database\Seeders;

use App\Models\Campaign;
use App\Models\CampaignCategory;
use App\Models\CatalogComment;
use App\Models\FundraiserApplication;
use App\Models\ItemCategory;
use App\Models\ItemDonation;
use App\Models\ItemDonationLocation;
use App\Models\Location;
use App\Models\MoneyDonation;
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
        ]);

        User::factory(10)->create();

        CampaignCategory::factory(5)->create();
        ItemCategory::factory(8)->create();

        $campaigns = Campaign::factory(5)->create();

        FundraiserApplication::factory(3)->create();

        foreach ($campaigns as $campaign) {
            Location::factory(rand(1, 3))->create(['campaign_id' => $campaign->id]);

            ItemDonation::factory(rand(1, 3))->create(['campaign_id' => $campaign->id]);
        }

        ItemDonation::all()->each(function ($itemDonation) {
            ItemDonationLocation::factory(rand(1, 2))->create([
                'item_donation_id' => $itemDonation->id,
            ]);
        });

        MoneyDonation::factory(15)->paid()->create();

        CatalogComment::factory(20)->create();
    }
}