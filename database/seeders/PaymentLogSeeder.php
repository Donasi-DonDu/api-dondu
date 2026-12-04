<?php

namespace Database\Seeders;

use App\Models\PaymentLog;
use Illuminate\Database\Seeder;

class PaymentLogSeeder extends Seeder
{
    public function run(): void
    {
        PaymentLog::factory()->create([
            'money_donation_id' => MoneyDonationSeeder::$donations['paid_1']->id,
            'payment_channel' => 'midtrans',
            'webhook_status' => 'success',
            'raw_payload' => ['transaction_time' => now()->toISOString()],
        ]);
    }
}
