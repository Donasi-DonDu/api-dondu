<?php

namespace Database\Factories;

use App\Models\ItemDonation;
use Illuminate\Database\Eloquent\Factories\Factory;

class ItemImageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'item_donation_id' => ItemDonation::factory(),
            'image_path' => 'item-donations/sample.jpg',
            'is_primary' => true,
            'sort_order' => 0,
        ];
    }
}
