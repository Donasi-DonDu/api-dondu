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
    protected $model = ItemCategory::class;

    /** @var list<array{name: string, type: ItemCategoryType, unit: string}> */
    private const CATEGORIES = [
        ['name' => 'Beras & Sembako', 'type' => ItemCategoryType::FOOD, 'unit' => 'kg'],
        ['name' => 'Makanan Siap Saji', 'type' => ItemCategoryType::FOOD, 'unit' => 'box'],
        ['name' => 'Air Mineral & Minuman', 'type' => ItemCategoryType::FOOD, 'unit' => 'dus'],
        ['name' => 'Susu & Nutrisi Anak', 'type' => ItemCategoryType::FOOD, 'unit' => 'kaleng'],
        ['name' => 'Pakaian Layak Pakai', 'type' => ItemCategoryType::GOODS, 'unit' => 'pcs'],
        ['name' => 'Perlengkapan Sekolah', 'type' => ItemCategoryType::GOODS, 'unit' => 'paket'],
        ['name' => 'Selimut & Alas Tidur', 'type' => ItemCategoryType::GOODS, 'unit' => 'pcs'],
        ['name' => 'Obat-obatan & P3K', 'type' => ItemCategoryType::GOODS, 'unit' => 'paket'],
        ['name' => 'Perlengkapan Kebersihan', 'type' => ItemCategoryType::GOODS, 'unit' => 'paket'],
        ['name' => 'Popok & Perlengkapan Bayi', 'type' => ItemCategoryType::GOODS, 'unit' => 'pack'],
    ];

    private static int $sequence = 0;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $index = self::$sequence++;
        $item = self::CATEGORIES[$index % count(self::CATEGORIES)];
        $cycle = intdiv($index, count(self::CATEGORIES));
        $name = $cycle === 0 ? $item['name'] : "{$item['name']} {$cycle}";

        return [
            'parent_id' => null,
            'name' => $name,
            'slug' => Str::slug($name),
            'description' => 'Kebutuhan barang '.$name,
            'examples' => strtolower($name),
            'type' => $item['type'],
            'unit' => $item['unit'],
            'default_unit' => $item['unit'],
            'min_quantity' => 1,
            'guidelines' => ['Minimum: Minimal 1 '.$item['unit'].'.'],
            'allowed_conditions' => [
                ItemCondition::New->value,
                ItemCondition::GoodUsed->value,
                ItemCondition::Sealed->value,
            ],
            'requires_expiry' => false,
            'min_expiry_days' => 0,
            'requires_medicine_type' => false,
            'icon' => null,
            'sort_order' => 0,
            'is_active' => true,
        ];
    }
}
