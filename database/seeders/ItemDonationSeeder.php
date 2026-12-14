<?php

namespace Database\Seeders;

use App\Enums\ItemCondition;
use App\Enums\ItemDonationStatus;
use App\Models\ItemCategory;
use App\Models\ItemDonation;
use Illuminate\Database\Seeder;

class ItemDonationSeeder extends Seeder
{
    /** @var array<string, ItemDonation> */
    public static array $donations = [];

    public function run(): void
    {
        $donors = UserSeeder::$donors;
        $category = ItemCategory::query()->first() ?? ItemCategory::factory()->create();

        self::$donations['available'] = ItemDonation::factory()->create([
            'user_id' => $donors[0]->id,
            'item_category_id' => $category->id,
            'title' => 'Pakaian Anak Layak Pakai',
            'condition' => ItemCondition::GoodUsed->value,
            'status' => ItemDonationStatus::Available->value,
            'pickup_province' => 'Jawa Timur',
            'pickup_city' => 'Sidoarjo',
            'pickup_district' => 'Waru',
            'pickup_latitude' => -7.35,
            'pickup_longitude' => 112.72,
        ]);

        self::$donations['unavailable'] = ItemDonation::factory()->create([
            'user_id' => $donors[1]->id,
            'item_category_id' => $category->id,
            'title' => 'Selimut Tebal Bersih',
            'condition' => ItemCondition::GoodUsed->value,
            'status' => ItemDonationStatus::Unavailable->value,
            'pickup_province' => 'Jawa Timur',
            'pickup_city' => 'Malang',
            'pickup_district' => 'Lowokwaru',
            'pickup_latitude' => -7.94,
            'pickup_longitude' => 112.61,
        ]);
    }
}
