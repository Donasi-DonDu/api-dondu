<?php

namespace Database\Seeders;

use App\Enums\ItemCategoryType;
use App\Models\ItemCategory;
use Illuminate\Database\Seeder;

class ItemCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            // Food categories
            [
                'name' => 'Makanan Pokok',
                'type' => ItemCategoryType::FOOD,
                'unit' => 'kg',
                'icon' => 'icons/makanan-pokok.svg',
            ],
            [
                'name' => 'Sembako',
                'type' => ItemCategoryType::FOOD,
                'unit' => 'pack',
                'icon' => 'icons/sembako.svg',
            ],
            [
                'name' => 'Makanan Anak',
                'type' => ItemCategoryType::FOOD,
                'unit' => 'pack',
                'icon' => 'icons/makanan-anak.svg',
            ],
            [
                'name' => 'Makanan Bayi',
                'type' => ItemCategoryType::FOOD,
                'unit' => 'pack',
                'icon' => 'icons/makanan-bayi.svg',
            ],

            // Goods categories
            [
                'name' => 'Pakaian',
                'type' => ItemCategoryType::GOODS,
                'unit' => 'pcs',
                'icon' => 'icons/pakaian.svg',
            ],
            [
                'name' => 'Peralatan Mandi',
                'type' => ItemCategoryType::GOODS,
                'unit' => 'pcs',
                'icon' => 'icons/peralatan-mandi.svg',
            ],
            [
                'name' => 'Peralatan Rumah Tangga',
                'type' => ItemCategoryType::GOODS,
                'unit' => 'pcs',
                'icon' => 'icons/peralatan-rumah-tangga.svg',
            ],
            [
                'name' => 'Peralatan Sekolah',
                'type' => ItemCategoryType::GOODS,
                'unit' => 'pcs',
                'icon' => 'icons/peralatan-sekolah.svg',
            ],
        ];

        foreach ($categories as $category) {
            ItemCategory::firstOrCreate(
                ['name' => $category['name']],
                $category
            );
        }
    }
}
