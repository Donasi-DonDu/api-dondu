<?php

namespace Database\Factories;

use App\Models\ItemDonation;
use App\Models\ItemImage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ItemImage>
 */
class ItemImageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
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
