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
        $defaultPrefs = [
            'email_notifications' => true,
            'campaign_updates' => true,
            'donation_receipts' => true,
            'chat_messages' => true,
        ];

        $users = [
            [
                'email' => 'admin@dondu.id',
                'name' => 'Admin DonDu',
                'phone' => '081100000001',
                'role' => 'admin',
                'fundraiser_status' => FundraiserStatus::APPROVED,
                'account_status' => AccountStatus::ACTIVE,
                'address' => 'Jl. Basuki Rahmat No. 10, Surabaya',
                'avatar' => 'avatars/seed/admin.jpg',
            ],
            [
                'email' => 'budi.verified@dondu.id',
                'name' => 'Budi Santoso',
                'phone' => '081200000002',
                'role' => 'user',
                'fundraiser_status' => FundraiserStatus::APPROVED,
                'account_status' => AccountStatus::ACTIVE,
                'address' => 'Jl. Dharmawangsa No. 25, Gubeng, Surabaya',
                'avatar' => 'avatars/seed/budi.jpg',
            ],
            [
                'email' => 'siti.verified@dondu.id',
                'name' => 'Siti Aminah',
                'phone' => '081300000003',
                'role' => 'user',
                'fundraiser_status' => FundraiserStatus::APPROVED,
                'account_status' => AccountStatus::ACTIVE,
                'address' => 'Jl. Soekarno Hatta No. 18, Lowokwaru, Malang',
                'avatar' => 'avatars/seed/siti.jpg',
            ],
            [
                'email' => 'andi.user@dondu.id',
                'name' => 'Andi Pratama',
                'phone' => '081400000004',
                'role' => 'user',
                'fundraiser_status' => FundraiserStatus::NONE,
                'account_status' => AccountStatus::ACTIVE,
                'address' => 'Jl. Ahmad Yani No. 5, Waru, Sidoarjo',
                'avatar' => 'avatars/seed/andi.jpg',
            ],
            [
                'email' => 'rina.user@dondu.id',
                'name' => 'Rina Wijaya',
                'phone' => '081500000005',
                'role' => 'user',
                'fundraiser_status' => FundraiserStatus::NONE,
                'account_status' => AccountStatus::ACTIVE,
                'address' => 'Jl. Kartini No. 12, Kebomas, Gresik',
                'avatar' => 'avatars/seed/rina.jpg',
            ],
            [
                'email' => 'dewi.pending@dondu.id',
                'name' => 'Dewi Lestari',
                'phone' => '081600000006',
                'role' => 'user',
                'fundraiser_status' => FundraiserStatus::PENDING_VERIFICATION,
                'account_status' => AccountStatus::ACTIVE,
                'address' => 'Jl. Diponegoro No. 40, Wonokromo, Surabaya',
                'avatar' => 'avatars/seed/dewi.jpg',
            ],
            [
                'email' => 'agus.revision@dondu.id',
                'name' => 'Agus Setiawan',
                'phone' => '081700000007',
                'role' => 'user',
                'fundraiser_status' => FundraiserStatus::REVISION_NEEDED,
                'account_status' => AccountStatus::ACTIVE,
                'address' => 'Jl. Pahlawan No. 88, Magersari, Mojokerto',
                'avatar' => 'avatars/seed/agus.jpg',
            ],
            [
                'email' => 'maya.review@dondu.id',
                'name' => 'Maya Kusuma',
                'phone' => '081800000008',
                'role' => 'user',
                'fundraiser_status' => FundraiserStatus::NONE,
                'account_status' => AccountStatus::UNDER_REVIEW,
                'address' => 'Jl. Hayam Wuruk No. 14, Banyuwangi',
                'avatar' => 'avatars/seed/maya.jpg',
            ],
        ];

        foreach ($users as $userData) {
            User::updateOrCreate(
                ['email' => $userData['email']],
                array_merge($userData, [
                    'password' => $password,
                    'email_verified_at' => now(),
                    'notification_preferences' => $defaultPrefs,
                ])
            );
        }
    }
}
