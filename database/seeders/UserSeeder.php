<?php

namespace Database\Seeders;

use App\Enums\AccountStatus;
use App\Enums\FundraiserStatus;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('Password123!');

        $users = [
            [
                'email' => 'admin@dondu.id',
                'name' => 'Admin DonDu',
                'phone' => '081100000001',
                'role' => 'admin',
                'fundraiser_status' => FundraiserStatus::APPROVED,
                'account_status' => AccountStatus::ACTIVE,
                'address' => 'Jl. Basuki Rahmat No. 10, Surabaya',
            ],
            [
                'email' => 'budi.verified@dondu.id',
                'name' => 'Budi Santoso',
                'phone' => '081200000002',
                'role' => 'user',
                'fundraiser_status' => FundraiserStatus::APPROVED,
                'account_status' => AccountStatus::ACTIVE,
                'address' => 'Jl. Dharmawangsa No. 25, Gubeng, Surabaya',
            ],
            [
                'email' => 'siti.verified@dondu.id',
                'name' => 'Siti Aminah',
                'phone' => '081300000003',
                'role' => 'user',
                'fundraiser_status' => FundraiserStatus::APPROVED,
                'account_status' => AccountStatus::ACTIVE,
                'address' => 'Jl. Soekarno Hatta No. 18, Lowokwaru, Malang',
            ],
            [
                'email' => 'andi.user@dondu.id',
                'name' => 'Andi Pratama',
                'phone' => '081400000004',
                'role' => 'user',
                'fundraiser_status' => FundraiserStatus::NONE,
                'account_status' => AccountStatus::ACTIVE,
                'address' => 'Jl. Ahmad Yani No. 5, Waru, Sidoarjo',
            ],
            [
                'email' => 'rina.user@dondu.id',
                'name' => 'Rina Wijaya',
                'phone' => '081500000005',
                'role' => 'user',
                'fundraiser_status' => FundraiserStatus::NONE,
                'account_status' => AccountStatus::ACTIVE,
                'address' => 'Jl. Kartini No. 12, Kebomas, Gresik',
            ],
            [
                'email' => 'dewi.pending@dondu.id',
                'name' => 'Dewi Lestari',
                'phone' => '081600000006',
                'role' => 'user',
                'fundraiser_status' => FundraiserStatus::PENDING_VERIFICATION,
                'account_status' => AccountStatus::ACTIVE,
                'address' => 'Jl. Diponegoro No. 40, Wonokromo, Surabaya',
            ],
        ];

        foreach ($users as $userData) {
            User::updateOrCreate(
                ['email' => $userData['email']],
                array_merge($userData, [
                    'password' => $password,
                    'email_verified_at' => now(),
                ])
            );
        }
    }
}
