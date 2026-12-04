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
        CampaignCategory::factory()->count(5)->create();
        ItemCategory::factory()->count(6)->create();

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
            ->state(['donation_type' => DonationType::BOTH])
            ->create();

        self::$campaigns['active_money'] = Campaign::factory()
            ->active()
            ->state(['donation_type' => DonationType::MONEY])
            ->create();

        self::$campaigns['active_item'] = Campaign::factory()
            ->active()
            ->state(['donation_type' => DonationType::ITEM])
            ->create();

        self::$campaigns['draft'] = Campaign::factory()->draft()->create();
        self::$campaigns['pending_verification'] = Campaign::factory()->pendingVerification()->create();
        self::$campaigns['revision_needed'] = Campaign::factory()->revisionNeeded()->create(['admin_notes' => 'Deskripsi kurang lengkap, lengkapi tujuan donasi.']);
        self::$campaigns['completed'] = Campaign::factory()->completed()->create();
        self::$campaigns['rejected'] = Campaign::factory()->rejected()->create(['admin_notes' => 'Kampanye melanggar ketentuan platform.']);

        // ── Item requirements ────────────────────────────────────────────────────
        CampaignItemRequirement::factory()
            ->count(3)
            ->state(['campaign_id' => self::$campaigns['active_both']->id])
            ->create();

        CampaignItemRequirement::factory()
            ->count(2)
            ->state(['campaign_id' => self::$campaigns['active_item']->id])
            ->create();

        // ── Campaign drop-off locations ──────────────────────────────────────────
        $activeBothId = self::$campaigns['active_both']->id;
        $activeItemId = self::$campaigns['active_item']->id;

        self::$dropOffLocations['jakarta'] = Location::factory()->create([
            'campaign_id' => $activeBothId,
            'name' => 'Posko utama Jakarta',
        ]);

        self::$dropOffLocations['bandung'] = Location::factory()->create([
            'campaign_id' => $activeBothId,
            'name' => 'Posko cabang Bandung',
        ]);

        self::$dropOffLocations['surabaya'] = Location::factory()->create([
            'campaign_id' => $activeItemId,
            'name' => 'Posko Surabaya',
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
            'status' => ItemDonationStatus::SCHEDULED,
        ]);

        self::$itemDonations['waiting_delivery'] = ItemDonation::factory()->create([
            'user_id' => $donors[1]->id,
            'campaign_id' => $activeBoth->id,
            'status' => ItemDonationStatus::WAITING_DELIVERY,
        ]);

        self::$itemDonations['received'] = ItemDonation::factory()->create([
            'user_id' => $donors[2]->id,
            'campaign_id' => $activeBoth->id,
            'status' => ItemDonationStatus::RECEIVED,
        ]);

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
            ->state(['status' => WithdrawalStatus::PENDING])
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
            'description' => 'Penyaluran sembako untuk 50 KK di wilayah Jakarta Timur.',
            'amount_used' => 4500000,
            'receipt_image_url' => fake()->imageUrl(),
        ]);

        UsageReport::factory()->create([
            'campaign_id' => $activeBoth->id,
            'report_type' => UsageReportType::ITEM,
            'description' => 'Penerimaan 200 kg beras dan 50 box ATK dari donatur.',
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
