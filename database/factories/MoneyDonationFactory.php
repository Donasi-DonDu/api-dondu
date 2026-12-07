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

    /** @var list<string> */
    private const MESSAGES = [
        'Semoga bantuan ini dapat meringankan beban saudara-saudara kita.',
        'Bismillah, semoga berkah dan bermanfaat bagi para penerima.',
        'Tetap semangat dan lekas pulih, doa terbaik dari kami sekeluarga.',
        'Titip rezeki untuk adik-adik, semoga semangat belajarnya terus menyala.',
        'Semoga penyalurannya lancar dan tepat sasaran.',
        'Salam hangat dan kepedulian untuk sesama.',
    ];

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
            'amount' => fake()->randomElement([25000, 50000, 100000, 150000, 250000, 500000, 1000000, 2500000]),
            'donor_name' => fake('id_ID')->name(),
            'is_anonymous' => fake()->boolean(25),
            'message' => fake()->optional(0.8)->randomElement(self::MESSAGES),
            'payment_status' => 'pending',
            'payment_method' => fake()->randomElement(['qris', 'briva', 'bcava', 'bniva', 'mandiriva', 'gopay']),
            'payment_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/'.fake()->uuid(),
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
