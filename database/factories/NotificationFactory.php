<?php

namespace Database\Factories;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Notification>
 */
class NotificationFactory extends Factory
{
    protected $model = Notification::class;

    /** @var list<array{title: string, message: string, target_role: string}> */
    private const NOTIFICATIONS = [
        [
            'title' => 'Donasi Anda telah diterima',
            'message' => 'Terima kasih atas donasi Anda. Dana telah diteruskan ke kampanye tujuan.',
            'target_role' => 'user',
        ],
        [
            'title' => 'Laporan penyaluran terbaru',
            'message' => 'Penggalang dana baru saja mengunggah laporan penyaluran dana dan dokumentasi.',
            'target_role' => 'user',
        ],
        [
            'title' => 'Pengajuan penggalang dana baru',
            'message' => 'Terdapat pengajuan verifikasi KTP penggalang dana yang menunggu peninjauan.',
            'target_role' => 'admin',
        ],
        [
            'title' => 'Jadwal pengiriman barang terkonfirmasi',
            'message' => 'Donatur telah menjadwalkan pengiriman bantuan barang ke posko Anda.',
            'target_role' => 'user',
        ],
    ];

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $item = fake()->randomElement(self::NOTIFICATIONS);

        return [
            'user_id' => User::factory(),
            'target_role' => $item['target_role'],
            'title' => $item['title'],
            'message' => $item['message'],
            'read_at' => fake()->optional()->dateTimeBetween('-1 week', 'now'),
        ];
    }
}
