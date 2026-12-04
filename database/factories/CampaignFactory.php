<?php

namespace Database\Factories;

use App\Enums\CampaignStatus;
use App\Enums\DonationType;
use App\Models\Campaign;
use App\Models\CampaignCategory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Campaign>
 */
class CampaignFactory extends Factory
{
    protected $model = Campaign::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->fundraiser(),
            'category_id' => CampaignCategory::factory(),
            'title' => fake()->sentence(3),
            'description' => fake()->paragraph(),
            'poster_url' => fake()->imageUrl(),
            'purpose' => fake()->sentence(),
            'beneficiaries' => fake()->sentence(),
            'fund_usage_plan' => fake()->paragraph(),
            'donation_type' => DonationType::BOTH,
            'target_amount' => fake()->randomFloat(2, 1000000, 100000000),
            'collected_amount' => 0,
            'donor_count' => 0,
            'start_date' => fake()->date(),
            'end_date' => fake()->dateTimeBetween('+1 month', '+1 year'),
            'status' => CampaignStatus::DRAFT,
        ];
    }

    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => CampaignStatus::ACTIVE,
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => CampaignStatus::REJECTED,
        ]);
    }

    public function pendingVerification(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => CampaignStatus::PENDING_VERIFICATION,
        ]);
    }

    public function revisionNeeded(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => CampaignStatus::REVISION_NEEDED,
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => CampaignStatus::COMPLETED,
        ]);
    }

    public function draft(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => CampaignStatus::DRAFT,
        ]);
    }
}
