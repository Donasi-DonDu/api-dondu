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
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $targetAmount = fake()->numberBetween(5, 50) * 1000000;

        return [
            'user_id' => User::factory()->verified(),
            'category_id' => CampaignCategory::factory(),
            'title' => fake()->sentence(5),
            'description' => fake()->paragraph(3),
            'poster_url' => null,
            'purpose' => fake()->sentence(8),
            'beneficiaries' => 'Masyarakat terdampak di Jawa Timur',
            'fund_usage_plan' => fake()->paragraph(2),
            'donation_type' => DonationType::MONEY->value,
            'target_amount' => $targetAmount,
            'collected_amount' => 0,
            'donor_count' => 0,
            'start_date' => now()->subDays(7)->toDateString(),
            'end_date' => now()->addDays(30)->toDateString(),
            'status' => CampaignStatus::ACTIVE->value,
        ];
    }
}
