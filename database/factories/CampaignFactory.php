<?php

namespace Database\Factories;

use App\Models\Campaign;
use App\Models\CampaignCategory;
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
            'user_id' => \App\Models\User::factory()->fundraiser(),
            'category_id' => CampaignCategory::factory(),
            'title' => fake()->sentence(3),
            'slug' => fake()->unique()->slug(),
            'description' => fake()->paragraph(),
            'poster_url' => fake()->imageUrl(),
            'purpose' => fake()->sentence(),
            'beneficiaries' => fake()->sentence(),
            'fund_usage_plan' => fake()->paragraph(),
            'donation_type' => fake()->randomElement(['uang', 'barang', 'keduanya']),
            'target_amount' => fake()->randomFloat(2, 1000000, 100000000),
            'collected_amount' => 0,
            'start_date' => fake()->date(),
            'end_date' => fake()->dateTimeBetween('+1 month', '+1 year'),
            'status' => fake()->randomElement(['draft', 'menunggu_verifikasi', 'aktif', 'selesai', 'ditolak']),
        ];
    }

    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'aktif',
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'ditolak',
        ]);
    }
}