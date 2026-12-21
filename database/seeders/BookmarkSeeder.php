<?php

namespace Database\Seeders;

use App\Models\Bookmark;
use App\Models\Campaign;
use App\Models\ItemDonation;
use App\Models\User;
use Illuminate\Database\Seeder;

class BookmarkSeeder extends Seeder
{
    public function run(): void
    {
        $andi = User::where('email', 'andi.user@dondu.id')->firstOrFail();
        $rina = User::where('email', 'rina.user@dondu.id')->firstOrFail();
        $dewi = User::where('email', 'dewi.pending@dondu.id')->firstOrFail();

        $campaigns = Campaign::all()->keyBy('title');
        $items = ItemDonation::all()->keyBy('title');

        $banjir = $campaigns->get('Bantuan Darurat Banjir Sidoarjo & Sekitarnya');
        $arka = $campaigns->get('Bantu Operasi Jantung Dek Arka (4 Tahun)');
        $mangrove = $campaigns->get('Penanaman 5.000 Mangrove Pesisir Timur Surabaya');

        $mieInstan = $items->get('Paket Mie Instan & Beras 5kg Tersegel');
        $tasSekolah = $items->get('Tas Sekolah & Paket Buku Tulis Baru');
        $kipasAngin = $items->get('Kipas Angin Berdiri Normal & Terawat');

        $campaignBookmarks = [
            [$andi->id, $banjir?->id],
            [$andi->id, $arka?->id],
            [$rina->id, $arka?->id],
            [$rina->id, $mangrove?->id],
            [$dewi->id, $banjir?->id],
        ];

        foreach ($campaignBookmarks as [$userId, $campaignId]) {
            if ($campaignId === null) {
                continue;
            }

            Bookmark::updateOrCreate(
                ['user_id' => $userId, 'campaign_id' => $campaignId],
                ['item_donation_id' => null]
            );
        }

        $itemBookmarks = [
            [$andi->id, $mieInstan?->id],
            [$andi->id, $kipasAngin?->id],
            [$rina->id, $tasSekolah?->id],
        ];

        foreach ($itemBookmarks as [$userId, $itemId]) {
            if ($itemId === null) {
                continue;
            }

            Bookmark::updateOrCreate(
                ['user_id' => $userId, 'item_donation_id' => $itemId],
                ['campaign_id' => null]
            );
        }
    }
}
