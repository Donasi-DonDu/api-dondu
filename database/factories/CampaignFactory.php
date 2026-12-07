<?php

namespace Database\Factories;

use App\Enums\CampaignStatus;
use App\Enums\DonationType;
use App\Models\Campaign;
use App\Models\CampaignCategory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Campaign>
 */
class CampaignFactory extends Factory
{
    protected $model = Campaign::class;

    /** @var list<array{title: string, description: string, poster_url: string, purpose: string, beneficiaries: string, fund_usage_plan: string, target_amount: float}> */
    private const CAMPAIGNS = [
        [
            'title' => 'Bantu Korban Banjir Bandang Demak & Sekitarnya',
            'description' => 'Curah hujan tinggi selama beberapa hari terakhir menyebabkan tanggul sungai jebol dan merendam ribuan rumah warga di Kabupaten Demak. Banyak keluarga terpaksa mengungsi dengan persediaan makanan dan pakaian yang sangat terbatas.',
            'poster_url' => 'https://images.unsplash.com/photo-1593113598332-cd288d649433?auto=format&fit=crop&w=1200&q=80',
            'purpose' => 'Menyalurkan bantuan darurat berupa logistik pangan, air bersih, selimut, dan obat-obatan bagi warga terdampak banjir.',
            'beneficiaries' => '1.200 kepala keluarga di 6 kecamatan terdampak banjir Kabupaten Demak.',
            'fund_usage_plan' => '60% untuk pengadaan paket sembako dan air bersih, 25% untuk obat-obatan dan perlengkapan bayi, 15% untuk operasional posko dan evakuasi.',
            'target_amount' => 75000000,
        ],
        [
            'title' => 'Beasiswa & Perlengkapan Sekolah Anak Panti Asuhan Harapan',
            'description' => 'Anak-anak di Panti Asuhan Harapan membutuhkan dukungan biaya pendidikan serta perlengkapan sekolah baru untuk menghadapi tahun ajaran mendatang agar mereka dapat terus belajar dengan layak.',
            'poster_url' => 'https://images.unsplash.com/photo-1488521787991-ed7bbaae773c?auto=format&fit=crop&w=1200&q=80',
            'purpose' => 'Memenuhi kebutuhan SPP sekolah, buku pelajaran, seragam, tas, dan alat tulis untuk anak-anak panti asuhan.',
            'beneficiaries' => '85 anak yatim piatu dan dhuafa usia SD hingga SMA di Panti Asuhan Harapan.',
            'fund_usage_plan' => '50% untuk tunggakan dan biaya SPP 1 tahun, 35% untuk pembelian seragam dan paket alat tulis, 15% untuk bimbingan belajar.',
            'target_amount' => 45000000,
        ],
        [
            'title' => 'Pengadaan Alat Kesehatan & Klinik Keliling Desa Terpencil',
            'description' => 'Akses layanan kesehatan di wilayah pedalaman masih sangat terbatas. Program klinik keliling hadir untuk memberikan pemeriksaan gratis, imunisasi anak, dan layanan ibu hamil secara berkala.',
            'poster_url' => 'https://images.unsplash.com/photo-1576091160550-2173dba999ef?auto=format&fit=crop&w=1200&q=80',
            'purpose' => 'Menyediakan peralatan medis dasar, obat-obatan esensial, dan operasional layanan kesehatan keliling.',
            'beneficiaries' => '2.500 warga prasejahtera di 10 desa terpencil wilayah Jawa Barat bagian selatan.',
            'fund_usage_plan' => '55% untuk pengadaan alat kesehatan portable dan obat-obatan, 30% untuk operasional tim medis keliling, 15% untuk edukasi gizi masyarakat.',
            'target_amount' => 100000000,
        ],
        [
            'title' => 'Dapur Umum & Paket Sembako Lansia Dhuafa',
            'description' => 'Banyak lansia sebatang kara di kawasan padat penduduk kesulitan memenuhi kebutuhan makan harian mereka. Melalui program dapur umum, kami menyalurkan makanan bergizi dan paket sembako setiap minggu.',
            'poster_url' => 'https://images.unsplash.com/photo-1532629345422-7515f3d16bb6?auto=format&fit=crop&w=1200&q=80',
            'purpose' => 'Menjamin kecukupan gizi harian bagi lansia dhuafa dan keluarga kurang mampu.',
            'beneficiaries' => '300 lansia dhuafa di wilayah Jakarta Timur dan Bekasi.',
            'fund_usage_plan' => '70% untuk belanja bahan pangan segar dan paket sembako, 20% untuk operasional dapur umum, 10% untuk distribusi door-to-door.',
            'target_amount' => 35000000,
        ],
        [
            'title' => 'Renovasi Ruang Kelas SD Negeri Pelosok Nusantara',
            'description' => 'Atap ruang kelas yang bocor dan bangku belajar yang rapuh membuat kegiatan belajar mengajar sering terganggu saat musim hujan tiba. Mari bersama wujudkan ruang kelas yang aman dan nyaman.',
            'poster_url' => 'https://images.unsplash.com/photo-1497633762265-9d179a990aa6?auto=format&fit=crop&w=1200&q=80',
            'purpose' => 'Memperbaiki atap, lantai, dinding kelas, serta mengganti meja dan kursi belajar yang rusak.',
            'beneficiaries' => '140 siswa dan 12 guru di SDN 03 Sukamaju.',
            'fund_usage_plan' => '65% untuk material bangunan dan renovasi 4 ruang kelas, 25% untuk pengadaan meja kursi baru, 10% untuk upah tukang lokal.',
            'target_amount' => 85000000,
        ],
        [
            'title' => 'Gerakan Tanam 5.000 Mangrove Pesisir Utara Jawa',
            'description' => 'Abrasi pantai mengancam permukiman nelayan di pesisir utara. Penanaman mangrove secara masif menjadi benteng alami untuk melindungi garis pantai sekaligus memulihkan ekosistem laut.',
            'poster_url' => 'https://images.unsplash.com/photo-1509099836639-18ba1795216d?auto=format&fit=crop&w=1200&q=80',
            'purpose' => 'Melakukan pembibitan, penanaman, dan pemeliharaan 5.000 bibit mangrove bersama kelompok nelayan setempat.',
            'beneficiaries' => '450 keluarga nelayan pesisir serta kelestarian ekosistem pantai sepanjang 3 km.',
            'fund_usage_plan' => '50% untuk pengadaan bibit mangrove unggul, 30% untuk ajir bambu dan perawatan berkala, 20% untuk pemberdayaan kelompok tani pesisir.',
            'target_amount' => 25000000,
        ],
    ];

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $campaign = fake()->randomElement(self::CAMPAIGNS);

