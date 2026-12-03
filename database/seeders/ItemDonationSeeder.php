<?php

namespace Database\Seeders;

use App\Enums\ItemDonationStatus;
use App\Models\ItemDonation;
use Illuminate\Database\Seeder;

class ItemDonationSeeder extends Seeder
{
    /** @var array<string, ItemDonation> */
    public static array $donations = [];

    public function run(): void
    {
        $donors = UserSeeder::$donors;
        $campaign = CampaignSeeder::$campaigns['active_both'];

        self::$donations['scheduled'] = ItemDonation::factory()->create([
            'user_id' => $donors[0]->id,
            'campaign_id' => $campaign->id,
            'status' => ItemDonationStatus::SCHEDULED,
        ]);

        self::$donations['waiting_delivery'] = ItemDonation::factory()->create([
            'user_id' => $donors[1]->id,
            'campaign_id' => $campaign->id,
            'status' => ItemDonationStatus::WAITING_DELIVERY,
        ]);

        self::$donations['received'] = ItemDonation::factory()->create([
            'user_id' => $donors[2]->id,
            'campaign_id' => $campaign->id,
            'status' => ItemDonationStatus::RECEIVED,
        ]);
    }
}
