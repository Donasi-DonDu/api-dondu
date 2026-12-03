<?php

namespace Database\Factories;

use App\Enums\WithdrawalStatus;
use App\Models\Campaign;
use App\Models\User;
use App\Models\Withdrawal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Withdrawal>
 */
class WithdrawalFactory extends Factory
{
    protected $model = Withdrawal::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'campaign_id' => Campaign::factory(),
            'user_id' => User::factory(),
            'amount' => fake()->randomFloat(2, 100000, 10000000),
            'bank_name' => fake()->randomElement(['BCA', 'BNI', 'BRI', 'Mandiri']),
            'bank_account_number' => fake()->numerify('############'),
            'bank_account_name' => fake()->name(),
            'purpose_note' => fake()->sentence(),
            'proof_transfer_url' => fake()->optional()->imageUrl(),
            'status' => WithdrawalStatus::PENDING,
            'admin_notes' => null,
            'processed_at' => null,
            'reviewed_at' => null,
            'transfer_reference' => null,
        ];
    }

    public function disbursed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => WithdrawalStatus::DISBURSED,
            'processed_at' => now(),
            'transfer_reference' => 'TRF-'.fake()->unique()->numerify('######'),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => WithdrawalStatus::REJECTED,
            'reviewed_at' => now(),
            'admin_notes' => fake()->sentence(),
        ]);
    }
}
