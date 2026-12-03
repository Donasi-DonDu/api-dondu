<?php

namespace Database\Seeders;

use App\Enums\ItemDonationStatus;
use App\Models\ItemDonationLocation;
use Illuminate\Database\Seeder;

class ItemDonationLocationSeeder extends Seeder
{
    public function run(): void
    {
        $itemDonations = ItemDonationSeeder::$donations;
        $dropOffLocs = CampaignLocationSeeder::$dropOffLocations;

        ItemDonationLocation::factory()->create([
            'item_donation_id' => $itemDonations['scheduled']->id,
            'location_id' => $dropOffLocs['jakarta'],
        ]);

        ItemDonationLocation::factory()
            ->state(['status' => ItemDonationStatus::WAITING_DELIVERY])
            ->create([
                'item_donation_id' => $itemDonations['waiting_delivery']->id,
                'location_id' => $dropOffLocs['bandung'],
            ]);

        ItemDonationLocation::factory()
            ->state(['status' => ItemDonationStatus::RECEIVED, 'received_at' => now()])
            ->create([
                'item_donation_id' => $itemDonations['received']->id,
                'location_id' => $dropOffLocs['jakarta'],
            ]);
    }
}
