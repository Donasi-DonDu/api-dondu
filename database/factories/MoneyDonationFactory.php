<?php

namespace Database\Factories;

use App\Models\Campaign;
use App\Models\MoneyDonation;
use App\Models\User;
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
            'user_id' => User::factory(),
            'campaign_id' => Campaign::factory(),
            'transaction_code' => 'DONDU-'.now()->format('Ymd').'-'.fake()->unique()->numerify('####'),
            'amount' => fake()->randomFloat(2, 10000, 10000000),
            'donor_name' => fake()->name(),
            'is_anonymous' => fake()->boolean(),
            'message' => fake()->optional()->sentence(),
            'payment_status' => 'pending',
            'payment_method' => fake()->randomElement(['qris', 'briva', 'bcava', 'bniva', 'mandiriva', 'gopay']),
            'payment_url' => fake()->optional()->url(),
            'paid_at' => null,
            'expired_at' => fake()->optional()->dateTimeBetween('+1 hour', '+1 day'),
        ];
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'payment_status' => 'paid',
            'paid_at' => now(),
        ]);
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'payment_status' => 'pending',
            'paid_at' => null,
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
