<?php

namespace Database\Seeders;

use App\Enums\AccountStatus;
use App\Enums\FundraiserStatus;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class KycVerificationTestUserSeeder extends Seeder
{
    /**
     * Seed fresh unverified regular user accounts for KYC testing.
     */
    public function run(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            User::firstOrCreate(
                ['email' => "kyctest{$i}@dondu.id"],
                [
                    'name' => "KYC Tester {$i}",
                    'phone' => sprintf('08129900%04d', $i),
                    'role' => 'user',
                    'account_status' => AccountStatus::ACTIVE,
                    'fundraiser_status' => FundraiserStatus::NONE,
                    'email_verified_at' => now(),
                    'password' => Hash::make('password'),
                ]
            );
        }
    }
}
