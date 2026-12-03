<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class BookmarkSeeder extends Seeder
{
    public function run(): void
    {
        $campaigns = CampaignSeeder::$campaigns;
        $donors = UserSeeder::$donors;

        $donors[0]->bookmarks()->create(['campaign_id' => $campaigns['active_both']->id]);
        $donors[0]->bookmarks()->create(['campaign_id' => $campaigns['active_money']->id]);
        $donors[1]->bookmarks()->create(['campaign_id' => $campaigns['active_both']->id]);
    }
}
