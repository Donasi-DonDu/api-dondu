<?php

namespace Database\Factories;

use App\Enums\UsageReportType;
use App\Models\Campaign;
use App\Models\UsageReport;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UsageReport>
 */
class UsageReportFactory extends Factory
{
    protected $model = UsageReport::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'campaign_id' => Campaign::factory(),
            'withdrawal_id' => null,
            'title' => fake()->sentence(3),
            'description' => fake()->paragraph(),
            'amount_used' => fake()->randomFloat(2, 50000, 5000000),
            'receipt_image_url' => fake()->optional()->imageUrl(),
            'reported_at' => fake()->dateTimeBetween('-6 months', 'now'),
            'report_type' => fake()->randomElement([UsageReportType::MONEY, UsageReportType::ITEM]),
            'items_distributed' => fake()->numberBetween(0, 200),
        ];
    }
}
