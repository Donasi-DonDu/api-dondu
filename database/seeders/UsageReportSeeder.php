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
            'title' => 'Penyaluran Paket Sembako Wilayah Jakarta Timur',
            'description' => 'Penyaluran sembako untuk 50 KK di wilayah Jakarta Timur.',
            'amount_used' => 4500000,
            'receipt_image_url' => 'https://images.unsplash.com/photo-1554224154-26032ffc0d07?auto=format&fit=crop&w=800&q=80',
        ]);

        UsageReport::factory()->create([
            'campaign_id' => $campaign->id,
            'report_type' => UsageReportType::ITEM,
            'title' => 'Penerimaan & Distribusi Beras dan ATK',
            'description' => 'Penerimaan 200 kg beras dan 50 box ATK dari donatur.',
            'receipt_image_url' => 'https://images.unsplash.com/photo-1554224155-8d04cb21cd6c?auto=format&fit=crop&w=800&q=80',
        ]);
    }
}
