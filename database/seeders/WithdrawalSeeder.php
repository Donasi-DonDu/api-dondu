<?php

namespace Database\Seeders;

use App\Enums\WithdrawalStatus;
use App\Models\Withdrawal;
use Illuminate\Database\Seeder;

class WithdrawalSeeder extends Seeder
{
    /** @var array<string, Withdrawal> */
    public static array $withdrawals = [];

    public function run(): void
    {
        $campaigns = CampaignSeeder::$campaigns;

        self::$withdrawals['disbursed'] = Withdrawal::factory()
            ->disbursed()
            ->create([
                'campaign_id' => $campaigns['active_both']->id,
                'user_id' => $campaigns['active_both']->user_id,
                'amount' => 5000000,
            ]);

        self::$withdrawals['pending'] = Withdrawal::factory()
            ->state(['status' => WithdrawalStatus::Pending])
            ->create([
                'campaign_id' => $campaigns['completed']->id,
                'user_id' => $campaigns['completed']->user_id,
                'amount' => 2000000,
            ]);

        self::$withdrawals['rejected'] = Withdrawal::factory()
            ->rejected()
            ->create([
                'campaign_id' => $campaigns['active_money']->id,
                'user_id' => $campaigns['active_money']->user_id,
                'amount' => 1000000,
                'admin_notes' => 'Laporan penggunaan dana belum dilampirkan.',
            ]);
    }
}
