<?php

namespace Database\Seeders;

use App\Models\MoneyDonation;
use Illuminate\Database\Seeder;

class MoneyDonationSeeder extends Seeder
{
    /** @var array<string, MoneyDonation> */
    public static array $donations = [];

    public function run(): void
    {
        $donors = UserSeeder::$donors;
        $campaign = CampaignSeeder::$campaigns;

        self::$donations['paid_1'] = MoneyDonation::factory()
            ->paid()
            ->create(['user_id' => $donors[0]->id, 'campaign_id' => $campaign['active_both']->id]);

        self::$donations['paid_2'] = MoneyDonation::factory()
            ->paid()
            ->create(['user_id' => $donors[1]->id, 'campaign_id' => $campaign['active_both']->id]);

        self::$donations['pending'] = MoneyDonation::factory()
            ->pending()
            ->create(['user_id' => $donors[2]->id, 'campaign_id' => $campaign['active_both']->id]);

        self::$donations['failed'] = MoneyDonation::factory()
            ->failed()
            ->create(['user_id' => $donors[3]->id, 'campaign_id' => $campaign['active_money']->id]);

        self::$donations['expired'] = MoneyDonation::factory()
            ->expired()
            ->create(['user_id' => $donors[4]->id, 'campaign_id' => $campaign['active_money']->id]);
    }
}
