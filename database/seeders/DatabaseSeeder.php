<?php

namespace Database\Seeders;

use App\Enums\AccountStatus;
use App\Enums\CampaignStatus;
use App\Enums\DonationType;
use App\Enums\FundraiserStatus;
use App\Enums\ItemClaimStatus;
use App\Enums\ItemCondition;
use App\Enums\ItemDonationStatus;
use App\Enums\PaymentMethod;
use App\Enums\UsageReportType;
use App\Enums\WithdrawalStatus;
use App\Models\AuditLog;
use App\Models\Campaign;
use App\Models\CampaignCategory;
use App\Models\CampaignComment;
use App\Models\CampaignItemRequirement;
use App\Models\Conversation;
use App\Models\FundraiserApplication;
use App\Models\ItemCategory;
use App\Models\ItemClaim;
use App\Models\ItemDonation;
use App\Models\ItemDonationLocation;
use App\Models\ItemImage;
use App\Models\Location;
use App\Models\Message;
use App\Models\MoneyDonation;
use App\Models\Notification;
use App\Models\NotificationRead;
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

    /** @var array<string, Campaign> Keyed by status/scenario name */
    public static array $campaigns = [];

    /** @var array<string, int[]> Map: section key → location ids */
    public static array $locations = [];

    /** @var array<string, int> Keyed drop-off location ids */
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
        $master = $this->seedMasterData();
        $users = $this->seedUsersAndApplications();

        $extraActiveCampaigns = $this->seedCampaigns(
            $master['categories'],
            $users['fundraisers'],
        );

        $requirements = $this->seedItemRequirementsAndLocations($master['item_categories']);

        $this->seedMoneyDonations($users['donors'], $extraActiveCampaigns);
        $this->seedItemDonationsAndClaims($users['fundraisers'], $users['donors'], $master['item_categories'], $requirements);
        $this->seedWithdrawalsAndReports($users['fundraisers']);
        $this->seedEngagementAndNotifications($users['fundraisers'], $users['donors']);
        $this->seedAuditLogs($users['applications'], $users['inactive']);

        $this->command->info('✓ Database seeded successfully with realistic testing data.');
    }

    /**
     * @return array{categories: list<CampaignCategory>, item_categories: list<ItemCategory>}
     */
    private function seedMasterData(): array
    {
        /** @var Collection<int, CampaignCategory> $categoryCollection */
        $categoryCollection = CampaignCategory::factory()->count(6)->create();

        /** @var Collection<int, ItemCategory> $itemCategoryCollection */
        $itemCategoryCollection = ItemCategory::factory()->count(8)->create();

        Setting::upsert([
            ['key' => 'platform_name', 'value' => 'DonDu'],
            ['key' => 'platform_tagline', 'value' => 'Platform Donasi Uang & Barang Terpercaya'],
            ['key' => 'min_withdrawal_amount', 'value' => '100000'],
            ['key' => 'platform_fee_percentage', 'value' => '0'],
        ], ['key']);

        /** @var Collection<int, Location> $mainLocations */
        $mainLocations = Location::factory()->count(4)->create();
        self::$locations['main'] = $mainLocations->pluck('id')->all();

        return [
            'categories' => $categoryCollection->values()->all(),
            'item_categories' => $itemCategoryCollection->values()->all(),
        ];
    }

    /**
     * @return array{
     *     fundraisers: list<User>,
     *     donors: list<User>,
     *     inactive: User,
     *     applications: array{
     *         approved: list<FundraiserApplication>,
     *         revision: FundraiserApplication,
     *         rejected: FundraiserApplication
     *     }
     * }
     */
    private function seedUsersAndApplications(): array
    {
        self::$admin = User::factory()->admin()->create([
            'name' => 'Admin DonDu',
            'email' => 'admin@dondu.id',
            'phone' => '081234567890',
        ]);

        $fundraisers = [
            User::factory()->fundraiser()->create([
                'name' => 'Yayasan Peduli Nusantara',
                'email' => 'fundraiser1@dondu.id',
                'phone' => '081211110001',
                'address' => 'Jl. Salemba Raya No. 45, Jakarta Pusat',
            ]),
            User::factory()->fundraiser()->create([
                'name' => 'Klinik Harapan Bangsa',
                'email' => 'fundraiser2@dondu.id',
                'phone' => '081211110002',
                'address' => 'Jl. Diponegoro No. 22, Bandung',
            ]),
            User::factory()->fundraiser()->create([
                'name' => 'Komunitas Berbagi Surabaya',
                'email' => 'fundraiser3@dondu.id',
                'phone' => '081211110003',
                'address' => 'Jl. Ahmad Yani No. 118, Surabaya',
            ]),
        ];
        self::$fundraisers = collect($fundraisers);

        $donors = [
            User::factory()->create([
                'name' => 'Andi Pratama',
                'email' => 'donor1@dondu.id',
                'phone' => '081322220001',
                'fundraiser_status' => FundraiserStatus::PENDING_VERIFICATION,
                'notification_preferences' => [
                    'donation_updates' => true,
                    'campaign_updates' => true,
                    'chat_messages' => true,
                    'promotions' => false,
                ],
            ]),
            User::factory()->create([
                'name' => 'Siti Rahmawati',
                'email' => 'donor2@dondu.id',
                'phone' => '081322220002',
                'fundraiser_status' => FundraiserStatus::REVISION_NEEDED,
            ]),
            User::factory()->create([
                'name' => 'Budi Santoso',
                'email' => 'donor3@dondu.id',
                'phone' => '081322220003',
                'fundraiser_status' => FundraiserStatus::REJECTED,
            ]),
            User::factory()->create([
                'name' => 'Dewi Lestari',
                'email' => 'donor4@dondu.id',
                'phone' => '081322220004',
                'google_id' => '109283746556473829101',
                'notification_preferences' => [
                    'donation_updates' => true,
                    'campaign_updates' => false,
                    'chat_messages' => true,
                    'promotions' => false,
                ],
            ]),
            User::factory()->create([
                'name' => 'Rizky Hidayat',
                'email' => 'donor5@dondu.id',
                'phone' => '081322220005',
            ]),
        ];
        self::$donors = collect($donors);

        $inactiveUser = User::factory()->inactive()->create([
            'name' => 'Akun Nonaktif Testing',
            'email' => 'inactive@dondu.id',
            'phone' => '081399990001',
        ]);

        User::factory()->underReview()->create([
            'name' => 'Akun Dalam Peninjauan',
            'email' => 'review@dondu.id',
            'phone' => '081399990002',
        ]);

        FundraiserApplication::factory()->create([
            'user_id' => $donors[0]->id,
            'full_name' => $donors[0]->name,
            'bank_account_name' => $donors[0]->name,
            'status' => FundraiserStatus::PENDING_VERIFICATION,
        ]);

        $revisionApplication = FundraiserApplication::factory()
            ->revisionNeeded()
            ->create([
                'user_id' => $donors[1]->id,
                'full_name' => $donors[1]->name,
                'bank_account_name' => $donors[1]->name,
                'admin_notes' => 'Foto KTP buram, harap upload ulang.',
                'reviewed_by' => self::$admin->id,
                'reviewed_at' => now()->subDays(2),
            ]);

        $rejectedApplication = FundraiserApplication::factory()
            ->rejected()
            ->create([
                'user_id' => $donors[2]->id,
                'full_name' => $donors[2]->name,
                'bank_account_name' => $donors[2]->name,
                'admin_notes' => 'NIK tidak sesuai dengan identitas.',
                'reviewed_by' => self::$admin->id,
                'reviewed_at' => now()->subDays(5),
            ]);

        $approvedApplications = [];
        foreach ($fundraisers as $index => $fundraiser) {
            $approvedApplications[] = FundraiserApplication::factory()
                ->approved()
                ->create([
                    'user_id' => $fundraiser->id,
                    'full_name' => $fundraiser->name,
                    'bank_account_name' => $fundraiser->name,
                    'reviewed_by' => self::$admin->id,
                    'reviewed_at' => now()->subDays(20 - ($index * 3)),
                ]);
        }

        return [
            'fundraisers' => $fundraisers,
            'donors' => $donors,
            'inactive' => $inactiveUser,
            'applications' => [
                'approved' => $approvedApplications,
                'revision' => $revisionApplication,
                'rejected' => $rejectedApplication,
            ],
        ];
    }

    /**
     * @param  list<CampaignCategory>  $categories
     * @param  list<User>  $fundraisers
     * @return list<Campaign>
     */
    private function seedCampaigns(array $categories, array $fundraisers): array
    {
        self::$campaigns['active_both'] = Campaign::factory()
            ->active()
            ->create([
                'user_id' => $fundraisers[0]->id,
                'category_id' => $categories[0]->id,
                'title' => 'Bantu Korban Banjir Bandang Demak & Sekitarnya',
                'description' => 'Curah hujan tinggi menyebabkan tanggul sungai jebol dan merendam ribuan rumah warga di Kabupaten Demak. Banyak keluarga mengungsi dengan persediaan makanan dan pakaian yang sangat terbatas.',
                'poster_url' => 'https://images.unsplash.com/photo-1593113598332-cd288d649433?auto=format&fit=crop&w=1200&q=80',
                'purpose' => 'Menyalurkan bantuan darurat berupa paket sembako, air bersih, selimut, dan obat-obatan bagi warga terdampak.',
                'beneficiaries' => '1.200 kepala keluarga di 6 kecamatan terdampak banjir Kabupaten Demak.',
                'fund_usage_plan' => '60% untuk pengadaan paket sembako dan air bersih, 25% untuk obat-obatan dan perlengkapan bayi, 15% untuk operasional posko.',
                'donation_type' => DonationType::BOTH,
                'target_amount' => 30000000,
                'collected_amount' => 0,
                'donor_count' => 0,
                'start_date' => now()->subDays(25)->toDateString(),
                'end_date' => now()->addDays(35)->toDateString(),
            ]);

        self::$campaigns['active_money'] = Campaign::factory()
            ->active()
            ->create([
                'user_id' => $fundraisers[1]->id,
                'category_id' => $categories[2]->id,
                'title' => 'Pengadaan Alat Kesehatan & Klinik Keliling Desa Terpencil',
                'description' => 'Akses layanan kesehatan di wilayah pedalaman masih terbatas. Program klinik keliling hadir untuk memberikan pemeriksaan gratis, imunisasi anak, dan layanan ibu hamil secara berkala.',
                'poster_url' => 'https://images.unsplash.com/photo-1576091160550-2173dba999ef?auto=format&fit=crop&w=1200&q=80',
                'purpose' => 'Menyediakan peralatan medis dasar, obat-obatan esensial, dan operasional layanan kesehatan keliling.',
                'beneficiaries' => '2.500 warga prasejahtera di 10 desa terpencil wilayah Jawa Barat.',
                'fund_usage_plan' => '55% untuk alat kesehatan portable dan obat-obatan, 30% untuk operasional tim medis, 15% untuk edukasi gizi.',
                'donation_type' => DonationType::MONEY,
                'target_amount' => 25000000,
                'collected_amount' => 0,
                'donor_count' => 0,
                'start_date' => now()->subDays(30)->toDateString(),
                'end_date' => now()->addDays(45)->toDateString(),
            ]);

        self::$campaigns['active_item'] = Campaign::factory()
            ->active()
            ->create([
                'user_id' => $fundraisers[2]->id,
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
                'donor_count' => 0,
                'start_date' => now()->subDays(14)->toDateString(),
                'end_date' => now()->addDays(25)->toDateString(),
            ]);

        self::$campaigns['active_urgent'] = Campaign::factory()
            ->active()
            ->create([
                'user_id' => $fundraisers[0]->id,
                'category_id' => $categories[3]->id,
                'title' => 'Operasi Jantung Darurat Adik Raisa (Mendesak)',
                'poster_url' => 'https://images.unsplash.com/photo-1584515933487-779824d29309?auto=format&fit=crop&w=1200&q=80',
                'donation_type' => DonationType::MONEY,
                'target_amount' => 15000000,
                'start_date' => now()->subDays(28)->toDateString(),
                'end_date' => now()->addDays(2)->toDateString(),
            ]);

        self::$campaigns['active_overfunded'] = Campaign::factory()
            ->active()
            ->create([
                'user_id' => $fundraisers[1]->id,
                'category_id' => $categories[5]->id,
                'title' => 'Sumur Bor Air Bersih Pesantren Pelosok Garut',
                'poster_url' => 'https://images.unsplash.com/photo-1542810634-71277d95dcbb?auto=format&fit=crop&w=1200&q=80',
                'donation_type' => DonationType::MONEY,
                'target_amount' => 5000000,
                'start_date' => now()->subDays(20)->toDateString(),
                'end_date' => now()->addDays(15)->toDateString(),
            ]);

        self::$campaigns['active_zero_progress'] = Campaign::factory()
            ->active()
            ->create([
                'user_id' => $fundraisers[2]->id,
                'category_id' => $categories[4]->id,
                'title' => 'Penanaman 3.000 Bibit Cemara Laut Pesisir Selatan',
                'poster_url' => 'https://images.unsplash.com/photo-1509099836639-18ba1795216d?auto=format&fit=crop&w=1200&q=80',
                'donation_type' => DonationType::BOTH,
                'target_amount' => 20000000,
                'start_date' => now()->toDateString(),
                'end_date' => now()->addDays(60)->toDateString(),
            ]);

        self::$campaigns['active_expired_date'] = Campaign::factory()
            ->active()
            ->create([
                'user_id' => $fundraisers[0]->id,
                'category_id' => $categories[0]->id,
                'title' => 'Pemulihan Pascagempa Cianjur Tahap Lanjutan',
                'poster_url' => 'https://images.unsplash.com/photo-1532629345422-7515f3d16bb6?auto=format&fit=crop&w=1200&q=80',
                'donation_type' => DonationType::MONEY,
                'target_amount' => 40000000,
                'start_date' => now()->subDays(65)->toDateString(),
                'end_date' => now()->subDays(3)->toDateString(),
            ]);

        $extraActiveSpecs = [
            ['user' => 1, 'cat' => 1, 'type' => DonationType::MONEY, 'title' => 'Beasiswa Santri Yatim Penghafal Quran', 'target' => 25000000],
            ['user' => 2, 'cat' => 2, 'type' => DonationType::BOTH, 'title' => 'Ambulans Gratis Masyarakat Dhuafa Malang', 'target' => 80000000],
            ['user' => 0, 'cat' => 3, 'type' => DonationType::ITEM, 'title' => 'Paket Nutrisi & Popok Bayi Panti Balita Sejahtera', 'target' => 0],
            ['user' => 1, 'cat' => 4, 'type' => DonationType::MONEY, 'title' => 'Bank Sampah & Daur Ulang Komunitas Sungai Citarum', 'target' => 18000000],
            ['user' => 2, 'cat' => 5, 'type' => DonationType::BOTH, 'title' => 'Renovasi Mushola Al-Ikhlas Desa Sukamakmur', 'target' => 55000000],
        ];

        $extraActiveCampaigns = [];
        foreach ($extraActiveSpecs as $index => $spec) {
            $extraActiveCampaigns[] = Campaign::factory()
                ->active()
                ->create([
                    'user_id' => $fundraisers[$spec['user']]->id,
                    'category_id' => $categories[$spec['cat']]->id,
                    'title' => $spec['title'],
                    'donation_type' => $spec['type'],
                    'target_amount' => $spec['target'],
                    'start_date' => now()->subDays(10 + ($index * 3))->toDateString(),
                    'end_date' => now()->addDays(20 + ($index * 7))->toDateString(),
                ]);
        }

        self::$campaigns['draft'] = Campaign::factory()->draft()->create([
            'user_id' => $fundraisers[0]->id,
            'category_id' => $categories[4]->id,
            'title' => 'Gerakan Tanam 5.000 Mangrove Pesisir Utara Jawa',
            'poster_url' => 'https://images.unsplash.com/photo-1509099836639-18ba1795216d?auto=format&fit=crop&w=1200&q=80',
        ]);

        self::$campaigns['pending_verification'] = Campaign::factory()->pendingVerification()->create([
            'user_id' => $fundraisers[1]->id,
            'category_id' => $categories[1]->id,
            'title' => 'Renovasi Ruang Kelas SD Negeri Pelosok Nusantara',
            'poster_url' => 'https://images.unsplash.com/photo-1497633762265-9d179a990aa6?auto=format&fit=crop&w=1200&q=80',
        ]);

        self::$campaigns['revision_needed'] = Campaign::factory()->revisionNeeded()->create([
            'user_id' => $fundraisers[2]->id,
            'category_id' => $categories[3]->id,
            'title' => 'Dapur Umum & Paket Sembako Lansia Dhuafa',
            'poster_url' => 'https://images.unsplash.com/photo-1532629345422-7515f3d16bb6?auto=format&fit=crop&w=1200&q=80',
            'admin_notes' => 'Deskripsi kurang lengkap, lengkapi tujuan donasi.',
            'reviewed_at' => now()->subDays(2),
        ]);

        self::$campaigns['completed'] = Campaign::factory()->completed()->create([
            'user_id' => $fundraisers[0]->id,
            'category_id' => $categories[3]->id,
            'title' => 'Bantuan Pangan & Susu Balita Daerah Rawan Gizi',
            'poster_url' => 'https://images.unsplash.com/photo-1542810634-71277d95dcbb?auto=format&fit=crop&w=1200&q=80',
            'target_amount' => 15000000,
            'collected_amount' => 0,
            'donor_count' => 0,
            'start_date' => now()->subDays(60)->toDateString(),
            'end_date' => now()->subDays(10)->toDateString(),
            'reviewed_at' => now()->subDays(61),
        ]);

        self::$campaigns['rejected'] = Campaign::factory()->rejected()->create([
            'user_id' => $fundraisers[1]->id,
            'category_id' => $categories[0]->id,
            'title' => 'Penggalangan Dana Darurat Tanpa Dokumen Pendukung',
            'poster_url' => 'https://images.unsplash.com/photo-1584515933487-779824d29309?auto=format&fit=crop&w=1200&q=80',
            'admin_notes' => 'Kampanye melanggar ketentuan platform.',
            'reviewed_at' => now()->subDays(7),
        ]);

        return $extraActiveCampaigns;
    }

    /**
     * @param  list<ItemCategory>  $itemCategories
     * @return array<string, CampaignItemRequirement>
     */
    private function seedItemRequirementsAndLocations(array $itemCategories): array
    {
        $activeBoth = self::$campaigns['active_both'];
        $activeItem = self::$campaigns['active_item'];

        $requirements = [
            'rice' => CampaignItemRequirement::factory()->create([
                'campaign_id' => $activeBoth->id,
                'item_category_id' => $itemCategories[0]->id,
                'item_name' => 'Beras Putih Kemasan 5 kg',
                'specification' => 'Beras putih bersih kemasan karung 5 kg, kondisi tersegel.',
                'unit' => 'kg',
                'target_quantity' => 500,
                'collected_quantity' => 0,
            ]),
            'water' => CampaignItemRequirement::factory()->create([
                'campaign_id' => $activeBoth->id,
                'item_category_id' => $itemCategories[2]->id,
                'item_name' => 'Air Mineral Kemasan Dus',
                'specification' => '1 dus isi 24 botol 600 ml, kedaluwarsa minimal 6 bulan.',
                'unit' => 'dus',
                'target_quantity' => 150,
                'collected_quantity' => 0,
            ]),
            'blanket' => CampaignItemRequirement::factory()->create([
                'campaign_id' => $activeBoth->id,
                'item_category_id' => $itemCategories[6]->id,
                'item_name' => 'Selimut Tebal Dewasa & Anak',
                'specification' => 'Bersih, tidak sobek, siap pakai untuk posko pengungsian.',
                'unit' => 'pcs',
                'target_quantity' => 200,
                'collected_quantity' => 0,
            ]),
            'stationery' => CampaignItemRequirement::factory()->create([
                'campaign_id' => $activeItem->id,
                'item_category_id' => $itemCategories[5]->id,
                'item_name' => 'Paket Alat Tulis & Buku Tulis',
                'specification' => 'Berisi buku tulis, pensil, pulpen, dan penggaris baru.',
                'unit' => 'paket',
                'target_quantity' => 100,
                'collected_quantity' => 0,
            ]),
            'bag' => CampaignItemRequirement::factory()->create([
                'campaign_id' => $activeItem->id,
                'item_category_id' => $itemCategories[5]->id,
                'item_name' => 'Tas Sekolah Anak SD/SMP',
                'specification' => 'Tas ransel baru atau bekas layak pakai dengan resleting baik.',
                'unit' => 'pcs',
                'target_quantity' => 85,
                'collected_quantity' => 0,
            ]),
        ];

        self::$dropOffLocations['jakarta'] = Location::factory()->create([
            'campaign_id' => $activeBoth->id,
            'name' => 'Posko Utama Jakarta',
            'address' => 'Jl. Salemba Raya No. 45, Senen, Jakarta Pusat',
            'city' => 'Jakarta Pusat',
            'latitude' => -6.1914,
            'longitude' => 106.8489,
        ])->id;

        self::$dropOffLocations['bandung'] = Location::factory()->create([
            'campaign_id' => $activeBoth->id,
            'name' => 'Posko Cabang Bandung',
            'address' => 'Jl. Diponegoro No. 22, Citarum, Bandung Wetan, Kota Bandung',
            'city' => 'Bandung',
            'latitude' => -6.9025,
            'longitude' => 107.6188,
        ])->id;

        self::$dropOffLocations['surabaya'] = Location::factory()->create([
            'campaign_id' => $activeItem->id,
            'name' => 'Posko Surabaya',
            'address' => 'Jl. Ahmad Yani No. 118, Gayungan, Kota Surabaya',
            'city' => 'Surabaya',
            'latitude' => -7.3292,
            'longitude' => 112.7311,
        ])->id;

        $activeBoth->locations()->syncWithoutDetaching([
            self::$dropOffLocations['jakarta'],
            self::$dropOffLocations['bandung'],
        ]);

        $activeItem->locations()->syncWithoutDetaching([
            self::$dropOffLocations['surabaya'],
        ]);

        return $requirements;
    }

    /**
     * @param  list<User>  $donors
     * @param  list<Campaign>  $extraActiveCampaigns
     */
    private function seedMoneyDonations(array $donors, array $extraActiveCampaigns): void
    {
        $activeBoth = self::$campaigns['active_both'];
        $activeMoney = self::$campaigns['active_money'];
        $completedCampaign = self::$campaigns['completed'];
        $urgentCampaign = self::$campaigns['active_urgent'];
        $overfundedCampaign = self::$campaigns['active_overfunded'];

        $paidTemplates = [
            ['key' => 'paid_1', 'campaign' => $activeBoth, 'donor' => 0, 'amount' => 2500000, 'method' => PaymentMethod::Qris, 'anon' => false, 'days_ago' => 20],
            ['key' => 'paid_2', 'campaign' => $activeBoth, 'donor' => 1, 'amount' => 1500000, 'method' => PaymentMethod::BcaVa, 'anon' => true, 'days_ago' => 18],
            ['campaign' => $activeBoth, 'donor' => 2, 'amount' => 3000000, 'method' => PaymentMethod::MandiriVa, 'anon' => false, 'days_ago' => 15],
            ['campaign' => $activeBoth, 'donor' => 3, 'amount' => 5000000, 'method' => PaymentMethod::BriVa, 'anon' => false, 'days_ago' => 11],
            ['campaign' => $activeBoth, 'donor' => 4, 'amount' => 1000000, 'method' => PaymentMethod::Gopay, 'anon' => true, 'days_ago' => 7],
            ['campaign' => $activeBoth, 'donor' => 0, 'amount' => 2000000, 'method' => PaymentMethod::Shopeepay, 'anon' => false, 'days_ago' => 3],
            ['campaign' => $activeBoth, 'donor' => 3, 'amount' => 500000, 'method' => PaymentMethod::Indomaret, 'anon' => false, 'days_ago' => 1],

            ['campaign' => $activeMoney, 'donor' => 0, 'amount' => 3000000, 'method' => PaymentMethod::BcaVa, 'anon' => false, 'days_ago' => 26],
            ['campaign' => $activeMoney, 'donor' => 1, 'amount' => 2500000, 'method' => PaymentMethod::BniVa, 'anon' => true, 'days_ago' => 22],
            ['campaign' => $activeMoney, 'donor' => 2, 'amount' => 5000000, 'method' => PaymentMethod::MandiriVa, 'anon' => false, 'days_ago' => 17],
            ['campaign' => $activeMoney, 'donor' => 3, 'amount' => 1500000, 'method' => PaymentMethod::Dana, 'anon' => false, 'days_ago' => 12],
            ['campaign' => $activeMoney, 'donor' => 4, 'amount' => 500000, 'method' => PaymentMethod::Qris, 'anon' => true, 'days_ago' => 5],

            ['campaign' => $urgentCampaign, 'donor' => 0, 'amount' => 2500000, 'method' => PaymentMethod::Gopay, 'anon' => false, 'days_ago' => 9],
            ['campaign' => $urgentCampaign, 'donor' => 3, 'amount' => 5000000, 'method' => PaymentMethod::BcaVa, 'anon' => true, 'days_ago' => 4],

            ['campaign' => $overfundedCampaign, 'donor' => 1, 'amount' => 3500000, 'method' => PaymentMethod::BriVa, 'anon' => false, 'days_ago' => 14],
            ['campaign' => $overfundedCampaign, 'donor' => 2, 'amount' => 2500000, 'method' => PaymentMethod::Qris, 'anon' => false, 'days_ago' => 6],

            ['campaign' => $completedCampaign, 'donor' => 0, 'amount' => 5000000, 'method' => PaymentMethod::BcaVa, 'anon' => false, 'days_ago' => 42],
            ['campaign' => $completedCampaign, 'donor' => 1, 'amount' => 5000000, 'method' => PaymentMethod::MandiriVa, 'anon' => true, 'days_ago' => 35],
            ['campaign' => $completedCampaign, 'donor' => 3, 'amount' => 5000000, 'method' => PaymentMethod::Qris, 'anon' => false, 'days_ago' => 28],

            ['campaign' => $extraActiveCampaigns[0], 'donor' => 4, 'amount' => 1000000, 'method' => PaymentMethod::Alfamart, 'anon' => false, 'days_ago' => 8],
            ['campaign' => $extraActiveCampaigns[1], 'donor' => 0, 'amount' => 4000000, 'method' => PaymentMethod::BniVa, 'anon' => false, 'days_ago' => 6],
            ['campaign' => $extraActiveCampaigns[3], 'donor' => 2, 'amount' => 750000, 'method' => PaymentMethod::Qris, 'anon' => true, 'days_ago' => 2],
        ];

        $allPaidDonations = [];
        foreach ($paidTemplates as $template) {
            $paidAt = now()->subDays($template['days_ago']);
            $donor = $donors[$template['donor']];

            $donation = MoneyDonation::factory()
                ->paid()
                ->create([
                    'user_id' => $donor->id,
                    'campaign_id' => $template['campaign']->id,
                    'amount' => $template['amount'],
                    'donor_name' => $donor->name,
                    'is_anonymous' => $template['anon'],
                    'payment_method' => $template['method']->value,
                    'paid_at' => $paidAt,
                    'created_at' => $paidAt->copy()->subMinutes(10),
                    'updated_at' => $paidAt,
                ]);

            $allPaidDonations[] = $donation;

            if (isset($template['key'])) {
                self::$moneyDonations[$template['key']] = $donation;
            }
        }

        self::$moneyDonations['pending'] = MoneyDonation::factory()
            ->pending()
            ->create([
                'user_id' => $donors[2]->id,
                'campaign_id' => $activeBoth->id,
                'donor_name' => $donors[2]->name,
                'amount' => 250000,
                'payment_method' => PaymentMethod::BcaVa->value,
            ]);

        self::$moneyDonations['failed'] = MoneyDonation::factory()
            ->failed()
            ->create([
                'user_id' => $donors[3]->id,
                'campaign_id' => $activeMoney->id,
                'donor_name' => $donors[3]->name,
                'amount' => 500000,
                'payment_method' => PaymentMethod::Gopay->value,
            ]);

        self::$moneyDonations['expired'] = MoneyDonation::factory()
            ->expired()
            ->create([
                'user_id' => $donors[4]->id,
                'campaign_id' => $activeMoney->id,
                'donor_name' => $donors[4]->name,
                'amount' => 150000,
                'payment_method' => PaymentMethod::Qris->value,
            ]);

        collect($allPaidDonations)
            ->groupBy('campaign_id')
            ->each(function (Collection $donations, int $campaignId): void {
                Campaign::whereKey($campaignId)->update([
                    'collected_amount' => $donations->sum('amount'),
                    'donor_count' => $donations->count(),
                ]);
            });

        PaymentLog::factory()->create([
            'money_donation_id' => self::$moneyDonations['paid_1']->id,
            'payment_channel' => 'midtrans',
            'webhook_status' => 'pending',
            'raw_payload' => ['transaction_status' => 'pending', 'transaction_time' => now()->subDays(20)->toISOString()],
            'received_at' => now()->subDays(20)->subMinutes(5),
        ]);

        PaymentLog::factory()->create([
            'money_donation_id' => self::$moneyDonations['paid_1']->id,
            'payment_channel' => 'midtrans',
            'webhook_status' => 'success',
            'raw_payload' => ['transaction_status' => 'settlement', 'transaction_time' => now()->subDays(20)->toISOString()],
            'received_at' => now()->subDays(20),
        ]);

        PaymentLog::factory()->create([
            'money_donation_id' => self::$moneyDonations['paid_2']->id,
            'payment_channel' => 'midtrans',
            'webhook_status' => 'success',
            'raw_payload' => ['transaction_status' => 'settlement', 'transaction_time' => now()->subDays(18)->toISOString()],
            'received_at' => now()->subDays(18),
        ]);

        PaymentLog::factory()->create([
            'money_donation_id' => self::$moneyDonations['failed']->id,
            'payment_channel' => 'midtrans',
            'webhook_status' => 'failed',
            'raw_payload' => ['transaction_status' => 'deny', 'status_message' => 'Transaction denied by issuer'],
            'received_at' => now()->subDays(2),
        ]);

        PaymentLog::factory()->create([
            'money_donation_id' => self::$moneyDonations['expired']->id,
            'payment_channel' => 'midtrans',
            'webhook_status' => 'expired',
            'raw_payload' => ['transaction_status' => 'expire', 'status_message' => 'Payment window expired'],
            'received_at' => now()->subDay(),
        ]);
    }

    /**
     * @param  list<User>  $fundraisers
     * @param  list<User>  $donors
     * @param  list<ItemCategory>  $itemCategories
     * @param  array<string, CampaignItemRequirement>  $requirements
     */
    private function seedItemDonationsAndClaims(
        array $fundraisers,
        array $donors,
        array $itemCategories,
        array $requirements,
    ): void {
        $activeBoth = self::$campaigns['active_both'];
        $activeItem = self::$campaigns['active_item'];

        self::$itemDonations['scheduled'] = ItemDonation::factory()->create([
            'user_id' => $donors[0]->id,
            'campaign_id' => $activeBoth->id,
            'item_category_id' => $itemCategories[0]->id,
            'requirement_id' => $requirements['rice']->id,
            'item_name' => 'Beras Putih Premium 5 kg',
            'total_quantity' => 50,
            'unit' => 'kg',
            'condition' => ItemCondition::Sealed->value,
            'status' => ItemDonationStatus::SCHEDULED,
        ]);

        self::$itemDonations['waiting_delivery'] = ItemDonation::factory()->create([
            'user_id' => $donors[1]->id,
            'campaign_id' => $activeBoth->id,
            'item_category_id' => $itemCategories[2]->id,
            'requirement_id' => $requirements['water']->id,
            'item_name' => 'Air Mineral Botol 600 ml',
            'total_quantity' => 25,
            'unit' => 'dus',
            'condition' => ItemCondition::Sealed->value,
            'status' => ItemDonationStatus::WAITING_DELIVERY,
        ]);

        self::$itemDonations['received'] = ItemDonation::factory()->create([
            'user_id' => $donors[2]->id,
            'campaign_id' => $activeBoth->id,
            'item_category_id' => $itemCategories[6]->id,
            'requirement_id' => $requirements['blanket']->id,
            'item_name' => 'Selimut Tebal Dewasa',
            'total_quantity' => 40,
            'unit' => 'pcs',
            'condition' => ItemCondition::GoodUsed->value,
            'status' => ItemDonationStatus::RECEIVED,
        ]);

        self::$itemDonations['in_distribution'] = ItemDonation::factory()->create([
            'user_id' => $donors[3]->id,
            'campaign_id' => $activeBoth->id,
            'item_category_id' => $itemCategories[0]->id,
            'requirement_id' => $requirements['rice']->id,
            'item_name' => 'Beras Medium Karung 5 kg',
            'total_quantity' => 150,
            'unit' => 'kg',
            'condition' => ItemCondition::Sealed->value,
            'status' => ItemDonationStatus::InDistribution,
        ]);

        self::$itemDonations['distributed'] = ItemDonation::factory()->create([
            'user_id' => $donors[4]->id,
            'campaign_id' => $activeItem->id,
            'item_category_id' => $itemCategories[5]->id,
            'requirement_id' => $requirements['stationery']->id,
            'item_name' => 'Paket Alat Tulis & Buku Tulis',
            'total_quantity' => 45,
            'unit' => 'paket',
            'condition' => ItemCondition::New->value,
            'status' => ItemDonationStatus::Distributed,
        ]);

        self::$itemDonations['cancelled'] = ItemDonation::factory()->create([
            'user_id' => $donors[0]->id,
            'campaign_id' => $activeItem->id,
            'item_category_id' => $itemCategories[5]->id,
            'requirement_id' => $requirements['bag']->id,
            'item_name' => 'Tas Sekolah Anak SD/SMP',
            'total_quantity' => 10,
            'unit' => 'pcs',
            'condition' => ItemCondition::GoodUsed->value,
            'status' => ItemDonationStatus::CANCELLED,
        ]);

        foreach (self::$itemDonations as $donation) {
            ItemImage::create([
                'item_donation_id' => $donation->id,
                'image_url' => 'https://images.unsplash.com/photo-1532629345422-7515f3d16bb6?auto=format&fit=crop&w=800&q=80',
                'is_primary' => true,
            ]);
        }

        ItemDonationLocation::factory()->create([
            'item_donation_id' => self::$itemDonations['scheduled']->id,
            'location_id' => self::$dropOffLocations['jakarta'],
            'allocated_quantity' => 50,
            'status' => ItemDonationStatus::SCHEDULED,
        ]);

        ItemDonationLocation::factory()->create([
            'item_donation_id' => self::$itemDonations['waiting_delivery']->id,
            'location_id' => self::$dropOffLocations['bandung'],
            'allocated_quantity' => 25,
            'status' => ItemDonationStatus::WAITING_DELIVERY,
        ]);

        ItemDonationLocation::factory()->create([
            'item_donation_id' => self::$itemDonations['received']->id,
            'location_id' => self::$dropOffLocations['jakarta'],
            'allocated_quantity' => 25,
            'status' => ItemDonationStatus::RECEIVED,
            'received_at' => now()->subDays(2),
            'received_by' => $fundraisers[0]->id,
        ]);

        ItemDonationLocation::factory()->create([
            'item_donation_id' => self::$itemDonations['received']->id,
            'location_id' => self::$dropOffLocations['bandung'],
            'allocated_quantity' => 15,
            'status' => ItemDonationStatus::RECEIVED,
            'received_at' => now()->subDay(),
            'received_by' => $fundraisers[0]->id,
        ]);

        ItemDonationLocation::factory()->create([
            'item_donation_id' => self::$itemDonations['in_distribution']->id,
            'location_id' => self::$dropOffLocations['jakarta'],
            'allocated_quantity' => 150,
            'status' => ItemDonationStatus::InDistribution,
            'received_at' => now()->subDays(4),
            'received_by' => $fundraisers[0]->id,
        ]);

        ItemDonationLocation::factory()->create([
            'item_donation_id' => self::$itemDonations['distributed']->id,
            'location_id' => self::$dropOffLocations['surabaya'],
            'allocated_quantity' => 45,
            'status' => ItemDonationStatus::Distributed,
            'received_at' => now()->subDays(6),
            'received_by' => $fundraisers[2]->id,
        ]);

        ItemDonationLocation::factory()->create([
            'item_donation_id' => self::$itemDonations['cancelled']->id,
            'location_id' => self::$dropOffLocations['surabaya'],
            'allocated_quantity' => 10,
            'status' => ItemDonationStatus::CANCELLED,
        ]);

        $requirements['rice']->update(['collected_quantity' => 150]);
        $requirements['blanket']->update(['collected_quantity' => 40]);
        $requirements['stationery']->update(['collected_quantity' => 45]);
        $activeItem->update(['donor_count' => 1]);

        ItemClaim::factory()->create([
            'item_donation_id' => self::$itemDonations['received']->id,
            'user_id' => $fundraisers[0]->id,
            'location_id' => self::$dropOffLocations['jakarta'],
            'quantity_claimed' => 10,
            'claim_date' => now(),
            'status' => ItemClaimStatus::PENDING_APPROVAL,
        ]);

        ItemClaim::factory()
            ->approved()
            ->create([
                'item_donation_id' => self::$itemDonations['received']->id,
                'user_id' => $fundraisers[1]->id,
                'location_id' => self::$dropOffLocations['bandung'],
                'quantity_claimed' => 5,
                'claim_date' => now()->subDay(),
            ]);

        ItemClaim::factory()
            ->pickedUp()
            ->create([
                'item_donation_id' => self::$itemDonations['distributed']->id,
                'user_id' => $fundraisers[2]->id,
                'location_id' => self::$dropOffLocations['surabaya'],
                'quantity_claimed' => 20,
                'claim_date' => now()->subDays(3),
            ]);

        ItemClaim::factory()
            ->rejected()
            ->create([
                'item_donation_id' => self::$itemDonations['in_distribution']->id,
                'user_id' => $fundraisers[1]->id,
                'location_id' => self::$dropOffLocations['jakarta'],
                'quantity_claimed' => 80,
                'claim_date' => now()->subDays(2),
            ]);
    }

    /**
     * @param  list<User>  $fundraisers
     */
    private function seedWithdrawalsAndReports(array $fundraisers): void
    {
        $activeBoth = self::$campaigns['active_both'];
        $activeMoney = self::$campaigns['active_money'];
        $completedCampaign = self::$campaigns['completed'];

        self::$withdrawals['disbursed'] = Withdrawal::factory()
            ->disbursed()
            ->create([
                'campaign_id' => $activeBoth->id,
                'user_id' => $activeBoth->user_id,
                'amount' => 5000000,
                'bank_account_name' => $fundraisers[0]->name,
            ]);

        self::$withdrawals['disbursed_stage_2'] = Withdrawal::factory()
            ->disbursed()
            ->create([
                'campaign_id' => $activeBoth->id,
                'user_id' => $activeBoth->user_id,
                'amount' => 3500000,
                'bank_account_name' => $fundraisers[0]->name,
                'purpose_note' => 'Pencairan tahap 2 untuk pengadaan obat-obatan dan selimut posko.',
                'processed_at' => now()->subDays(2),
                'reviewed_at' => now()->subDays(2)->subHours(3),
            ]);

        self::$withdrawals['pending'] = Withdrawal::factory()
            ->state(['status' => WithdrawalStatus::Pending])
            ->create([
                'campaign_id' => $completedCampaign->id,
                'user_id' => $completedCampaign->user_id,
                'amount' => 14500000,
                'bank_account_name' => $fundraisers[0]->name,
                'purpose_note' => 'Pencairan hampir seluruh saldo untuk penutupan program susu balita.',
            ]);

        self::$withdrawals['rejected'] = Withdrawal::factory()
            ->rejected()
            ->create([
                'campaign_id' => $activeMoney->id,
                'user_id' => $activeMoney->user_id,
                'amount' => 1000000,
                'bank_account_name' => $fundraisers[1]->name,
                'admin_notes' => 'Laporan penggunaan dana belum dilampirkan.',
            ]);

        UsageReport::factory()->create([
            'campaign_id' => $activeBoth->id,
            'withdrawal_id' => self::$withdrawals['disbursed']->id,
            'report_type' => UsageReportType::MONEY,
            'title' => 'Penyaluran Paket Sembako Wilayah Demak Timur',
            'description' => 'Penyaluran 100 paket sembako dan air bersih untuk warga terdampak banjir.',
            'amount_used' => 4800000,
            'items_distributed' => 100,
            'receipt_image_url' => 'https://images.unsplash.com/photo-1554224154-26032ffc0d07?auto=format&fit=crop&w=800&q=80',
            'reported_at' => now()->subDays(5),
        ]);

        UsageReport::factory()->create([
            'campaign_id' => $activeBoth->id,
            'withdrawal_id' => self::$withdrawals['disbursed_stage_2']->id,
            'report_type' => UsageReportType::MONEY,
            'title' => 'Pengadaan Obat-obatan & Perlengkapan Posko',
            'description' => 'Pembelian vitamin, obat demam anak, dan selimut tambahan di posko utama.',
            'amount_used' => 3500000,
            'items_distributed' => 75,
            'receipt_image_url' => 'https://images.unsplash.com/photo-1554224155-8d04cb21cd6c?auto=format&fit=crop&w=800&q=80',
            'reported_at' => now()->subDay(),
        ]);

        UsageReport::factory()->create([
            'campaign_id' => $activeBoth->id,
            'withdrawal_id' => null,
            'report_type' => UsageReportType::ITEM,
            'title' => 'Distribusi Beras & Selimut dari Donatur Barang',
            'description' => 'Penyaluran 150 kg beras dan 40 selimut kepada keluarga pengungsi di Demak.',
            'amount_used' => null,
            'items_distributed' => 190,
            'receipt_image_url' => 'https://images.unsplash.com/photo-1554224155-8d04cb21cd6c?auto=format&fit=crop&w=800&q=80',
            'reported_at' => now()->subDays(2),
        ]);

        UsageReport::factory()->create([
            'campaign_id' => self::$campaigns['active_item']->id,
            'withdrawal_id' => null,
            'report_type' => UsageReportType::ITEM,
            'title' => 'Penyerahan 45 Paket Alat Tulis ke Panti Asuhan Harapan',
            'description' => 'Seluruh paket alat tulis telah dibagikan kepada siswa SD dan SMP.',
            'amount_used' => null,
            'items_distributed' => 45,
            'receipt_image_url' => 'https://images.unsplash.com/photo-1554224154-26032ffc0d07?auto=format&fit=crop&w=800&q=80',
            'reported_at' => now()->subDays(3),
        ]);
    }

    /**
     * @param  list<User>  $fundraisers
     * @param  list<User>  $donors
     */
    private function seedEngagementAndNotifications(array $fundraisers, array $donors): void
    {
        $activeBoth = self::$campaigns['active_both'];
        $activeMoney = self::$campaigns['active_money'];
        $activeItem = self::$campaigns['active_item'];

        $comment1 = CampaignComment::create([
            'campaign_id' => $activeBoth->id,
            'user_id' => $donors[0]->id,
            'content' => 'Apakah posko Jakarta menerima pengiriman sembako di akhir pekan?',
        ]);

        CampaignComment::create([
            'campaign_id' => $activeBoth->id,
            'user_id' => $fundraisers[0]->id,
            'parent_id' => $comment1->id,
            'content' => 'Betul Kak, posko Jakarta buka setiap hari pukul 08.00–17.00 WIB termasuk Sabtu dan Minggu.',
        ]);

        $comment2 = CampaignComment::create([
            'campaign_id' => $activeMoney->id,
            'user_id' => $donors[3]->id,
            'content' => 'Desa mana saja yang menjadi prioritas klinik keliling bulan ini?',
        ]);

        CampaignComment::create([
            'campaign_id' => $activeMoney->id,
            'user_id' => $fundraisers[1]->id,
            'parent_id' => $comment2->id,
            'content' => 'Bulan ini kami fokus di 4 desa wilayah Garut Selatan dan Cianjur Selatan.',
        ]);

        $deletedComment = CampaignComment::create([
            'campaign_id' => $activeBoth->id,
            'user_id' => $donors[4]->id,
            'content' => 'Komentar ini dihapus oleh pengguna.',
        ]);
        $deletedComment->delete();

        $convUnread = Conversation::create([
            'campaign_id' => $activeBoth->id,
            'donor_id' => $donors[0]->id,
            'fundraiser_id' => $fundraisers[0]->id,
            'donor_favorite_at' => now()->subHours(5),
            'last_message_at' => now()->subMinutes(15),
        ]);

        Message::create([
            'conversation_id' => $convUnread->id,
            'sender_id' => $donors[0]->id,
            'content' => 'Halo Kak, saya berencana mengantar 50 kg beras besok pagi ke Posko Salemba.',
            'read_at' => now()->subMinutes(25),
        ]);

        Message::create([
            'conversation_id' => $convUnread->id,
            'sender_id' => $fundraisers[0]->id,
            'content' => 'Baik Kak Andi, tim kami siap menerima. Silakan kabari jika sudah mendekati lokasi ya.',
            'read_at' => null,
        ]);

        $convReplied = Conversation::create([
            'campaign_id' => $activeMoney->id,
            'donor_id' => $donors[3]->id,
            'fundraiser_id' => $fundraisers[1]->id,
            'fundraiser_favorite_at' => now()->subDay(),
            'last_message_at' => now()->subHours(4),
        ]);

        Message::create([
            'conversation_id' => $convReplied->id,
            'sender_id' => $donors[3]->id,
            'content' => 'Apakah ada dokumentasi jadwal pemeriksaan klinik keliling?',
            'read_at' => now()->subHours(5),
        ]);

        Message::create([
            'conversation_id' => $convReplied->id,
            'sender_id' => $fundraisers[1]->id,
            'content' => 'Sudah kami unggah di tab Laporan Penyaluran ya Kak.',
            'read_at' => now()->subHours(4),
        ]);

        $convArchived = Conversation::create([
            'campaign_id' => $activeItem->id,
            'donor_id' => $donors[4]->id,
            'fundraiser_id' => $fundraisers[2]->id,
            'donor_archived_at' => now()->subDay(),
            'last_message_at' => now()->subDays(2),
        ]);

        Message::create([
            'conversation_id' => $convArchived->id,
            'sender_id' => $donors[4]->id,
            'content' => 'Terima kasih paket alat tulis sudah diterima oleh adik-adik panti.',
            'read_at' => now()->subDays(2),
        ]);

        Notification::factory()->count(2)->create(['user_id' => self::$admin->id]);
        Notification::factory()->count(3)->create(['user_id' => $fundraisers[0]->id]);
        Notification::factory()->count(2)->create(['user_id' => $donors[0]->id]);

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
            'user_id' => self::$admin->id,
            'title' => 'Pengajuan kampanye baru',
            'message' => 'Terdapat kampanye yang menunggu verifikasi admin.',
            'target_role' => 'admin',
            'read_at' => null,
        ]);

        $broadcastAll = Notification::create([
            'user_id' => null,
            'target_role' => 'all',
            'title' => 'Pemeliharaan Sistem Terjadwal',
            'message' => 'Platform DonDu akan melakukan pembaruan sistem singkat pada pukul 01.00 WIB.',
            'read_at' => null,
        ]);

        $broadcastUser = Notification::create([
            'user_id' => null,
            'target_role' => 'user',
            'title' => 'Program Donasi Akhir Tahun',
            'message' => 'Mari bantu lebih banyak penerima manfaat melalui kampanye terverifikasi DonDu.',
            'read_at' => null,
        ]);

        NotificationRead::create([
            'notification_id' => $broadcastAll->id,
            'user_id' => $donors[0]->id,
            'read_at' => now()->subHours(3),
        ]);

        NotificationRead::create([
            'notification_id' => $broadcastUser->id,
            'user_id' => $fundraisers[0]->id,
            'read_at' => now()->subHours(2),
        ]);

        $donors[0]->bookmarks()->create(['campaign_id' => $activeBoth->id]);
        $donors[0]->bookmarks()->create(['campaign_id' => $activeMoney->id]);
        $donors[1]->bookmarks()->create(['campaign_id' => $activeBoth->id]);
        $donors[3]->bookmarks()->create(['campaign_id' => self::$campaigns['active_urgent']->id]);
    }

