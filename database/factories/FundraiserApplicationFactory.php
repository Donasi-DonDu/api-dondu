<?php

namespace Database\Factories;

use App\Enums\FundraiserStatus;
use App\Models\FundraiserApplication;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FundraiserApplication>
 */
class FundraiserApplicationFactory extends Factory
{
    protected $model = FundraiserApplication::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'ktp_number' => fake()->numerify('################'),
            'ktp_image_url' => fake()->imageUrl(),
            'bank_name' => fake()->company(),
            'bank_account_number' => fake()->numerify('############'),
            'bank_account_name' => fake()->name(),
            'agreed_terms' => true,
            'status' => FundraiserStatus::PENDING_VERIFICATION,
            'admin_notes' => null,
            'reviewed_at' => null,
        ];
    }

    /**
     * Indicate that the application is approved.
     */
    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => FundraiserStatus::APPROVED,
            'reviewed_at' => now(),
        ]);
    }

    /**
     * Indicate that the application is rejected.
     */
    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => FundraiserStatus::REJECTED,
            'reviewed_at' => now(),
        ]);
    }

    /**
     * Indicate that the application needs revision.
     */
    public function revisionNeeded(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => FundraiserStatus::REVISION_NEEDED,
            'reviewed_at' => now(),
        ]);
    }
}
