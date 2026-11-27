<?php

namespace Database\Factories;

use App\Models\Campaign;
use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Location>
 */
class LocationFactory extends Factory
{
    protected $model = Location::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'campaign_id' => Campaign::factory(),
            'name' => 'Posko '.fake()->city(),
            'address' => fake()->address(),
            'city' => fake()->city(),
            'latitude' => fake()->latitude(),
            'longitude' => fake()->longitude(),
            'pic_name' => fake()->name(),
            'pic_phone' => fake()->numerify('08##########'),
            'operational_hours' => 'Senin - Minggu, 08:00 - 17:00 WIB',
            'is_active' => true,
        ];
    }
}
