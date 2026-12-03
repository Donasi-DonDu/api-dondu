<?php

namespace Database\Seeders;

use App\Enums\DonationType;
use App\Models\Campaign;
use Illuminate\Database\Seeder;

class CampaignSeeder extends Seeder
{
    /** @var array<string, Campaign> Keyed by status name */
    public static array $campaigns = [];

    public function run(): void
    {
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

        self::$campaigns['pending_verification'] = Campaign::factory()
            ->pendingVerification()
            ->create();

        self::$campaigns['revision_needed'] = Campaign::factory()
            ->revisionNeeded()
            ->create(['admin_notes' => 'Deskripsi kurang lengkap, lengkapi tujuan donasi.']);

        self::$campaigns['completed'] = Campaign::factory()->completed()->create();

        self::$campaigns['rejected'] = Campaign::factory()
            ->rejected()
            ->create(['admin_notes' => 'Kampanye melanggar ketentuan platform.']);
    }
}
