<?php

namespace Database\Seeders;

use App\Models\CampaignItemRequirement;
use Illuminate\Database\Seeder;

class CampaignItemRequirementSeeder extends Seeder
{
    public function run(): void
    {
        CampaignItemRequirement::factory()
            ->count(3)
            ->state(['campaign_id' => CampaignSeeder::$campaigns['active_both']->id])
            ->create();

        CampaignItemRequirement::factory()
            ->count(2)
            ->state(['campaign_id' => CampaignSeeder::$campaigns['active_item']->id])
            ->create();
    }
}
