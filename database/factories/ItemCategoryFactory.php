<?php

namespace Database\Factories;

use App\Enums\ItemCategoryType;
use App\Models\ItemCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ItemCategory>
 */
class ItemCategoryFactory extends Factory
{
    protected $model = ItemCategory::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->word(),
            'type' => ItemCategoryType::FOOD,
            'unit' => fake()->randomElement(['pcs', 'kg', 'liter', 'box', 'pack']),
            'icon' => null,
        ];
    }
}
