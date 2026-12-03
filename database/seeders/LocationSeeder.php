<?php

namespace Database\Seeders;

use App\Models\Location;
use Illuminate\Database\Seeder;

class LocationSeeder extends Seeder
{
    /** @var array<int, int> Map: section key → location id */
    public static array $locations = [];

    public function run(): void
    {
        // Main posko locations (campaign_id = null)
        self::$locations['main'] = Location::factory()->count(4)->create()->pluck('id')->toArray();
    }
}
