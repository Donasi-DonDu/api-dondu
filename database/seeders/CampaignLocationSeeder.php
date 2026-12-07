<?php

namespace Database\Seeders;

use App\Models\Location;
use Illuminate\Database\Seeder;

class CampaignLocationSeeder extends Seeder
{
    /** @var array<string, int> keyed drop-off location ids */
    public static array $dropOffLocations = [];

    public function run(): void
    {
        $mainIds = LocationSeeder::$locations['main'];
        $activeCampaignId = CampaignSeeder::$campaigns['active_both']->id;
        $itemOnlyCampaignId = CampaignSeeder::$campaigns['active_item']->id;

        self::$dropOffLocations['jakarta'] = Location::factory()->create([
            'campaign_id' => $activeCampaignId,
            'name' => 'Posko Utama Jakarta',
            'address' => 'Jl. Salemba Raya No. 45, Senen, Jakarta Pusat',
            'city' => 'Jakarta Pusat',
            'latitude' => -6.1914,
            'longitude' => 106.8489,
        ]);

        self::$dropOffLocations['bandung'] = Location::factory()->create([
            'campaign_id' => $activeCampaignId,
            'name' => 'Posko Cabang Bandung',
            'address' => 'Jl. Diponegoro No. 22, Citarum, Bandung Wetan, Kota Bandung',
            'city' => 'Bandung',
            'latitude' => -6.9025,
            'longitude' => 107.6188,
        ]);

        self::$dropOffLocations['surabaya'] = Location::factory()->create([
            'campaign_id' => $itemOnlyCampaignId,
            'name' => 'Posko Surabaya',
            'address' => 'Jl. Ahmad Yani No. 118, Gayungan, Kota Surabaya',
            'city' => 'Surabaya',
            'latitude' => -7.3292,
            'longitude' => 112.7311,
        ]);
    }
}
