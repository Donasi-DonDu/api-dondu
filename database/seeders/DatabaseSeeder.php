<?php

namespace Database\Seeders;

use App\Enums\AccountStatus;
use App\Enums\DonationType;
use App\Enums\FundraiserStatus;
use App\Enums\ItemClaimStatus;
use App\Enums\ItemDonationStatus;
use App\Enums\UsageReportType;
use App\Enums\WithdrawalStatus;
use App\Models\Campaign;
use App\Models\CampaignCategory;
use App\Models\CampaignItemRequirement;
use App\Models\FundraiserApplication;
use App\Models\ItemCategory;
use App\Models\ItemClaim;
use App\Models\ItemDonation;
use App\Models\ItemDonationLocation;
use App\Models\ItemImage;
use App\Models\Location;
use App\Models\MoneyDonation;
use App\Models\Notification;
use App\Models\PaymentLog;
use App\Models\Setting;
use App\Models\UsageReport;
use App\Models\User;
use App\Models\Withdrawal;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

class DatabaseSeeder extends Seeder
{
    /** @var User Admin user */
    public static User $admin;

    /** @var Collection<int, User> Fundraiser users (approved) */
    public static Collection $fundraisers;

    /** @var Collection<int, User> Regular donor users */
    public static Collection $donors;

    /** @var array<string, Campaign> Keyed by status name */
    public static array $campaigns = [];

    /** @var array<string, int> Map: section key → location id */
    public static array $locations = [];

    /** @var array<string, int> keyed drop-off location ids */
    public static array $dropOffLocations = [];

    /** @var array<string, MoneyDonation> */
    public static array $moneyDonations = [];

    /** @var array<string, ItemDonation> */
    public static array $itemDonations = [];

    /** @var array<string, Withdrawal> */
    public static array $withdrawals = [];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // ── Master data ──────────────────────────────────────────────────────────
        $categories = CampaignCategory::factory()->count(6)->create();
        $itemCategories = ItemCategory::factory()->count(6)->create();

        Setting::upsert([
            ['key' => 'platform_name',               'value' => 'DonDu'],
            ['key' => 'platform_tagline',            'value' => 'Platform Donasi Uang & Barang Terpercaya'],
            ['key' => 'min_withdrawal_amount',       'value' => '100000'],
        ], ['key']);

        self::$locations['main'] = Location::factory()->count(4)->create()->pluck('id')->toArray();

        // ── Users ────────────────────────────────────────────────────────────────
        self::$admin = User::factory()->admin()->create([
            'name' => 'Admin DonDu',
            'email' => 'admin@dondu.id',
            'phone' => '081234567890',
        ]);

        self::$fundraisers = User::factory()
            ->count(3)
            ->state(['fundraiser_status' => FundraiserStatus::APPROVED])
            ->create();

        self::$donors = User::factory()->count(5)->create();

        User::factory()->state(['account_status' => AccountStatus::INACTIVE])->create();

        // ── Fundraiser applications ──────────────────────────────────────────────
        $donors = self::$donors;

        FundraiserApplication::factory()->create(['user_id' => $donors[0]->id]);

        FundraiserApplication::factory()
            ->revisionNeeded()
            ->create([
                'user_id' => $donors[1]->id,
                'admin_notes' => 'Foto KTP buram, harap upload ulang.',
            ]);

        FundraiserApplication::factory()
            ->rejected()
            ->create([
                'user_id' => $donors[2]->id,
                'admin_notes' => 'NIK tidak sesuai dengan identitas.',
            ]);

        foreach (self::$fundraisers as $fundraiser) {
            if (! FundraiserApplication::where('user_id', $fundraiser->id)->exists()) {
                FundraiserApplication::factory()->create(['user_id' => $fundraiser->id]);
            }
        }

        // ── Campaigns ────────────────────────────────────────────────────────────
        self::$campaigns['active_both'] = Campaign::factory()
            ->active()
            ->create([
                'user_id' => self::$fundraisers[0]->id,
                'category_id' => $categories[0]->id,
                'title' => 'Bantu Korban Banjir Bandang Demak & Sekitarnya',
                'description' => 'Curah hujan tinggi menyebabkan tanggul sungai jebol dan merendam ribuan rumah warga di Kabupaten Demak. Banyak keluarga mengungsi dengan persediaan makanan dan pakaian yang sangat terbatas.',
                'poster_url' => 'https://images.unsplash.com/photo-1593113598332-cd288d649433?auto=format&fit=crop&w=1200&q=80',
                'purpose' => 'Menyalurkan bantuan darurat berupa paket sembako, air bersih, selimut, dan obat-obatan bagi warga terdampak.',
                'beneficiaries' => '1.200 kepala keluarga di 6 kecamatan terdampak banjir Kabupaten Demak.',
                'fund_usage_plan' => '60% untuk pengadaan paket sembako dan air bersih, 25% untuk obat-obatan dan perlengkapan bayi, 15% untuk operasional posko.',
                'donation_type' => DonationType::BOTH,
                'target_amount' => 75000000,
                'collected_amount' => 32500000,
                'donor_count' => 148,
            ]);

