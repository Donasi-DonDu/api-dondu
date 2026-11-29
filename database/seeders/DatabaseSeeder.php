<?php

namespace Database\Seeders;

use App\Enums\CampaignStatus;
use App\Enums\DonationType;
use App\Enums\UsageReportType;
use App\Models\Campaign;
use App\Models\CampaignCategory;
use App\Models\CampaignComment;
use App\Models\CampaignItemRequirement;
use App\Models\FundraiserApplication;
use App\Models\ItemCategory;
use App\Models\Location;
use App\Models\MoneyDonation;
use App\Models\Notification;
use App\Models\UsageReport;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            CampaignCategorySeeder::class,
            ItemCategorySeeder::class,
            LocationSeeder::class,
            SettingSeeder::class,
        ]);

        $fundraiser = User::where('email', 'fundraiser@dondu.id')->firstOrFail();
        $donor = User::where('email', 'user@dondu.id')->firstOrFail();
        $categories = CampaignCategory::all()->keyBy('slug');
        $itemCategories = ItemCategory::all();
        $locations = Location::all();

        $campaignSeeds = [
            [
                'slug' => 'bencana-alam',
                'title' => 'Tanggap Darurat Banjir & Longsor Jawa Barat',
                'description' => 'Membantu warga terdampak banjir dan longsor dengan kebutuhan pokok, selimut, obat-obatan, dan perbaikan hunian sementara.',
                'purpose' => 'Menyalurkan bantuan pangan, perlengkapan tidur, dan dana pemulihan cepat untuk keluarga terdampak.',
                'beneficiaries' => '350 kepala keluarga di wilayah terdampak banjir Bandung dan sekitarnya.',
                'fund_usage_plan' => '60% paket sembako & air bersih, 25% perlengkapan darurat, 15% layanan kesehatan posko.',
                'donation_type' => DonationType::BOTH,
                'target_amount' => 150000000,
                'collected_amount' => 97500000,
                'donor_count' => 184,
                'days_left' => 12,
                'poster_url' => '/images/flood.jpg',
            ],
            [
                'slug' => 'kesehatan',
                'title' => 'Bantuan Pengobatan & Alat Medis Anak Pejuang Kanker',
                'description' => 'Dukung biaya terapi, obat-obatan, dan transportasi pengobatan bagi anak-anak dari keluarga prasejahtera.',
                'purpose' => 'Meringankan beban biaya medis dan kebutuhan nutrisi pasien anak selama masa kemoterapi.',
                'beneficiaries' => '45 anak pasien dampingan rumah singgah kesehatan di Jakarta.',
                'fund_usage_plan' => '70% subsidi obat & tindakan medis, 20% nutrisi pendamping, 10% akomodasi keluarga.',
                'donation_type' => DonationType::MONEY,
                'target_amount' => 100000000,
                'collected_amount' => 72000000,
                'donor_count' => 240,
                'days_left' => 5,
                'poster_url' => '/images/medical.jpg',
            ],
            [
                'slug' => 'pendidikan',
                'title' => 'Renovasi Ruang Belajar & Paket Sekolah Pelosok',
                'description' => 'Wujudkan ruang kelas yang aman dan lengkapi tas, buku, serta seragam untuk siswa sekolah dasar di daerah terpencil.',
                'purpose' => 'Memperbaiki atap dan meja belajar serta membagikan 200 paket perlengkapan sekolah.',
                'beneficiaries' => '200 siswa dan 12 guru sekolah dasar di pelosok.',
                'fund_usage_plan' => '55% material renovasi kelas, 35% paket perlengkapan sekolah, 10% distribusi.',
                'donation_type' => DonationType::BOTH,
                'target_amount' => 80000000,
                'collected_amount' => 51200000,
                'donor_count' => 128,
                'days_left' => 20,
                'poster_url' => '/images/school.jpg',
            ],
            [
                'slug' => 'panti-asuhan',
                'title' => 'Penuhi Gizi & Kebutuhan Harian Panti Asuhan Harapan',
                'description' => 'Bantu penuhi kebutuhan beras, susu, perlengkapan mandi, dan biaya sekolah bagi 60 anak asuh.',
                'purpose' => 'Menjamin kecukupan pangan bergizi dan perlengkapan hidup layak selama 6 bulan.',
                'beneficiaries' => '60 anak yatim piatu dan dhuafa di Panti Asuhan Harapan.',
                'fund_usage_plan' => '65% bahan pangan & gizi, 20% perlengkapan harian, 15% biaya pendidikan.',
                'donation_type' => DonationType::BOTH,
                'target_amount' => 60000000,
                'collected_amount' => 44800000,
                'donor_count' => 96,
                'days_left' => 3,
                'poster_url' => '/images/shelter.jpg',
            ],
            [
                'slug' => 'kemanusiaan',
                'title' => 'Dapur Umum & Paket Pangan Lansia Dhuafa',
                'description' => 'Salurkan makanan siap santap dan paket sembako bulanan untuk lansia sebatang kara di perkotaan.',
                'purpose' => 'Menyediakan makanan bergizi harian dan pemeriksaan kesehatan dasar bagi lansia.',
                'beneficiaries' => '120 lansia prasejahtera di Jakarta dan Surabaya.',
                'fund_usage_plan' => '75% bahan makanan dapur umum, 15% kemasan & antar, 10% cek kesehatan.',
                'donation_type' => DonationType::BOTH,
                'target_amount' => 50000000,
                'collected_amount' => 33500000,
                'donor_count' => 112,
                'days_left' => 18,
                'poster_url' => '/images/social.jpg',
            ],
            [
                'slug' => 'lingkungan',
                'title' => 'Penanaman 5.000 Mangrove Pesisir & Alat Bersih Pantai',
                'description' => 'Pulihkan ekosistem pesisir untuk melindungi desa nelayan dari abrasi dengan bibit mangrove dan peralatan kebersihan.',
                'purpose' => 'Menanam 5.000 bibit mangrove bersama komunitas lokal dan menyediakan perlengkapan kerja.',
                'beneficiaries' => '3 desa pesisir dengan 450 keluarga nelayan.',
                'fund_usage_plan' => '60% pengadaan bibit mangrove, 25% peralatan tanam & bersih pantai, 15% perawatan.',
                'donation_type' => DonationType::BOTH,
                'target_amount' => 45000000,
                'collected_amount' => 28900000,
                'donor_count' => 75,
                'days_left' => 25,
                'poster_url' => '/images/hero-catalog.jpg',
            ],
        ];

        $campaigns = collect();
        foreach ($campaignSeeds as $index => $seed) {
            $category = $categories->get($seed['slug']) ?? $categories->first();

            $campaign = Campaign::create([
                'user_id' => $fundraiser->id,
                'category_id' => $category->id,
                'title' => $seed['title'],
                'description' => $seed['description'],
                'poster_url' => $seed['poster_url'],
                'purpose' => $seed['purpose'],
                'beneficiaries' => $seed['beneficiaries'],
                'fund_usage_plan' => $seed['fund_usage_plan'],
                'donation_type' => $seed['donation_type'],
                'target_amount' => $seed['target_amount'],
                'collected_amount' => $seed['collected_amount'],
                'donor_count' => $seed['donor_count'],
                'start_date' => now()->subDays(10)->toDateString(),
                'end_date' => now()->addDays($seed['days_left'])->toDateString(),
                'status' => CampaignStatus::ACTIVE,
                'reviewed_at' => now()->subDays(9),
            ]);

            if ($locations->isNotEmpty()) {
                $locationSubset = $locations->slice($index % $locations->count(), 2)->pluck('id')->all();
                if (empty($locationSubset)) {
                    $locationSubset = [$locations->first()->id];
                }
                $campaign->locations()->syncWithoutDetaching($locationSubset);
            }

            if (in_array($seed['donation_type'], [DonationType::BOTH, DonationType::ITEM], true) && $itemCategories->isNotEmpty()) {
                $itemCat = $itemCategories->get($index % $itemCategories->count());
                CampaignItemRequirement::create([
                    'campaign_id' => $campaign->id,
                    'item_category_id' => $itemCat->id,
                    'item_name' => $itemCat->name,
                    'specification' => 'Kondisi bersih, layak pakai, atau tersegel rapi.',
                    'accepted_conditions' => ['new', 'good_used'],
                    'unit' => $itemCat->unit ?? 'pcs',
                    'target_quantity' => 100,
                    'collected_quantity' => 42,
                ]);
            }

            MoneyDonation::factory()->paid()->create([
                'user_id' => $donor->id,
                'campaign_id' => $campaign->id,
                'donor_name' => $donor->name,
                'is_anonymous' => false,
                'amount' => 250000,
                'message' => 'Semoga bantuan ini bermanfaat dan cepat tersalurkan.',
            ]);

            CampaignComment::create([
                'campaign_id' => $campaign->id,
                'user_id' => $donor->id,
                'content' => 'Semoga penggalangan dana ini berjalan lancar dan membantu banyak orang!',
            ]);

            UsageReport::create([
                'campaign_id' => $campaign->id,
                'report_type' => UsageReportType::MONEY,
                'title' => 'Penyaluran Tahap 1 — '.$seed['title'],
                'description' => 'Dana telah disalurkan kepada penerima manfaat melalui tim posko lapangan.',
                'amount_used' => 12500000,
                'receipt_image_url' => $seed['poster_url'],
                'reported_at' => now()->subDays(2),
            ]);

            $campaigns->push($campaign);
        }

        FundraiserApplication::factory(2)->create();

        // Broadcast notifications & user-specific notifications
        Notification::create([
            'user_id' => null,
            'target_role' => 'all',
            'title' => 'Selamat Datang di DonDu!',
            'message' => 'Temukan berbagai campaign terpercaya untuk berdonasi uang maupun barang.',
        ]);

        Notification::create([
            'user_id' => null,
            'target_role' => 'all',
            'title' => 'Laporan Penyaluran Terbaru Tersedia',
            'message' => 'Cek transparansi penyaluran dana dan barang langsung di halaman katalog dan detail campaign.',
        ]);

        Notification::create([
            'user_id' => $donor->id,
            'target_role' => null,
            'title' => 'Donasi Anda Telah Tercatat',
            'message' => 'Terima kasih atas dukunganmu! Donasi sebesar Rp 250.000 telah diterima oleh campaign.',
        ]);

        Notification::create([
            'user_id' => $fundraiser->id,
            'target_role' => null,
            'title' => 'Campaign Anda Aktif',
            'message' => 'Campaign penggalangan dana Anda telah disetujui dan kini tampil di katalog publik.',
        ]);
    }
}
