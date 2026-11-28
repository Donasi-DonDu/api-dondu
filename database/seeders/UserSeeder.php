<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = [
            [
                'name' => 'Admin DonDu',
                'email' => 'admin@dondu.id',
                'phone' => '081200000001',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'fundraiser_status' => null,
                'account_status' => 'active',
                'email_verified_at' => now(),
            ],
            [
                'name' => 'User Donatur',
                'email' => 'user@dondu.id',
                'phone' => '081200000002',
                'password' => Hash::make('password'),
                'role' => 'user',
                'fundraiser_status' => null,
                'account_status' => 'active',
                'email_verified_at' => now(),
            ],
            [
                'name' => 'Penggalang Dana',
                'email' => 'fundraiser@dondu.id',
                'phone' => '081200000003',
                'password' => Hash::make('password'),
                'role' => 'user',
                'fundraiser_status' => 'approved',
                'account_status' => 'active',
                'email_verified_at' => now(),
            ],
        ];

        foreach ($users as $userData) {
            User::updateOrCreate(
                ['email' => $userData['email']],
                $userData
            );
        }
    }
}
