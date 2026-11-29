<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $settings = [
            [
                'key' => 'platform_name',
                'value' => 'DonDu',
            ],
            [
                'key' => 'platform_description',
                'value' => 'Platform donasi uang dan barang untuk membantu sesama.',
            ],
            [
                'key' => 'platform_email',
                'value' => 'info@dondu.id',
            ],
            [
                'key' => 'platform_phone',
                'value' => '081234567890',
            ],
            [
                'key' => 'platform_address',
                'value' => 'Jl. Donasi No. 1, Jakarta Pusat',
            ],
            [
                'key' => 'minimum_withdrawal_amount',
                'value' => '50000',
            ],
            [
                'key' => 'donation_fee_percentage',
                'value' => '2.5',
            ],
            [
                'key' => 'item_donation_fee_percentage',
                'value' => '1.5',
            ],
        ];

        foreach ($settings as $setting) {
            Setting::firstOrCreate(
                ['key' => $setting['key']],
                $setting
            );
        }
    }
}
