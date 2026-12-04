<?php

namespace Database\Seeders;

use App\Models\Notification;
use Illuminate\Database\Seeder;

class NotificationSeeder extends Seeder
{
    public function run(): void
    {
        $admin = UserSeeder::$admin;
        $fundraisers = UserSeeder::$fundraisers;
        $donors = UserSeeder::$donors;

        // Bulk notifications
        Notification::factory()->count(3)->create(['user_id' => $admin->id]);
        Notification::factory()->count(5)->create(['user_id' => $fundraisers[0]->id]);
        Notification::factory()->count(2)->create(['user_id' => $donors[0]->id]);

        // Specific notifications
        Notification::factory()->create([
            'user_id' => $fundraisers[0]->id,
            'title' => 'Donasi baru masuk',
            'message' => 'Anda menerima donasi uang sebesar Rp 500.000 dari Bpk. Andi.',
            'target_role' => 'user',
            'read_at' => null,
        ]);

        Notification::factory()->create([
            'user_id' => $fundraisers[0]->id,
            'title' => 'Barang diterima',
            'message' => 'Donasi barang Anda telah dikonfirmasi penerimaan oleh penggalang dana.',
            'target_role' => 'user',
            'read_at' => now()->subHour(),
        ]);

        Notification::factory()->create([
            'user_id' => $admin->id,
            'title' => 'Pengajuan kampanye baru',
            'message' => 'Terdapat 2 kampanye yang menunggu verifikasi admin.',
            'target_role' => 'admin',
            'read_at' => null,
        ]);
    }
}
