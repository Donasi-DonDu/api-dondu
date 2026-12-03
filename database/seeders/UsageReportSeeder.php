<?php

namespace Database\Seeders;

use App\Enums\UsageReportType;
use App\Models\UsageReport;
use Illuminate\Database\Seeder;

class UsageReportSeeder extends Seeder
{
    public function run(): void
    {
        $campaign = CampaignSeeder::$campaigns['active_both'];
        $withdrawal = WithdrawalSeeder::$withdrawals['disbursed'];

        UsageReport::factory()->create([
            'campaign_id' => $campaign->id,
            'withdrawal_id' => $withdrawal->id,
            'report_type' => UsageReportType::MONEY,
            'description' => 'Penyaluran sembako untuk 50 KK di wilayah Jakarta Timur.',
            'amount_used' => 4500000,
            'receipt_image_url' => fake()->imageUrl(),
        ]);

        UsageReport::factory()->create([
            'campaign_id' => $campaign->id,
            'report_type' => UsageReportType::ITEM,
            'description' => 'Penerimaan 200 kg beras dan 50 box ATK dari donatur.',
        ]);
    }
}
