<?php

namespace Database\Seeders;

use App\Enums\DonationType;
use App\Models\Campaign;
use App\Models\Location;
use Illuminate\Database\Seeder;

class CampaignLocationSeeder extends Seeder
{
    /** @var array<string, int> keyed drop-off location ids */
    public static array $dropOffLocations = [];

    public function run(): void
    {
        $activeCampaign = CampaignSeeder::$campaigns['active_both']
            ?? Campaign::where('donation_type', DonationType::BOTH)->first()
            ?? Campaign::factory()->active()->create(['donation_type' => DonationType::BOTH]);

        $itemOnlyCampaign = CampaignSeeder::$campaigns['active_item']
            ?? Campaign::where('donation_type', DonationType::ITEM)->first()
            ?? Campaign::factory()->active()->create(['donation_type' => DonationType::ITEM]);

        self::$dropOffLocations['jakarta'] = Location::factory()->create([
            'campaign_id' => $activeCampaign->id,
            'name' => 'Posko Utama Jakarta',
            'address' => 'Jl. Salemba Raya No. 45, Senen, Jakarta Pusat',
            'city' => 'Jakarta Pusat',
            'latitude' => -6.1914,
            'longitude' => 106.8489,
        ])->id;

        self::$dropOffLocations['bandung'] = Location::factory()->create([
            'campaign_id' => $activeCampaign->id,
            'name' => 'Posko Cabang Bandung',
            'address' => 'Jl. Diponegoro No. 22, Citarum, Bandung Wetan, Kota Bandung',
            'city' => 'Bandung',
            'latitude' => -6.9025,
            'longitude' => 107.6188,
        ])->id;

        self::$dropOffLocations['surabaya'] = Location::factory()->create([
            'campaign_id' => $itemOnlyCampaign->id,
            'name' => 'Posko Surabaya',
            'address' => 'Jl. Ahmad Yani No. 118, Gayungan, Kota Surabaya',
            'city' => 'Surabaya',
            'latitude' => -7.3292,
            'longitude' => 112.7311,
        ])->id;

        $activeCampaign->locations()->syncWithoutDetaching([
            self::$dropOffLocations['jakarta'],
            self::$dropOffLocations['bandung'],
        ]);

        $itemOnlyCampaign->locations()->syncWithoutDetaching([
            self::$dropOffLocations['surabaya'],
        ]);
    }
}
