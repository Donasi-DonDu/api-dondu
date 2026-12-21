<?php

namespace Database\Seeders;

use App\Enums\MoneyDonationStatus;
use App\Models\MoneyDonation;
use App\Models\PaymentLog;
use Illuminate\Database\Seeder;

class PaymentLogSeeder extends Seeder
{
    public function run(): void
    {
        $donations = MoneyDonation::whereIn('payment_status', [
            MoneyDonationStatus::Paid->value,
            MoneyDonationStatus::Expired->value,
            MoneyDonationStatus::Failed->value,
        ])->get();

        foreach ($donations as $donation) {
            $webhookStatus = match ($donation->payment_status) {
                MoneyDonationStatus::Paid->value => 'settlement',
                MoneyDonationStatus::Expired->value => 'expire',
                default => 'deny',
            };

            $externalRef = 'MID-'.$donation->transaction_code;

            PaymentLog::updateOrCreate(
                [
                    'money_donation_id' => $donation->id,
                    'external_reference' => $externalRef,
                ],
                [
                    'payment_channel' => $donation->payment_method,
                    'webhook_status' => $webhookStatus,
                    'raw_payload' => [
                        'order_id' => $donation->transaction_code,
                        'transaction_id' => $externalRef,
                        'payment_type' => $donation->payment_method,
                        'transaction_status' => $webhookStatus,
                        'gross_amount' => (string) $donation->amount,
                        'status_code' => $webhookStatus === 'settlement' ? '200' : '202',
                    ],
                    'received_at' => $donation->paid_at ?? $donation->expired_at ?? now(),
                ]
            );
        }
    }
}
