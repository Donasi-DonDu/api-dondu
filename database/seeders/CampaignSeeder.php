<?php

namespace Database\Seeders;

use App\Enums\CampaignStatus;
use App\Enums\DonationType;
use App\Models\Campaign;
use App\Models\CampaignCategory;
use App\Models\User;
use Database\Seeders\Concerns\SeedImageHelper;
use Illuminate\Database\Seeder;

class CampaignSeeder extends Seeder
{
    public function run(): void
    {
        $budi = User::where('email', 'budi.verified@dondu.id')->firstOrFail();
        $siti = User::where('email', 'siti.verified@dondu.id')->firstOrFail();

        $bencana = CampaignCategory::where('slug', 'bencana-alam')->firstOrFail();
        $pendidikan = CampaignCategory::where('slug', 'pendidikan')->firstOrFail();
        $kesehatan = CampaignCategory::where('slug', 'kesehatan')->firstOrFail();
        $kemanusiaan = CampaignCategory::where('slug', 'kemanusiaan')->firstOrFail();
        $lingkungan = CampaignCategory::where('slug', 'lingkungan')->firstOrFail();

        $campaigns = [
            [
                'user_id' => $budi->id,
                'category_id' => $bencana->id,
                'title' => 'Bantuan Darurat Banjir Sidoarjo & Sekitarnya',
                'description' => 'Hujan deras selama tiga hari berturut-turut menyebabkan ratusan rumah di Sidoarjo terendam banjir hingga 80 cm. Warga membutuhkan logistik darurat, selimut, air bersih, dan obat-obatan.',
                'poster_url' => SeedImageHelper::ensureImage('campaign-posters/seed/banjir-sidoarjo.jpg', 'Bantuan Darurat Banjir Sidoarjo', 'Kategori: Bencana Alam', '#1E3A8A'),
                'purpose' => 'Menyalurkan paket sembako, air bersih, dan perlengkapan darurat untuk 250 KK terdampak banjir.',
                'beneficiaries' => '250 Kepala Keluarga terdampak banjir di Kecamatan Tanggulangin dan Porong, Sidoarjo.',
                'fund_usage_plan' => '60% paket sembako & air bersih, 25% selimut & hygiene kit, 15% operasional posko darurat.',
                'target_amount' => 25000000,
                'collected_amount' => 1500000,
                'donor_count' => 4,
                'start_date' => now()->subDays(12)->toDateString(),
                'end_date' => now()->addDays(30)->toDateString(),
                'status' => CampaignStatus::ACTIVE->value,
                'reviewed_at' => now()->subDays(12),
            ],
            [
                'user_id' => $siti->id,
                'category_id' => $pendidikan->id,
                'title' => 'Beasiswa Alat Tulis Anak Pesisir Malang Selatan',
                'description' => 'Banyak anak nelayan di pesisir Malang Selatan kesulitan memenuhi perlengkapan sekolah dasar di tahun ajaran baru. Mari bantu mereka mendapatkan tas, seragam, dan buku pelajaran.',
                'poster_url' => SeedImageHelper::ensureImage('campaign-posters/seed/beasiswa-malang.jpg', 'Beasiswa Alat Tulis Anak Pesisir', 'Kategori: Pendidikan', '#047857'),
                'purpose' => 'Menyediakan 150 paket seragam, tas sekolah, dan alat tulis untuk siswa SD/SMP di Sendangbiru.',
                'beneficiaries' => '150 siswa kurang mampu di wilayah pesisir Malang Selatan.',
                'fund_usage_plan' => '70% pembelian tas & alat tulis, 25% seragam sekolah, 5% distribusi ke sekolah.',
                'target_amount' => 15000000,
                'collected_amount' => 750000,
                'donor_count' => 2,
                'start_date' => now()->subDays(10)->toDateString(),
                'end_date' => now()->addDays(45)->toDateString(),
                'status' => CampaignStatus::ACTIVE->value,
                'reviewed_at' => now()->subDays(10),
            ],
            [
                'user_id' => $budi->id,
                'category_id' => $kesehatan->id,
                'title' => 'Bantu Operasi Jantung Dek Arka (4 Tahun)',
                'description' => 'Dek Arka didiagnosis mengalami kelainan jantung bawaan sejak usia 8 bulan. Orang tuanya bekerja sebagai buruh harian lepas dan membutuhkan biaya tindakan medis lanjutan.',
                'poster_url' => SeedImageHelper::ensureImage('campaign-posters/seed/operasi-jantung-arka.jpg', 'Bantu Operasi Jantung Dek Arka', 'Kategori: Kesehatan', '#BE123C'),
                'purpose' => 'Membantu biaya operasi, rawat inap, dan obat pemulihan pasca operasi Dek Arka.',
                'beneficiaries' => 'Arka Pratama (4 tahun) dan keluarga di Surabaya.',
                'fund_usage_plan' => '75% biaya tindakan medis & obat, 15% kontrol pasca operasi, 10% akomodasi keluarga.',
                'target_amount' => 50000000,
                'collected_amount' => 3250000,
                'donor_count' => 3,
                'start_date' => now()->subDays(15)->toDateString(),
                'end_date' => now()->addDays(60)->toDateString(),
                'status' => CampaignStatus::ACTIVE->value,
                'reviewed_at' => now()->subDays(15),
            ],
            [
                'user_id' => $siti->id,
                'category_id' => $kemanusiaan->id,
                'title' => 'Dapur Umum & Logistik Pengungsi Erupsi Semeru',
                'description' => 'Posko relawan membutuhkan dukungan bahan pangan segar dan gas LPG untuk menyediakan 500 porsi makanan hangat setiap hari bagi pengungsi di Lumajang.',
                'poster_url' => SeedImageHelper::ensureImage('campaign-posters/seed/dapur-umum-semeru.jpg', 'Dapur Umum Pengungsi Semeru', 'Kategori: Kemanusiaan', '#B45309'),
                'purpose' => 'Menjaga operasional dapur umum selama 14 hari penuh untuk warga di posko pengungsian.',
                'beneficiaries' => '500 pengungsi dan relawan lapangan di Pronojiwo, Lumajang.',
                'fund_usage_plan' => '80% bahan makanan & air minum, 15% gas & alat masak, 5% logistik pengantaran.',
                'target_amount' => 30000000,
                'collected_amount' => 1000000,
                'donor_count' => 2,
                'start_date' => now()->subDays(6)->toDateString(),
                'end_date' => now()->addDays(25)->toDateString(),
                'status' => CampaignStatus::ACTIVE->value,
                'reviewed_at' => now()->subDays(6),
            ],
            [
                'user_id' => $budi->id,
                'category_id' => $lingkungan->id,
                'title' => 'Penanaman 5.000 Mangrove Pesisir Timur Surabaya',
                'description' => 'Abrasi pantai semakin mengancam tambak warga di pesisir Wonorejo. Bersama komunitas lokal, kami menanam 5.000 bibit mangrove untuk menahan gelombang laut.',
                'poster_url' => SeedImageHelper::ensureImage('campaign-posters/seed/mangrove-surabaya.jpg', 'Penanaman 5.000 Mangrove Surabaya', 'Kategori: Lingkungan', '#15803D'),
                'purpose' => 'Pengadaan 5.000 bibit mangrove, ajir bambu, dan perawatan berkala selama 6 bulan.',
                'beneficiaries' => 'Ekosistem pesisir dan 80 keluarga petambak di Wonorejo, Surabaya.',
                'fund_usage_plan' => '65% bibit mangrove & bambu pelindung, 25% perawatan, 10% edukasi komunitas.',
                'target_amount' => 20000000,
                'collected_amount' => 500000,
                'donor_count' => 1,
                'start_date' => now()->subDays(4)->toDateString(),
                'end_date' => now()->addDays(40)->toDateString(),
                'status' => CampaignStatus::ACTIVE->value,
                'reviewed_at' => now()->subDays(4),
            ],
            [
                'user_id' => $siti->id,
                'category_id' => $kemanusiaan->id,
                'title' => 'Pengadaan Kursi Roda & Alat Bantu Disabilitas',
                'description' => 'Program pengadaan 15 unit kursi roda standar dan alat bantu jalan bagi lansia serta penyandang disabilitas dari keluarga prasejahtera.',
                'poster_url' => SeedImageHelper::ensureImage('campaign-posters/seed/kursi-roda-disabilitas.jpg', 'Pengadaan Kursi Roda Disabilitas', 'Status: Selesai', '#0F766E'),
                'purpose' => 'Menyerahkan 15 unit kursi roda dan tongkat bantu jalan kepada penerima manfaat.',
                'beneficiaries' => '15 penyandang disabilitas dan lansia di Malang Raya.',
                'fund_usage_plan' => '90% pembelian 15 kursi roda & alat bantu, 10% distribusi langsung ke rumah.',
                'target_amount' => 10000000,
                'collected_amount' => 10000000,
                'donor_count' => 3,
                'start_date' => now()->subDays(45)->toDateString(),
                'end_date' => now()->subDays(5)->toDateString(),
                'status' => CampaignStatus::COMPLETED->value,
                'reviewed_at' => now()->subDays(45),
            ],
            [
                'user_id' => $budi->id,
                'category_id' => $pendidikan->id,
                'title' => 'Renovasi Atap Madrasah Ibtidaiyah Gresik',
                'description' => 'Atap dua ruang kelas madrasah mengalami kebocoran parah saat hujan. Pengajuan ini sedang menunggu verifikasi admin sebelum dibuka untuk donasi publik.',
                'poster_url' => SeedImageHelper::ensureImage('campaign-posters/seed/renovasi-madrasah.jpg', 'Renovasi Atap Madrasah Gresik', 'Menunggu Verifikasi', '#4338CA'),
                'purpose' => 'Mengganti rangka baja ringan dan genteng untuk dua ruang kelas belajar.',
                'beneficiaries' => '120 siswa dan 8 guru Madrasah Ibtidaiyah di Gresik.',
                'fund_usage_plan' => '75% material bangunan, 25% upah tukang lokal.',
                'target_amount' => 40000000,
                'collected_amount' => 0,
                'donor_count' => 0,
                'start_date' => now()->toDateString(),
                'end_date' => now()->addDays(60)->toDateString(),
                'status' => CampaignStatus::PENDING_VERIFICATION->value,
                'reviewed_at' => null,
            ],
            [
                'user_id' => $siti->id,
                'category_id' => $lingkungan->id,
                'title' => 'Sumur Bor Air Bersih Desa Kekeringan Madura',
                'description' => 'Warga harus berjalan 2 km untuk mendapatkan air bersih saat musim kemarau. Kampanye ini memerlukan perbaikan dokumen RAB sebelum disetujui.',
                'poster_url' => SeedImageHelper::ensureImage('campaign-posters/seed/sumur-bor-madura.jpg', 'Sumur Bor Air Bersih Madura', 'Perlu Revisi', '#C2410C'),
                'purpose' => 'Pembangunan 1 titik sumur bor dalam lengkap dengan tandon air komunal.',
                'beneficiaries' => '180 KK di Kecamatan Robatal, Sampang, Madura.',
                'fund_usage_plan' => '80% pengeboran & pompa submersible, 20% pipa & tandon.',
                'target_amount' => 35000000,
                'collected_amount' => 0,
                'donor_count' => 0,
                'start_date' => now()->toDateString(),
                'end_date' => now()->addDays(50)->toDateString(),
                'status' => CampaignStatus::REVISION_NEEDED->value,
                'admin_notes' => 'Mohon lampirkan rincian RAB pengeboran dan surat izin lokasi dari perangkat desa.',
                'reviewed_at' => now()->subDay(),
            ],
            [
                'user_id' => $budi->id,
                'category_id' => $pendidikan->id,
                'title' => 'Perpustakaan Keliling Motor Desa',
                'description' => 'Pengadaan unit motor baru untuk perpustakaan keliling.',
                'poster_url' => SeedImageHelper::ensureImage('campaign-posters/seed/perpustakaan-keliling.jpg', 'Perpustakaan Keliling Desa', 'Ditolak', '#64748B'),
                'purpose' => 'Membeli kendaraan operasional.',
                'beneficiaries' => 'Anak-anak desa.',
                'fund_usage_plan' => '100% pembelian kendaraan.',
                'target_amount' => 12000000,
                'collected_amount' => 0,
                'donor_count' => 0,
                'start_date' => now()->subDays(20)->toDateString(),
                'end_date' => now()->addDays(10)->toDateString(),
                'status' => CampaignStatus::REJECTED->value,
                'admin_notes' => 'Rencana penggunaan dana terlalu umum dan tidak disertai mitra pengelola perpustakaan.',
                'reviewed_at' => now()->subDays(18),
            ],
        ];

        foreach ($campaigns as $campaignData) {
            Campaign::updateOrCreate(
                [
                    'user_id' => $campaignData['user_id'],
                    'title' => $campaignData['title'],
                ],
                array_merge($campaignData, [
                    'donation_type' => DonationType::MONEY->value,
                ])
            );
        }
    }
}
