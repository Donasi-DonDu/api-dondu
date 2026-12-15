<?php

namespace Database\Factories;

use App\Enums\ItemCategoryType;
use App\Enums\ItemCondition;
use App\Models\ItemCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ItemCategory>
 */
class ItemCategoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'parent_id' => null,
            'name' => Str::title($name),
            'slug' => Str::slug($name),
            'description' => fake()->sentence(),
            'examples' => 'Barang layak pakai',
            'type' => ItemCategoryType::GOODS,
            'unit' => 'pcs',
            'default_unit' => 'pcs',
            'min_quantity' => 1,
            'guidelines' => ['Pastikan barang bersih dan layak digunakan'],
            'allowed_conditions' => [
                ItemCondition::New->value,
                ItemCondition::GoodUsed->value,
            ],
            'requires_expiry' => false,
            'min_expiry_days' => 0,
            'icon' => 'package',
            'sort_order' => 0,
            'is_active' => true,
        ];
    }

    public function food(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => ItemCategoryType::FOOD,
            'unit' => 'kardus',
            'default_unit' => 'kardus',
            'allowed_conditions' => [
                ItemCondition::New->value,
                ItemCondition::Sealed->value,
            ],
            'requires_expiry' => true,
            'min_expiry_days' => 30,
        ]);
    }
}
