<?php

namespace Database\Seeders;

use App\Models\Notification;
use App\Models\NotificationRead;
use App\Models\User;
use Illuminate\Database\Seeder;

class NotificationSeeder extends Seeder
{
    public function run(): void
    {
        $budi = User::where('email', 'budi.verified@dondu.id')->firstOrFail();
        $andi = User::where('email', 'andi.user@dondu.id')->firstOrFail();
        $dewi = User::where('email', 'dewi.pending@dondu.id')->firstOrFail();

        $userNotifications = [
            [
                'user_id' => $budi->id,
                'target_role' => null,
                'title' => 'Pencairan Dana Disetujui',
                'message' => 'Pengajuan pencairan dana sebesar Rp 1.000.000 untuk kampanye Bantuan Darurat Banjir Sidoarjo telah ditransfer.',
                'read_at' => now()->subDays(3),
            ],
            [
                'user_id' => $budi->id,
                'target_role' => null,
                'title' => 'Donasi Baru Diterima',
                'message' => 'Anda menerima donasi sebesar Rp 250.000 pada kampanye Bantuan Darurat Banjir Sidoarjo.',
                'read_at' => null,
            ],
            [
                'user_id' => $andi->id,
                'target_role' => null,
                'title' => 'Pembayaran Donasi Berhasil',
                'message' => 'Terima kasih! Donasi Anda sebesar Rp 250.000 (DON-SEED-0001) telah berhasil diverifikasi.',
                'read_at' => now()->subDays(9),
            ],
            [
                'user_id' => $dewi->id,
                'target_role' => null,
                'title' => 'Pengajuan KYC Sedang Ditinjau',
                'message' => 'Pengajuan fundraiser Anda (FA-20261210-0003) sedang dalam proses verifikasi oleh tim admin DonDu.',
                'read_at' => null,
            ],
        ];

        foreach ($userNotifications as $notif) {
            Notification::updateOrCreate(
                [
                    'user_id' => $notif['user_id'],
                    'title' => $notif['title'],
                ],
                $notif
            );
        }

        $broadcastUser = Notification::updateOrCreate(
            [
                'user_id' => null,
                'target_role' => 'user',
                'title' => 'Fitur Donasi Barang P2P Kini Lebih Mudah',
            ],
            [
                'message' => 'Sekarang Anda dapat berdiskusi langsung dengan pemilik barang melalui fitur Chat sebelum melakukan pengambilan.',
                'read_at' => null,
            ]
        );

        NotificationRead::updateOrCreate(
            [
                'notification_id' => $broadcastUser->id,
                'user_id' => $andi->id,
            ],
            [
                'read_at' => now()->subDay(),
            ]
        );

        Notification::updateOrCreate(
            [
                'user_id' => null,
                'target_role' => 'admin',
                'title' => 'Ada Pengajuan KYC & Barang Menunggu Moderasi',
            ],
            [
                'message' => 'Terdapat 1 pengajuan fundraiser baru dan 2 donasi barang yang menunggu tinjauan admin.',
                'read_at' => null,
            ]
        );
    }
}
