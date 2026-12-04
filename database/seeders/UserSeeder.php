<?php

namespace Database\Seeders;

use App\Enums\AccountStatus;
use App\Enums\FundraiserStatus;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

class UserSeeder extends Seeder
{
    /** @var User Admin user */
    public static User $admin;

    /** @var Collection<int, User> Fundraiser users (approved) */
    public static Collection $fundraisers;

    /** @var Collection<int, User> Regular donor users */
    public static Collection $donors;

    public function run(): void
    {
        self::$admin = User::factory()->admin()->create([
            'name' => 'Admin DonDu',
            'email' => 'admin@dondu.id',
            'phone' => '081234567890',
        ]);

        self::$fundraisers = User::factory()
            ->count(3)
            ->state(['fundraiser_status' => FundraiserStatus::APPROVED])
            ->create();

        self::$donors = User::factory()->count(5)->create();

        User::factory()->state(['account_status' => AccountStatus::INACTIVE])->create();
    }
}
