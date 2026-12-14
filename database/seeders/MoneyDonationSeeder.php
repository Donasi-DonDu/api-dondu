<?php

namespace Database\Seeders;

use App\Enums\MoneyDonationStatus;
use App\Enums\PaymentMethod;
use App\Models\Campaign;
use App\Models\MoneyDonation;
use App\Models\User;
use Illuminate\Database\Seeder;

class MoneyDonationSeeder extends Seeder
{
    public function run(): void
    {
        $andi = User::where('email', 'andi.user@dondu.id')->firstOrFail();
        $rina = User::where('email', 'rina.user@dondu.id')->firstOrFail();

        $campaigns = Campaign::orderBy('id')->get();

        if ($campaigns->isEmpty()) {
            return;
        }

        $firstCampaign = $campaigns->first();
        $secondCampaign = $campaigns->count() > 1 ? $campaigns->get(1) : $firstCampaign;

        $donations = [
            [
                'transaction_code' => 'DON-SEED-0001',
                'user_id' => $andi->id,
                'campaign_id' => $firstCampaign->id,
                'amount' => 250000,
                'donor_name' => $andi->name,
                'payment_method' => PaymentMethod::Qris->value,
                'payment_status' => MoneyDonationStatus::Paid->value,
            ],
            [
                'transaction_code' => 'DON-SEED-0002',
                'user_id' => $rina->id,
                'campaign_id' => $firstCampaign->id,
                'amount' => 250000,
                'donor_name' => $rina->name,
                'payment_method' => PaymentMethod::BcaVa->value,
                'payment_status' => MoneyDonationStatus::Paid->value,
            ],
            [
                'transaction_code' => 'DON-SEED-0003',
                'user_id' => $andi->id,
                'campaign_id' => $secondCampaign->id,
                'amount' => 250000,
                'donor_name' => $andi->name,
                'payment_method' => PaymentMethod::Gopay->value,
                'payment_status' => MoneyDonationStatus::Paid->value,
            ],
        ];

        foreach ($donations as $donationData) {
            $attributes = MoneyDonation::factory()->make($donationData)->toArray();

            MoneyDonation::updateOrCreate(
                ['transaction_code' => $donationData['transaction_code']],
                $attributes
            );
        }
    }
}
