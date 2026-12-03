<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class TestingDataSeeder extends Seeder
{
    /**
     * Seed all testing data in dependency order.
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

        $this->command->info('✓ Testing data seeded successfully.');
    }
}
