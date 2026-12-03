<?php

namespace Database\Seeders;

use App\Enums\ItemClaimStatus;
use App\Models\ItemClaim;
use Illuminate\Database\Seeder;

class ItemClaimSeeder extends Seeder
{
    public function run(): void
    {
        $itemDonations = ItemDonationSeeder::$donations;
        $fundraisers = UserSeeder::$fundraisers;

        ItemClaim::factory()->create([
            'item_donation_id' => $itemDonations['received']->id,
            'user_id' => $fundraisers[0]->id,
            'quantity_claimed' => 10,
            'claim_date' => now(),
            'status' => ItemClaimStatus::PENDING_APPROVAL,
        ]);

        ItemClaim::factory()
            ->approved()
            ->create([
                'item_donation_id' => $itemDonations['received']->id,
                'user_id' => $fundraisers[1]->id,
                'quantity_claimed' => 5,
                'claim_date' => now()->subDay(),
            ]);
    }
}
