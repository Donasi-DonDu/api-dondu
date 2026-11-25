<?php

namespace Database\Factories;

use App\Models\MoneyDonation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MoneyDonation>
 */
class MoneyDonationFactory extends Factory
{
    protected $model = MoneyDonation::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => \App\Models\User::factory(),
            'campaign_id' => \App\Models\Campaign::factory(),
            'transaction_code' => 'TRX-' . fake()->unique()->numerify('########'),
            'amount' => fake()->randomFloat(2, 10000, 10000000),
            'donor_name' => fake()->name(),
            'is_anonymous' => fake()->boolean(),
            'message' => fake()->optional()->sentence(),
            'payment_status' => 'pending',
        ];
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'payment_status' => 'paid',
        ]);
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'payment_status' => 'pending',
        ]);
    }

    public function failed(): static
    {
        return $this->state(fn (array $attributes) => [
            'payment_status' => 'failed',
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'payment_status' => 'expired',
        ]);
    }
}