        return [
            'user_id' => User::factory()->fundraiser(),
            'category_id' => CampaignCategory::factory(),
            'title' => $campaign['title'],
            'description' => $campaign['description'],
            'poster_url' => $campaign['poster_url'],
            'purpose' => $campaign['purpose'],
            'beneficiaries' => $campaign['beneficiaries'],
            'fund_usage_plan' => $campaign['fund_usage_plan'],
            'donation_type' => DonationType::BOTH,
            'target_amount' => $campaign['target_amount'],
            'collected_amount' => 0,
            'donor_count' => 0,
            'start_date' => now()->subDays(fake()->numberBetween(5, 30))->toDateString(),
            'end_date' => now()->addMonths(fake()->numberBetween(1, 4))->toDateString(),
            'status' => CampaignStatus::DRAFT,
        ];
    }

    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => CampaignStatus::ACTIVE,
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => CampaignStatus::REJECTED,
        ]);
    }

    public function pendingVerification(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => CampaignStatus::PENDING_VERIFICATION,
        ]);
    }

    public function revisionNeeded(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => CampaignStatus::REVISION_NEEDED,
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => CampaignStatus::COMPLETED,
        ]);
    }

    public function draft(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => CampaignStatus::DRAFT,
        ]);
    }
}
