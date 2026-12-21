<?php

namespace Database\Seeders;

use App\Enums\AccountStatus;
use App\Enums\FundraiserStatus;
use App\Models\User;
use Database\Seeders\Concerns\SeedImageHelper;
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
                'avatar' => SeedImageHelper::ensureImage('avatars/seed/admin.jpg', 'Admin DonDu', 'Administrator', '#0F172A', 400, 400),
            ],
            [
                'email' => 'budi.verified@dondu.id',
                'name' => 'Budi Santoso',
                'phone' => '081200000002',
                'role' => 'user',
                'fundraiser_status' => FundraiserStatus::APPROVED,
                'account_status' => AccountStatus::ACTIVE,
                'address' => 'Jl. Dharmawangsa No. 25, Gubeng, Surabaya',
                'avatar' => SeedImageHelper::ensureImage('avatars/seed/budi.jpg', 'Budi Santoso', 'Verified Fundraiser', '#1D4ED8', 400, 400),
            ],
            [
                'email' => 'siti.verified@dondu.id',
                'name' => 'Siti Aminah',
                'phone' => '081300000003',
                'role' => 'user',
                'fundraiser_status' => FundraiserStatus::APPROVED,
                'account_status' => AccountStatus::ACTIVE,
                'address' => 'Jl. Soekarno Hatta No. 18, Lowokwaru, Malang',
                'avatar' => SeedImageHelper::ensureImage('avatars/seed/siti.jpg', 'Siti Aminah', 'Verified Fundraiser', '#047857', 400, 400),
            ],
            [
                'email' => 'andi.user@dondu.id',
                'name' => 'Andi Pratama',
                'phone' => '081400000004',
                'role' => 'user',
                'fundraiser_status' => FundraiserStatus::NONE,
                'account_status' => AccountStatus::ACTIVE,
                'address' => 'Jl. Ahmad Yani No. 5, Waru, Sidoarjo',
                'avatar' => SeedImageHelper::ensureImage('avatars/seed/andi.jpg', 'Andi Pratama', 'Donatur Aktif', '#0369A1', 400, 400),
            ],
            [
                'email' => 'rina.user@dondu.id',
                'name' => 'Rina Wijaya',
                'phone' => '081500000005',
                'role' => 'user',
                'fundraiser_status' => FundraiserStatus::NONE,
                'account_status' => AccountStatus::ACTIVE,
                'address' => 'Jl. Kartini No. 12, Kebomas, Gresik',
                'avatar' => SeedImageHelper::ensureImage('avatars/seed/rina.jpg', 'Rina Wijaya', 'Donatur Aktif', '#7C3AED', 400, 400),
            ],
            [
                'email' => 'dewi.pending@dondu.id',
                'name' => 'Dewi Lestari',
                'phone' => '081600000006',
                'role' => 'user',
                'fundraiser_status' => FundraiserStatus::PENDING_VERIFICATION,
                'account_status' => AccountStatus::ACTIVE,
                'address' => 'Jl. Diponegoro No. 40, Wonokromo, Surabaya',
                'avatar' => SeedImageHelper::ensureImage('avatars/seed/dewi.jpg', 'Dewi Lestari', 'Calon Fundraiser', '#B45309', 400, 400),
            ],
            [
                'email' => 'agus.revision@dondu.id',
                'name' => 'Agus Setiawan',
                'phone' => '081700000007',
                'role' => 'user',
                'fundraiser_status' => FundraiserStatus::REVISION_NEEDED,
                'account_status' => AccountStatus::ACTIVE,
                'address' => 'Jl. Pahlawan No. 88, Magersari, Mojokerto',
                'avatar' => SeedImageHelper::ensureImage('avatars/seed/agus.jpg', 'Agus Setiawan', 'Perlu Revisi KYC', '#BE123C', 400, 400),
            ],
            [
                'email' => 'maya.review@dondu.id',
                'name' => 'Maya Kusuma',
                'phone' => '081800000008',
                'role' => 'user',
                'fundraiser_status' => FundraiserStatus::NONE,
                'account_status' => AccountStatus::UNDER_REVIEW,
                'address' => 'Jl. Hayam Wuruk No. 14, Banyuwangi',
                'avatar' => SeedImageHelper::ensureImage('avatars/seed/maya.jpg', 'Maya Kusuma', 'Akun Ditinjau', '#475569', 400, 400),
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
