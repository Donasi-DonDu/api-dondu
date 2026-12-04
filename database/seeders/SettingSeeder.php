<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        Setting::upsert([
            ['key' => 'platform_name',               'value' => 'DonDu'],
            ['key' => 'platform_tagline',            'value' => 'Platform Donasi Uang & Barang Terpercaya'],
            ['key' => 'min_withdrawal_amount',       'value' => '100000'],
        ], ['key']);
    }
}