        self::$campaigns['active_money'] = Campaign::factory()
            ->active()
            ->create([
                'user_id' => self::$fundraisers[1]->id,
                'category_id' => $categories[2]->id,
                'title' => 'Pengadaan Alat Kesehatan & Klinik Keliling Desa Terpencil',
                'description' => 'Akses layanan kesehatan di wilayah pedalaman masih terbatas. Program klinik keliling hadir untuk memberikan pemeriksaan gratis, imunisasi anak, dan layanan ibu hamil secara berkala.',
                'poster_url' => 'https://images.unsplash.com/photo-1576091160550-2173dba999ef?auto=format&fit=crop&w=1200&q=80',
                'purpose' => 'Menyediakan peralatan medis dasar, obat-obatan esensial, dan operasional layanan kesehatan keliling.',
                'beneficiaries' => '2.500 warga prasejahtera di 10 desa terpencil wilayah Jawa Barat.',
                'fund_usage_plan' => '55% untuk alat kesehatan portable dan obat-obatan, 30% untuk operasional tim medis, 15% untuk edukasi gizi.',
                'donation_type' => DonationType::MONEY,
                'target_amount' => 100000000,
                'collected_amount' => 54000000,
                'donor_count' => 215,
            ]);

        self::$campaigns['active_item'] = Campaign::factory()
            ->active()
            ->create([
                'user_id' => self::$fundraisers[2]->id,
                'category_id' => $categories[1]->id,
                'title' => 'Donasi Buku & Perlengkapan Sekolah Anak Panti Asuhan Harapan',
                'description' => 'Anak-anak di Panti Asuhan Harapan membutuhkan perlengkapan sekolah baru untuk menghadapi tahun ajaran mendatang agar dapat belajar dengan lebih bersemangat.',
                'poster_url' => 'https://images.unsplash.com/photo-1488521787991-ed7bbaae773c?auto=format&fit=crop&w=1200&q=80',
                'purpose' => 'Mengumpulkan buku tulis, tas sekolah, seragam, dan alat tulis layak pakai atau baru bagi anak panti asuhan.',
                'beneficiaries' => '85 anak yatim piatu dan dhuafa usia SD hingga SMA di Panti Asuhan Harapan.',
                'fund_usage_plan' => 'Seluruh donasi barang disalurkan langsung ke posko penerima manfaat.',
                'donation_type' => DonationType::ITEM,
                'target_amount' => 0,
                'collected_amount' => 0,
                'donor_count' => 42,
            ]);

        self::$campaigns['draft'] = Campaign::factory()->draft()->create([
            'user_id' => self::$fundraisers[0]->id,
            'category_id' => $categories[4]->id,
            'title' => 'Gerakan Tanam 5.000 Mangrove Pesisir Utara Jawa',
            'poster_url' => 'https://images.unsplash.com/photo-1509099836639-18ba1795216d?auto=format&fit=crop&w=1200&q=80',
        ]);

        self::$campaigns['pending_verification'] = Campaign::factory()->pendingVerification()->create([
            'user_id' => self::$fundraisers[1]->id,
            'category_id' => $categories[1]->id,
            'title' => 'Renovasi Ruang Kelas SD Negeri Pelosok Nusantara',
            'poster_url' => 'https://images.unsplash.com/photo-1497633762265-9d179a990aa6?auto=format&fit=crop&w=1200&q=80',
        ]);

        self::$campaigns['revision_needed'] = Campaign::factory()->revisionNeeded()->create([
            'user_id' => self::$fundraisers[2]->id,
            'category_id' => $categories[3]->id,
            'title' => 'Dapur Umum & Paket Sembako Lansia Dhuafa',
            'poster_url' => 'https://images.unsplash.com/photo-1532629345422-7515f3d16bb6?auto=format&fit=crop&w=1200&q=80',
            'admin_notes' => 'Deskripsi kurang lengkap, lengkapi tujuan donasi.',
        ]);

