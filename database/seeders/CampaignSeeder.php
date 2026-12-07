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
            ->create([
                'donation_type' => DonationType::BOTH,
                'title' => 'Bantu Korban Banjir Bandang Demak & Sekitarnya',
                'poster_url' => 'https://images.unsplash.com/photo-1593113598332-cd288d649433?auto=format&fit=crop&w=1200&q=80',
                'target_amount' => 75000000,
                'collected_amount' => 32500000,
                'donor_count' => 148,
            ]);

        self::$campaigns['active_money'] = Campaign::factory()
            ->active()
            ->create([
                'donation_type' => DonationType::MONEY,
                'title' => 'Pengadaan Alat Kesehatan & Klinik Keliling Desa Terpencil',
                'poster_url' => 'https://images.unsplash.com/photo-1576091160550-2173dba999ef?auto=format&fit=crop&w=1200&q=80',
                'target_amount' => 100000000,
                'collected_amount' => 54000000,
                'donor_count' => 215,
            ]);

        self::$campaigns['active_item'] = Campaign::factory()
            ->active()
            ->create([
                'donation_type' => DonationType::ITEM,
                'title' => 'Donasi Buku & Perlengkapan Sekolah Anak Panti Asuhan Harapan',
                'poster_url' => 'https://images.unsplash.com/photo-1488521787991-ed7bbaae773c?auto=format&fit=crop&w=1200&q=80',
                'target_amount' => 0,
                'collected_amount' => 0,
                'donor_count' => 42,
            ]);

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
