<?php

namespace Database\Factories;

use App\Models\Campaign;
use App\Models\CampaignItemRequirement;
use App\Models\ItemCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CampaignItemRequirement>
 */
class CampaignItemRequirementFactory extends Factory
{
    protected $model = CampaignItemRequirement::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'campaign_id' => Campaign::factory(),
            'item_category_id' => ItemCategory::factory(),
            'item_name' => fake()->words(3, true),
            'specification' => fake()->sentence(),
            'accepted_conditions' => ['baru', 'bekas_layak'],
            'unit' => fake()->randomElement(['pcs', 'kg', 'liter', 'box', 'pack']),
            'target_quantity' => fake()->numberBetween(10, 500),
            'collected_quantity' => 0,
        ];
    }
}