        self::$campaigns['completed'] = Campaign::factory()->completed()->create([
            'user_id' => self::$fundraisers[0]->id,
            'category_id' => $categories[3]->id,
            'title' => 'Bantuan Pangan & Susu Balita Daerah Rawan Gizi',
            'poster_url' => 'https://images.unsplash.com/photo-1542810634-71277d95dcbb?auto=format&fit=crop&w=1200&q=80',
            'target_amount' => 30000000,
            'collected_amount' => 30000000,
            'donor_count' => 190,
        ]);

        self::$campaigns['rejected'] = Campaign::factory()->rejected()->create([
            'user_id' => self::$fundraisers[1]->id,
            'category_id' => $categories[0]->id,
            'title' => 'Penggalangan Dana Darurat Tanpa Dokumen Pendukung',
            'poster_url' => 'https://images.unsplash.com/photo-1584515933487-779824d29309?auto=format&fit=crop&w=1200&q=80',
            'admin_notes' => 'Kampanye melanggar ketentuan platform.',
        ]);

        // ── Item requirements ────────────────────────────────────────────────────
        CampaignItemRequirement::factory()->create([
            'campaign_id' => self::$campaigns['active_both']->id,
            'item_category_id' => $itemCategories[0]->id,
            'item_name' => 'Beras Putih Kemasan 5 kg',
            'specification' => 'Beras putih bersih kemasan karung 5 kg, kondisi tersegel.',
            'unit' => 'kg',
            'target_quantity' => 500,
            'collected_quantity' => 200,
        ]);

        CampaignItemRequirement::factory()->create([
            'campaign_id' => self::$campaigns['active_both']->id,
            'item_category_id' => $itemCategories[2]->id,
            'item_name' => 'Air Mineral Kemasan Dus',
            'specification' => '1 dus isi 24 botol 600 ml, kedaluwarsa minimal 6 bulan.',
            'unit' => 'dus',
            'target_quantity' => 150,
            'collected_quantity' => 65,
        ]);

        CampaignItemRequirement::factory()->create([
            'campaign_id' => self::$campaigns['active_both']->id,
            'item_category_id' => $itemCategories[4]->id,
            'item_name' => 'Selimut Tebal Dewasa & Anak',
            'specification' => 'Bersih, tidak sobek, siap pakai untuk posko pengungsian.',
            'unit' => 'pcs',
            'target_quantity' => 200,
            'collected_quantity' => 85,
        ]);

        CampaignItemRequirement::factory()->create([
            'campaign_id' => self::$campaigns['active_item']->id,
            'item_category_id' => $itemCategories[5]->id,
            'item_name' => 'Paket Alat Tulis & Buku Tulis',
            'specification' => 'Berisi buku tulis, pensil, pulpen, dan penggaris baru.',
            'unit' => 'paket',
            'target_quantity' => 100,
            'collected_quantity' => 45,
        ]);

        CampaignItemRequirement::factory()->create([
            'campaign_id' => self::$campaigns['active_item']->id,
            'item_category_id' => $itemCategories[4]->id,
            'item_name' => 'Tas Sekolah Anak SD/SMP',
            'specification' => 'Tas ransel baru atau bekas layak pakai dengan resleting baik.',
            'unit' => 'pcs',
            'target_quantity' => 85,
            'collected_quantity' => 30,
        ]);

        // ── Campaign drop-off locations ──────────────────────────────────────────
        $activeBothId = self::$campaigns['active_both']->id;
        $activeItemId = self::$campaigns['active_item']->id;

        self::$dropOffLocations['jakarta'] = Location::factory()->create([
            'campaign_id' => $activeBothId,
            'name' => 'Posko Utama Jakarta',
            'address' => 'Jl. Salemba Raya No. 45, Senen, Jakarta Pusat',
            'city' => 'Jakarta Pusat',
            'latitude' => -6.1914,
            'longitude' => 106.8489,
        ])->id;

        self::$dropOffLocations['bandung'] = Location::factory()->create([
            'campaign_id' => $activeBothId,
            'name' => 'Posko Cabang Bandung',
            'address' => 'Jl. Diponegoro No. 22, Citarum, Bandung Wetan, Kota Bandung',
            'city' => 'Bandung',
            'latitude' => -6.9025,
            'longitude' => 107.6188,
        ])->id;

