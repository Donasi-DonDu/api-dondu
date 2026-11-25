<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\FundraiserApplication;
use App\Models\ItemDonation;
use App\Models\MoneyDonation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_access_dashboard(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/admin/dashboard');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'total_users',
                    'verified_fundraisers',
                    'active_campaigns',
                    'total_money_collected',
                    'total_items_donated',
                    'verification_queue' => [
                        'pending_campaigns',
                        'pending_fundraiser_applications',
                    ],
                ],
            ]);
    }

    public function test_non_admin_cannot_access_dashboard(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        Sanctum::actingAs($user, ['*']);

        $response = $this->getJson('/api/admin/dashboard');

        $response->assertForbidden();
    }

    public function test_unauthenticated_cannot_access_dashboard(): void
    {
        $response = $this->getJson('/api/admin/dashboard');

        $response->assertUnauthorized();
    }

    public function test_dashboard_returns_correct_metrics(): void
    {
        // Create admin and authenticate
        $admin = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($admin, ['*']);

        // Create test data
        User::factory()->count(3)->create(['role' => 'user']);
        User::factory()->create(['role' => 'user', 'fundraiser_status' => 'approved']);
        User::factory()->create(['role' => 'user', 'fundraiser_status' => 'menunggu_verifikasi']);
        FundraiserApplication::factory()->create(['status' => 'approved']);
        FundraiserApplication::factory()->create(['status' => 'approved']);
        FundraiserApplication::factory()->create(['status' => 'menunggu_verifikasi']);

        Campaign::factory()->create(['status' => 'aktif']);
        Campaign::factory()->create(['status' => 'aktif']);
        Campaign::factory()->create(['status' => 'menunggu_verifikasi']);
        Campaign::factory()->create(['status' => 'ditolak']);

        MoneyDonation::factory()->create(['payment_status' => 'paid', 'amount' => 100000]);
        MoneyDonation::factory()->create(['payment_status' => 'paid', 'amount' => 200000]);
        MoneyDonation::factory()->create(['payment_status' => 'pending', 'amount' => 50000]);

        ItemDonation::factory()->create(['total_quantity' => 5]);
        ItemDonation::factory()->create(['total_quantity' => 10]);

        // Compute expected values dynamically from the database after factory creation
        $expectedUsers = User::count();
        $expectedVerifiedFundraisers = FundraiserApplication::where('status', 'approved')->count()
            + User::where('fundraiser_status', 'approved')->count();
        $expectedActiveCampaigns = Campaign::where('status', 'aktif')->count();
        $expectedMoney = MoneyDonation::where('payment_status', 'paid')->sum('amount');
        $expectedItems = ItemDonation::sum('total_quantity');
        $expectedPendingCampaigns = Campaign::where('status', 'menunggu_verifikasi')->count();
        $expectedPendingFundraisers = FundraiserApplication::where('status', 'menunggu_verifikasi')->count();

        $response = $this->getJson('/api/admin/dashboard');

        $response->assertOk()
            ->assertJson([
                'data' => [
                    'total_users' => $expectedUsers,
                    'verified_fundraisers' => $expectedVerifiedFundraisers,
                    'active_campaigns' => $expectedActiveCampaigns,
                    'total_money_collected' => (float) $expectedMoney,
                    'total_items_donated' => $expectedItems,
                    'verification_queue' => [
                        'pending_campaigns' => $expectedPendingCampaigns,
                        'pending_fundraiser_applications' => $expectedPendingFundraisers,
                    ],
                ],
            ]);
    }
}