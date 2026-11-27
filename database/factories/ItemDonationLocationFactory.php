<?php

namespace Database\Factories;

use App\Enums\ItemDonationStatus;
use App\Models\ItemDonation;
use App\Models\ItemDonationLocation;
use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ItemDonationLocation>
 */
class ItemDonationLocationFactory extends Factory
{
    protected $model = ItemDonationLocation::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'item_donation_id' => ItemDonation::factory(),
            'location_id' => Location::factory(),
            'allocated_quantity' => fake()->numberBetween(1, 20),
            'dropoff_schedule' => fake()->dateTimeBetween('+1 day', '+1 month'),
            'status' => ItemDonationStatus::WAITING_DELIVERY,
            'received_at' => null,
        ];
    }
}
