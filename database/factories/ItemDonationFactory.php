<?php

namespace Database\Factories;

use App\Enums\ItemAvailabilityType;
use App\Enums\ItemCondition;
use App\Enums\ItemDonationStatus;
use App\Enums\ItemMeetupPreference;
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
            'item_category_id' => ItemCategory::factory(),
            'title' => fake()->words(3, true),
            'description' => fake()->sentence(),
            'tags' => ['donasi', 'layak-pakai'],
            'sku' => null,
            'condition' => ItemCondition::New->value,
            'availability_type' => ItemAvailabilityType::InStock->value,
            'quantity' => fake()->numberBetween(1, 10),
            'unit' => 'pcs',
            'status' => ItemDonationStatus::Available->value,
            'pickup_province' => 'Jawa Timur',
            'pickup_city' => 'Sidoarjo',
            'pickup_district' => 'Waru',
            'pickup_latitude' => -7.35,
            'pickup_longitude' => 112.72,
            'pickup_radius_km' => 3,
            'meetup_preferences' => [ItemMeetupPreference::PublicMeetup->value],
            'expired_at' => null,
            'metadata' => null,
            'rejection_reason' => null,
            'reviewed_by' => null,
            'reviewed_at' => null,
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (): array => [
            'status' => ItemDonationStatus::Draft->value,
        ]);
    }

    public function pendingModeration(): static
    {
        return $this->state(fn (): array => [
            'status' => ItemDonationStatus::PendingModeration->value,
        ]);
    }

    public function rejected(string $reason = 'Foto barang kurang jelas.'): static
    {
        return $this->state(fn (): array => [
            'status' => ItemDonationStatus::Rejected->value,
            'rejection_reason' => $reason,
            'reviewed_at' => now(),
        ]);
    }
}
