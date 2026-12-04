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
            'name' => 'Posko utama Jakarta',
        ]);

        self::$dropOffLocations['bandung'] = Location::factory()->create([
            'campaign_id' => $activeCampaignId,
            'name' => 'Posko cabang Bandung',
        ]);

        self::$dropOffLocations['surabaya'] = Location::factory()->create([
            'campaign_id' => $itemOnlyCampaignId,
            'name' => 'Posko Surabaya',
        ]);
    }
}