<<<<<<< Updated upstream
    /**
     * @param  array{
     *     approved: list<FundraiserApplication>,
     *     revision: FundraiserApplication,
     *     rejected: FundraiserApplication
     * }  $applications
     */
    private function seedAuditLogs(array $applications, User $inactiveUser): void
    {
        AuditLog::create([
            'user_id' => self::$admin->id,
            'action' => 'approve_fundraiser',
            'auditable_type' => FundraiserApplication::class,
            'auditable_id' => $applications['approved'][0]->id,
            'old_values' => ['status' => FundraiserStatus::PENDING_VERIFICATION->value],
            'new_values' => ['status' => FundraiserStatus::APPROVED->value],
            'notes' => 'Verifikasi KTP dan swafoto dinyatakan valid.',
            'created_at' => now()->subDays(20),
        ]);

        AuditLog::create([
            'user_id' => self::$admin->id,
            'action' => 'request_revision_fundraiser',
            'auditable_type' => FundraiserApplication::class,
            'auditable_id' => $applications['revision']->id,
            'old_values' => ['status' => FundraiserStatus::PENDING_VERIFICATION->value],
            'new_values' => ['status' => FundraiserStatus::REVISION_NEEDED->value],
            'notes' => 'Foto KTP buram, harap upload ulang.',
            'created_at' => now()->subDays(2),
        ]);

        AuditLog::create([
            'user_id' => self::$admin->id,
            'action' => 'reject_fundraiser',
            'auditable_type' => FundraiserApplication::class,
            'auditable_id' => $applications['rejected']->id,
            'old_values' => ['status' => FundraiserStatus::PENDING_VERIFICATION->value],
            'new_values' => ['status' => FundraiserStatus::REJECTED->value],
            'notes' => 'NIK tidak sesuai dengan identitas.',
            'created_at' => now()->subDays(5),
        ]);

        AuditLog::create([
            'user_id' => self::$admin->id,
            'action' => 'approve_campaign',
            'auditable_type' => Campaign::class,
            'auditable_id' => self::$campaigns['active_both']->id,
            'old_values' => ['status' => CampaignStatus::PENDING_VERIFICATION->value],
            'new_values' => ['status' => CampaignStatus::ACTIVE->value],
            'notes' => 'Kampanye bencana memenuhi syarat dan dokumen lengkap.',
            'created_at' => now()->subDays(25),
        ]);

        AuditLog::create([
            'user_id' => self::$admin->id,
            'action' => 'disburse_withdrawal',
            'auditable_type' => Withdrawal::class,
            'auditable_id' => self::$withdrawals['disbursed']->id,
            'old_values' => ['status' => WithdrawalStatus::PENDING->value],
            'new_values' => ['status' => WithdrawalStatus::DISBURSED->value],
            'notes' => 'Dana dicairkan ke rekening resmi Yayasan Peduli Nusantara.',
            'created_at' => now()->subDays(6),
        ]);

        AuditLog::create([
            'user_id' => self::$admin->id,
            'action' => 'deactivate_user',
            'auditable_type' => User::class,
            'auditable_id' => $inactiveUser->id,
            'old_values' => ['account_status' => AccountStatus::ACTIVE->value],
            'new_values' => ['account_status' => AccountStatus::INACTIVE->value],
            'notes' => 'Akun dinonaktifkan untuk keperluan uji coba middleware account.active.',
            'created_at' => now()->subDays(10),
        ]);
=======
        // ── FAQs ─────────────────────────────────────────────────────────────────
        $this->call(FaqSeeder::class);

        $this->command->info('✓ Database seeded successfully.');
>>>>>>> Stashed changes
    }
}
