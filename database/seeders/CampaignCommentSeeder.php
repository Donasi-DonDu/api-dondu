<?php

namespace Database\Seeders;

use App\Models\Campaign;
use App\Models\CampaignComment;
use App\Models\User;
use Illuminate\Database\Seeder;

class CampaignCommentSeeder extends Seeder
{
    public function run(): void
    {
        $budi = User::where('email', 'budi.verified@dondu.id')->firstOrFail();
        $siti = User::where('email', 'siti.verified@dondu.id')->firstOrFail();
        $andi = User::where('email', 'andi.user@dondu.id')->firstOrFail();
        $rina = User::where('email', 'rina.user@dondu.id')->firstOrFail();

        $campaigns = Campaign::all()->keyBy('title');
        $banjir = $campaigns->get('Bantuan Darurat Banjir Sidoarjo & Sekitarnya');
        $beasiswa = $campaigns->get('Beasiswa Alat Tulis Anak Pesisir Malang Selatan');
        $arka = $campaigns->get('Bantu Operasi Jantung Dek Arka (4 Tahun)');

        if ($banjir !== null) {
            $comment1 = CampaignComment::updateOrCreate(
                [
                    'campaign_id' => $banjir->id,
                    'user_id' => $andi->id,
                    'parent_id' => null,
                    'content' => 'Apakah kebutuhan mendesak saat ini lebih fokus ke makanan siap saji atau air bersih ya Kak?',
                ],
                []
            );

            CampaignComment::updateOrCreate(
                [
                    'campaign_id' => $banjir->id,
                    'user_id' => $budi->id,
                    'parent_id' => $comment1->id,
                    'content' => 'Saat ini paling mendesak air bersih dan paket sembako tahan lama Kak. Terima kasih banyak atas perhatiannya!',
                ],
                []
            );

            CampaignComment::updateOrCreate(
                [
                    'campaign_id' => $banjir->id,
                    'user_id' => $rina->id,
                    'parent_id' => null,
                    'content' => 'Laporan penyaluran tahap 1 sangat transparan. Semangat terus tim relawan!',
                ],
                []
            );
        }

        if ($beasiswa !== null) {
            $comment2 = CampaignComment::updateOrCreate(
                [
                    'campaign_id' => $beasiswa->id,
                    'user_id' => $rina->id,
                    'parent_id' => null,
                    'content' => 'Kapan rencana distribusi gelombang kedua untuk sekolah di Sendangbiru?',
                ],
                []
            );

            CampaignComment::updateOrCreate(
                [
                    'campaign_id' => $beasiswa->id,
                    'user_id' => $siti->id,
                    'parent_id' => $comment2->id,
                    'content' => 'InsyaAllah akhir bulan ini kami jadwalkan distribusi gelombang kedua Kak Rina. Dokumentasinya akan kami unggah di laporan penggunaan dana.',
                ],
                []
            );
        }

        if ($arka !== null) {
            CampaignComment::updateOrCreate(
                [
                    'campaign_id' => $arka->id,
                    'user_id' => $andi->id,
                    'parent_id' => null,
                    'content' => 'Semoga operasi Dek Arka berjalan lancar dan segera pulih. Amin.',
                ],
                []
            );
        }
    }
}
