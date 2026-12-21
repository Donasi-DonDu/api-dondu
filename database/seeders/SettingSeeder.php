<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            'support_email' => 'support@dondu.id',
            'support_phone' => '081100009999',
            'donation_guide' => "1. Pilih kampanye atau barang yang ingin dibantu.\n2. Lakukan pembayaran melalui metode resmi yang tersedia.\n3. Pantau laporan penggunaan dana secara berkala di halaman transparansi.",
            'terms_and_conditions' => 'Dengan menggunakan platform DonDu, pengguna setuju untuk memberikan informasi yang jujur, tidak menyalahgunakan dana donasi, serta mematuhi ketentuan verifikasi KYC dan moderasi konten.',
            'maintenance_mode' => 'false',
        ];

        foreach ($settings as $key => $value) {
            Setting::updateOrCreate(
                ['key' => $key],
                ['value' => $value]
            );
        }
    }
}
