<?php

namespace Database\Factories;

use App\Enums\ItemAvailabilityType;
use App\Enums\ItemCondition;
use App\Enums\ItemDonationStatus;
use App\Models\ItemCategory;
use App\Models\ItemDonation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ItemDonation>
 */
class ItemDonationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->verified(),
            'item_category_id' => ItemCategory::factory(),
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'condition' => ItemCondition::GoodUsed,
            'quantity' => fake()->numberBetween(1, 10),
            'unit' => 'pcs',
            'availability_type' => ItemAvailabilityType::InStock,
            'status' => ItemDonationStatus::Available,
            'pickup_province' => 'Jawa Timur',
            'pickup_city' => 'Surabaya',
            'pickup_district' => 'Gubeng',
            'pickup_latitude' => round(fake()->latitude(-7.35, -7.20), 2),
            'pickup_longitude' => round(fake()->longitude(112.65, 112.80), 2),
            'pickup_radius_km' => 3,
            'expired_at' => null,
            'metadata' => null,
        ];
    }

    public function unavailable(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ItemDonationStatus::Unavailable,
        ]);
    }

    public function food(): static
    {
        return $this->state(fn (array $attributes): array => [
            'item_category_id' => ItemCategory::factory()->food(),
            'condition' => ItemCondition::Sealed,
            'unit' => 'kardus',
            'expired_at' => now()->addDays(60)->toDateString(),
        ]);
    }
}
