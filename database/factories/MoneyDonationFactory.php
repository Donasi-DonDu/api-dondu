<?php

namespace Database\Factories;

use App\Enums\MoneyDonationStatus;
use App\Enums\PaymentMethod;
use App\Models\Campaign;
use App\Models\MoneyDonation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<MoneyDonation>
 */
class MoneyDonationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'campaign_id' => Campaign::factory(),
            'transaction_code' => 'DON-'.strtoupper(Str::random(10)),
            'amount' => fake()->numberBetween(1, 20) * 25000,
            'donor_name' => fake()->name(),
            'is_anonymous' => false,
            'message' => fake()->sentence(),
            'payment_status' => MoneyDonationStatus::Paid->value,
            'payment_code' => 'PAY-'.strtoupper(Str::random(8)),
            'payment_method' => PaymentMethod::Qris->value,
            'payment_url' => null,
            'paid_at' => now(),
            'expired_at' => now()->addDay(),
        ];
    }
}
