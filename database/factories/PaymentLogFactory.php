<?php

namespace Database\Factories;

use App\Models\MoneyDonation;
use App\Models\PaymentLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentLog>
 */
class PaymentLogFactory extends Factory
{
    protected $model = PaymentLog::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'money_donation_id' => MoneyDonation::factory(),
            'external_reference' => fake()->unique()->numerify('REF-########'),
            'payment_channel' => fake()->randomElement(['midtrans', 'xendit', 'mock']),
            'raw_payload' => [],
            'webhook_status' => fake()->randomElement(['success', 'failed', null]),
            'received_at' => fake()->optional()->dateTimeBetween('-1 month', 'now'),
        ];
    }
}
