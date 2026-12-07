<?php

namespace Database\Factories;

use App\Enums\ItemClaimStatus;
use App\Models\ItemClaim;
use App\Models\ItemDonation;
use App\Models\Location;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ItemClaim>
 */
class ItemClaimFactory extends Factory
{
    protected $model = ItemClaim::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'item_donation_id' => ItemDonation::factory(),
            'user_id' => User::factory(),
            'location_id' => Location::factory(),
            'quantity_claimed' => fake()->numberBetween(1, 50),
            'claim_date' => fake()->dateTimeBetween('-1 month', 'now'),
            'status' => ItemClaimStatus::PENDING_APPROVAL,
            'notes' => null,
        ];
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ItemClaimStatus::APPROVED,
        ]);
    }

    public function pickedUp(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ItemClaimStatus::PICKED_UP,
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ItemClaimStatus::REJECTED,
            'notes' => 'Jumlah klaim melebihi stok barang yang tersedia di posko.',
        ]);
    }
}
