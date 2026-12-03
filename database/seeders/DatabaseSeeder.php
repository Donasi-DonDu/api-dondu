<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->call([
            CampaignCategorySeeder::class,
            ItemCategorySeeder::class,
            SettingSeeder::class,
            LocationSeeder::class,
            UserSeeder::class,
            FundraiserApplicationSeeder::class,
            CampaignSeeder::class,
            CampaignItemRequirementSeeder::class,
            CampaignLocationSeeder::class,
            MoneyDonationSeeder::class,
            PaymentLogSeeder::class,
            ItemDonationSeeder::class,
            ItemDonationLocationSeeder::class,
            ItemClaimSeeder::class,
            WithdrawalSeeder::class,
            UsageReportSeeder::class,
            NotificationSeeder::class,
            BookmarkSeeder::class,
        ]);
    }
}
