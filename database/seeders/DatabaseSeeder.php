<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            FundraiserApplicationSeeder::class,
            CampaignCategorySeeder::class,
            ItemCategorySeeder::class,
            CampaignSeeder::class,
            MoneyDonationSeeder::class,
            PaymentLogSeeder::class,
            WithdrawalSeeder::class,
            UsageReportSeeder::class,
            CampaignCommentSeeder::class,
            ItemDonationSeeder::class,
            ItemImageSeeder::class,
            BookmarkSeeder::class,
            ConversationSeeder::class,
            NotificationSeeder::class,
            FaqSeeder::class,
            SettingSeeder::class,
            AuditLogSeeder::class,
        ]);
    }
}
