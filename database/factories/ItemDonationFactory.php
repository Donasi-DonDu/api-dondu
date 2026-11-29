<?php

namespace Database\Factories;

use App\Enums\ItemDonationStatus;
use App\Models\Campaign;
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
            'campaign_id' => Campaign::factory(),
            'item_category_id' => ItemCategory::factory(),
            'requirement_id' => null,
            'item_name' => fake()->words(3, true),
            'total_quantity' => fake()->numberBetween(1, 100),
            'unit' => fake()->randomElement(['pcs', 'kg', 'liter', 'box', 'pack']),
            'specifications' => fake()->sentence(),
            'condition' => fake()->randomElement(['baru', 'bekas_layak']),
            'rejected_condition' => 'Rusak, kadaluarsa, atau tidak layak pakai',
            'expired_at' => fake()->optional()->dateTimeBetween('+1 month', '+1 year'),
            'description' => fake()->sentence(),
            'status' => ItemDonationStatus::SCHEDULED,
        ];
    }
}
