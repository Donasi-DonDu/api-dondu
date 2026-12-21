<?php

namespace Database\Seeders;

use App\Models\Campaign;
use App\Models\Conversation;
use App\Models\ItemDonation;
use App\Models\Message;
use App\Models\User;
use Database\Seeders\Concerns\SeedImageHelper;
use Illuminate\Database\Seeder;

class ConversationSeeder extends Seeder
{
    public function run(): void
    {
        $budi = User::where('email', 'budi.verified@dondu.id')->firstOrFail();
        $siti = User::where('email', 'siti.verified@dondu.id')->firstOrFail();
        $andi = User::where('email', 'andi.user@dondu.id')->firstOrFail();
        $rina = User::where('email', 'rina.user@dondu.id')->firstOrFail();

        $banjir = Campaign::where('title', 'Bantuan Darurat Banjir Sidoarjo & Sekitarnya')->first();
        $tasSekolah = ItemDonation::where('title', 'Tas Sekolah & Paket Buku Tulis Baru')->first();
        $jaket = ItemDonation::where('title', 'Jaket & Kaos Dewasa Layak Pakai')->first();

        if ($banjir !== null) {
            $conv1 = Conversation::updateOrCreate(
                [
                    'campaign_id' => $banjir->id,
                    'donor_id' => $andi->id,
                ],
                [
                    'item_donation_id' => null,
                    'fundraiser_id' => $budi->id,
                    'donor_favorite_at' => now()->subDays(2),
                    'last_message_at' => now()->subHours(5),
                ]
            );

            $this->seedMessages($conv1->id, [
                [
                    'sender_id' => $andi->id,
                    'content' => 'Halo Pak Budi, apakah posko banjir di Tanggulangin juga menerima bantuan langsung?',
                    'image_path' => null,
                    'read_at' => now()->subHours(6),
                    'created_at' => now()->subHours(6),
                ],
                [
                    'sender_id' => $budi->id,
                    'content' => 'Halo Mas Andi, betul kami buka posko setiap hari pukul 08.00 - 20.00 WIB. Berikut foto kondisi penyaluran pagi tadi.',
                    'image_path' => SeedImageHelper::ensureImage('chat-images/seed/chat-posko-banjir.jpg', 'Dokumentasi Posko Banjir', 'Penyaluran Sembako', '#1E40AF', 800, 600),
                    'read_at' => null,
                    'created_at' => now()->subHours(5),
                ],
            ]);
        }

        if ($tasSekolah !== null) {
            $conv2 = Conversation::updateOrCreate(
                [
                    'item_donation_id' => $tasSekolah->id,
                    'donor_id' => $rina->id,
                ],
                [
                    'campaign_id' => null,
                    'fundraiser_id' => $siti->id,
                    'fundraiser_favorite_at' => now()->subDay(),
                    'last_message_at' => now()->subHours(3),
                ]
            );

            $this->seedMessages($conv2->id, [
                [
                    'sender_id' => $rina->id,
                    'content' => 'Permisi Kak Siti, apakah 2 paket tas sekolahnya masih tersedia untuk anak panti asuhan?',
                    'image_path' => null,
                    'read_at' => now()->subHours(4),
                    'created_at' => now()->subHours(4),
                ],
                [
                    'sender_id' => $siti->id,
                    'content' => 'Masih tersedia Kak Rina. Bisa diambil langsung di Lowokwaru atau diantar hari Sabtu ya.',
                    'image_path' => null,
                    'read_at' => now()->subHours(3),
                    'created_at' => now()->subHours(3),
                ],
            ]);
        }

        if ($jaket !== null) {
            $conv3 = Conversation::updateOrCreate(
                [
                    'item_donation_id' => $jaket->id,
                    'donor_id' => $andi->id,
                ],
                [
                    'campaign_id' => null,
                    'fundraiser_id' => $budi->id,
                    'last_message_at' => now()->subHours(1),
                ]
            );

            $this->seedMessages($conv3->id, [
                [
                    'sender_id' => $andi->id,
                    'content' => 'Pak Budi, saya ingin ambil jaket ukuran L untuk relawan malam. Boleh lihat detail bahannya?',
                    'image_path' => null,
                    'read_at' => now()->subHours(2),
                    'created_at' => now()->subHours(2),
                ],
                [
                    'sender_id' => $budi->id,
                    'content' => 'Silakan Mas, ini foto detail jaketnya masih tebal dan resleting lancar.',
                    'image_path' => SeedImageHelper::ensureImage('chat-images/seed/chat-detail-jaket.jpg', 'Detail Jaket Layak Pakai', 'Ukuran L - Kondisi Baik', '#0369A1', 800, 600),
                    'read_at' => null,
                    'created_at' => now()->subHours(1),
                ],
            ]);
        }
    }

    /**
     * @param  list<array<string, mixed>>  $messages
     */
    private function seedMessages(int $conversationId, array $messages): void
    {
        foreach ($messages as $messageData) {
            Message::updateOrCreate(
                [
                    'conversation_id' => $conversationId,
                    'sender_id' => $messageData['sender_id'],
                    'content' => $messageData['content'],
                ],
                $messageData
            );
        }
    }
}
