<?php

namespace Database\Seeders;

use App\Enums\CampaignStatus;
use App\Enums\DonationType;
use App\Models\Campaign;
use App\Models\CampaignCategory;
use App\Models\User;
use Illuminate\Database\Seeder;

class CampaignSeeder extends Seeder
{
    public function run(): void
    {
        $budi = User::where('email', 'budi.verified@dondu.id')->firstOrFail();
        $siti = User::where('email', 'siti.verified@dondu.id')->firstOrFail();

        $bencana = CampaignCategory::where('slug', 'bencana-alam')->firstOrFail();
        $pendidikan = CampaignCategory::where('slug', 'pendidikan')->firstOrFail();

        $campaigns = [
            [
                'user_id' => $budi->id,
                'category_id' => $bencana->id,
                'title' => 'Bantuan Darurat Banjir Sidoarjo & Sekitarnya',
                'target_amount' => 25000000,
                'collected_amount' => 500000,
                'donor_count' => 2,
                'status' => CampaignStatus::ACTIVE->value,
            ],
            [
                'user_id' => $siti->id,
                'category_id' => $pendidikan->id,
                'title' => 'Beasiswa Alat Tulis Anak Pesisir Malang Selatan',
                'target_amount' => 15000000,
                'collected_amount' => 250000,
                'donor_count' => 1,
                'status' => CampaignStatus::ACTIVE->value,
            ],
        ];

        foreach ($campaigns as $campaignData) {
            $attributes = Campaign::factory()->make([
                'user_id' => $campaignData['user_id'],
                'category_id' => $campaignData['category_id'],
                'title' => $campaignData['title'],
                'donation_type' => DonationType::MONEY->value,
                'target_amount' => $campaignData['target_amount'],
                'collected_amount' => $campaignData['collected_amount'],
                'donor_count' => $campaignData['donor_count'],
                'status' => $campaignData['status'],
            ])->toArray();

            Campaign::updateOrCreate(
                [
                    'user_id' => $campaignData['user_id'],
                    'title' => $campaignData['title'],
                ],
                $attributes
            );
        }
    }
}