        self::$dropOffLocations['surabaya'] = Location::factory()->create([
            'campaign_id' => $activeItemId,
            'name' => 'Posko Surabaya',
            'address' => 'Jl. Ahmad Yani No. 118, Gayungan, Kota Surabaya',
            'city' => 'Surabaya',
            'latitude' => -7.3292,
            'longitude' => 112.7311,
        ])->id;

        self::$campaigns['active_both']->locations()->syncWithoutDetaching([
            self::$dropOffLocations['jakarta'],
            self::$dropOffLocations['bandung'],
        ]);

        self::$campaigns['active_item']->locations()->syncWithoutDetaching([
            self::$dropOffLocations['surabaya'],
        ]);

        // ── Money donations ──────────────────────────────────────────────────────
        $activeBoth = self::$campaigns['active_both'];
        $activeMoney = self::$campaigns['active_money'];

        self::$moneyDonations['paid_1'] = MoneyDonation::factory()
            ->paid()
            ->create(['user_id' => $donors[0]->id, 'campaign_id' => $activeBoth->id]);

        self::$moneyDonations['paid_2'] = MoneyDonation::factory()
            ->paid()
            ->create(['user_id' => $donors[1]->id, 'campaign_id' => $activeBoth->id]);

        self::$moneyDonations['pending'] = MoneyDonation::factory()
            ->pending()
            ->create(['user_id' => $donors[2]->id, 'campaign_id' => $activeBoth->id]);

        self::$moneyDonations['failed'] = MoneyDonation::factory()
            ->failed()
            ->create(['user_id' => $donors[3]->id, 'campaign_id' => $activeMoney->id]);

        self::$moneyDonations['expired'] = MoneyDonation::factory()
            ->expired()
            ->create(['user_id' => $donors[4]->id, 'campaign_id' => $activeMoney->id]);

        // ── Payment log ──────────────────────────────────────────────────────────
        PaymentLog::factory()->create([
            'money_donation_id' => self::$moneyDonations['paid_1']->id,
            'payment_channel' => 'midtrans',
            'webhook_status' => 'success',
            'raw_payload' => ['transaction_time' => now()->toISOString()],
        ]);

        // ── Item donations ───────────────────────────────────────────────────────
        self::$itemDonations['scheduled'] = ItemDonation::factory()->create([
            'user_id' => $donors[0]->id,
            'campaign_id' => $activeBoth->id,
            'item_category_id' => $itemCategories[0]->id,
            'item_name' => 'Beras Putih Premium 5 kg',
            'total_quantity' => 25,
            'unit' => 'kg',
            'status' => ItemDonationStatus::SCHEDULED,
        ]);

        self::$itemDonations['waiting_delivery'] = ItemDonation::factory()->create([
            'user_id' => $donors[1]->id,
            'campaign_id' => $activeBoth->id,
            'item_category_id' => $itemCategories[2]->id,
            'item_name' => 'Air Mineral Botol 600 ml',
            'total_quantity' => 15,
            'unit' => 'dus',
            'status' => ItemDonationStatus::WAITING_DELIVERY,
        ]);

        self::$itemDonations['received'] = ItemDonation::factory()->create([
            'user_id' => $donors[2]->id,
            'campaign_id' => $activeBoth->id,
            'item_category_id' => $itemCategories[4]->id,
            'item_name' => 'Selimut Tebal Dewasa',
            'total_quantity' => 20,
            'unit' => 'pcs',
            'status' => ItemDonationStatus::RECEIVED,
        ]);

        foreach (self::$itemDonations as $donation) {
            ItemImage::create([
                'item_donation_id' => $donation->id,
                'image_url' => 'https://images.unsplash.com/photo-1532629345422-7515f3d16bb6?auto=format&fit=crop&w=800&q=80',
                'is_primary' => true,
            ]);
        }

        // ── Item donation locations ──────────────────────────────────────────────
        ItemDonationLocation::factory()->create([
            'item_donation_id' => self::$itemDonations['scheduled']->id,
            'location_id' => self::$dropOffLocations['jakarta'],
        ]);

        ItemDonationLocation::factory()
            ->state(['status' => ItemDonationStatus::WAITING_DELIVERY])
            ->create([
                'item_donation_id' => self::$itemDonations['waiting_delivery']->id,
                'location_id' => self::$dropOffLocations['bandung'],
            ]);

        ItemDonationLocation::factory()
            ->state(['status' => ItemDonationStatus::RECEIVED, 'received_at' => now()])
            ->create([
                'item_donation_id' => self::$itemDonations['received']->id,
                'location_id' => self::$dropOffLocations['jakarta'],
            ]);

