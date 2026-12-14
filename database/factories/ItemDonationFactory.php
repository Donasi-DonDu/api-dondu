<?php

namespace Database\Factories;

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
    protected $model = ItemDonation::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'item_category_id' => ItemCategory::factory(),
            'title' => fake()->words(3, true),
            'description' => fake()->sentence(),
            'condition' => ItemCondition::New->value,
            'quantity' => fake()->numberBetween(1, 10),
            'unit' => 'pcs',
            'status' => ItemDonationStatus::Available->value,
            'pickup_province' => 'Jawa Timur',
            'pickup_city' => 'Sidoarjo',
            'pickup_district' => 'Waru',
            'pickup_latitude' => -7.35,
            'pickup_longitude' => 112.72,
            'pickup_radius_km' => 3,
            'expired_at' => null,
            'metadata' => null,
        ];
    }
}