        // ── Item claims ──────────────────────────────────────────────────────────
        ItemClaim::factory()->create([
            'item_donation_id' => self::$itemDonations['received']->id,
            'user_id' => self::$fundraisers[0]->id,
            'quantity_claimed' => 10,
            'claim_date' => now(),
            'status' => ItemClaimStatus::PENDING_APPROVAL,
        ]);

        ItemClaim::factory()
            ->approved()
            ->create([
                'item_donation_id' => self::$itemDonations['received']->id,
                'user_id' => self::$fundraisers[1]->id,
                'quantity_claimed' => 5,
                'claim_date' => now()->subDay(),
            ]);

        // ── Withdrawals ──────────────────────────────────────────────────────────
        $completedCampaign = self::$campaigns['completed'];
        $activeMoneyCampaign = self::$campaigns['active_money'];

        self::$withdrawals['disbursed'] = Withdrawal::factory()
            ->disbursed()
            ->create([
                'campaign_id' => $activeBoth->id,
                'user_id' => $activeBoth->user_id,
                'amount' => 5000000,
            ]);

        self::$withdrawals['pending'] = Withdrawal::factory()
            ->state(['status' => WithdrawalStatus::Pending])
            ->create([
                'campaign_id' => $completedCampaign->id,
                'user_id' => $completedCampaign->user_id,
                'amount' => 2000000,
            ]);

        self::$withdrawals['rejected'] = Withdrawal::factory()
            ->rejected()
            ->create([
                'campaign_id' => $activeMoneyCampaign->id,
                'user_id' => $activeMoneyCampaign->user_id,
                'amount' => 1000000,
                'admin_notes' => 'Laporan penggunaan dana belum dilampirkan.',
            ]);

        // ── Usage reports ────────────────────────────────────────────────────────
        UsageReport::factory()->create([
            'campaign_id' => $activeBoth->id,
            'withdrawal_id' => self::$withdrawals['disbursed']->id,
            'report_type' => UsageReportType::MONEY,
            'title' => 'Penyaluran Paket Sembako Wilayah Jakarta Timur',
            'description' => 'Penyaluran sembako untuk 50 KK di wilayah Jakarta Timur.',
            'amount_used' => 4500000,
            'receipt_image_url' => 'https://images.unsplash.com/photo-1554224154-26032ffc0d07?auto=format&fit=crop&w=800&q=80',
        ]);

        UsageReport::factory()->create([
            'campaign_id' => $activeBoth->id,
            'report_type' => UsageReportType::ITEM,
            'title' => 'Penerimaan & Distribusi Beras dan ATK',
            'description' => 'Penerimaan 200 kg beras dan 50 box ATK dari donatur.',
            'receipt_image_url' => 'https://images.unsplash.com/photo-1554224155-8d04cb21cd6c?auto=format&fit=crop&w=800&q=80',
        ]);

        // ── Notifications ────────────────────────────────────────────────────────
        Notification::factory()->count(3)->create(['user_id' => self::$admin->id]);
        Notification::factory()->count(5)->create(['user_id' => self::$fundraisers[0]->id]);
        Notification::factory()->count(2)->create(['user_id' => $donors[0]->id]);

        Notification::factory()->create([
            'user_id' => self::$fundraisers[0]->id,
            'title' => 'Donasi baru masuk',
            'message' => 'Anda menerima donasi uang sebesar Rp 500.000 dari Bpk. Andi.',
            'target_role' => 'user',
            'read_at' => null,
        ]);

        Notification::factory()->create([
            'user_id' => self::$fundraisers[0]->id,
            'title' => 'Barang diterima',
            'message' => 'Donasi barang Anda telah dikonfirmasi penerimaan oleh penggalang dana.',
            'target_role' => 'user',
            'read_at' => now()->subHour(),
        ]);

        Notification::factory()->create([
            'user_id' => self::$admin->id,
            'title' => 'Pengajuan kampanye baru',
            'message' => 'Terdapat 2 kampanye yang menunggu verifikasi admin.',
            'target_role' => 'admin',
            'read_at' => null,
        ]);

        // ── Bookmarks ────────────────────────────────────────────────────────────
        $donors[0]->bookmarks()->create(['campaign_id' => $activeBoth->id]);
        $donors[0]->bookmarks()->create(['campaign_id' => $activeMoney->id]);
        $donors[1]->bookmarks()->create(['campaign_id' => $activeBoth->id]);

        $this->command->info('✓ Database seeded successfully.');
    }
}
