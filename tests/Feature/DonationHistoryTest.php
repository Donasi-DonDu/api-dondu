<?php

namespace Tests\Feature;

use App\Enums\ItemDonationStatus;
use App\Enums\MoneyDonationStatus;
use App\Models\Campaign;
use App\Models\CampaignItemRequirement;
use App\Models\ItemCategory;
use App\Models\ItemDonation;
use App\Models\MoneyDonation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DonationHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_user_cannot_access_donation_history(): void
    {
        $this->getJson('/api/donations/history')->assertUnauthorized();
    }

    public function test_user_can_get_combined_donation_history(): void
    {
        $user = User::factory()->create();
        $campaign = Campaign::factory()->active()->create();

        // Create money donation
        MoneyDonation::factory()->create([
            'user_id' => $user->id,
            'campaign_id' => $campaign->id,
            'amount' => 50000,
            'payment_status' => MoneyDonationStatus::Paid->value,
            'created_at' => now()->subDays(2),
        ]);

        // Create item donation
        $itemCategory = ItemCategory::factory()->create();
        $requirement = CampaignItemRequirement::factory()->create([
            'campaign_id' => $campaign->id,
            'item_category_id' => $itemCategory->id,
        ]);
        ItemDonation::factory()->create([
            'user_id' => $user->id,
            'campaign_id' => $campaign->id,
            'requirement_id' => $requirement->id,
            'total_quantity' => 5,
            'status' => ItemDonationStatus::RECEIVED->value,
            'created_at' => now()->subDay(),
        ]);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/donations/history');

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.type', 'item') // Latest first (subDay vs subDays(2))
            ->assertJsonPath('data.1.type', 'money');
    }

    public function test_user_can_filter_donation_history_by_type(): void
    {
        $user = User::factory()->create();
        $campaign = Campaign::factory()->active()->create();

        MoneyDonation::factory()->create([
            'user_id' => $user->id,
            'campaign_id' => $campaign->id,
        ]);

        $itemCategory = ItemCategory::factory()->create();
        $requirement = CampaignItemRequirement::factory()->create(['campaign_id' => $campaign->id, 'item_category_id' => $itemCategory->id]);
        ItemDonation::factory()->create([
            'user_id' => $user->id,
            'campaign_id' => $campaign->id,
            'requirement_id' => $requirement->id,
        ]);

        Sanctum::actingAs($user);

        // Filter by money
        $this->getJson('/api/donations/history?type=money')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.type', 'money');

        // Filter by item
        $this->getJson('/api/donations/history?type=item')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.type', 'item');
    }

    public function test_user_can_filter_donation_history_by_status(): void
    {
        $user = User::factory()->create();
        $campaign = Campaign::factory()->active()->create();

        // Paid money donation
        MoneyDonation::factory()->create([
            'user_id' => $user->id,
            'campaign_id' => $campaign->id,
            'payment_status' => MoneyDonationStatus::Paid->value,
        ]);

        // Pending money donation
        MoneyDonation::factory()->create([
            'user_id' => $user->id,
            'campaign_id' => $campaign->id,
            'payment_status' => MoneyDonationStatus::Pending->value,
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/donations/history?status=paid')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status', MoneyDonationStatus::Paid->value);
    }

    public function test_user_can_search_donation_history_by_reference_code(): void
    {
        $user = User::factory()->create();
        $campaign = Campaign::factory()->active()->create();

        $money = MoneyDonation::factory()->create([
            'user_id' => $user->id,
            'campaign_id' => $campaign->id,
            'transaction_code' => 'SEARCH-ME-123',
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/donations/history?search=SEARCH-ME')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.reference_code', 'SEARCH-ME-123');
    }

    public function test_donation_history_pagination_works(): void
    {
        $user = User::factory()->create();
        $campaign = Campaign::factory()->active()->create();

        MoneyDonation::factory()->count(15)->create([
            'user_id' => $user->id,
            'campaign_id' => $campaign->id,
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/donations/history?per_page=10')
            ->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.pagination.total', 15)
            ->assertJsonPath('meta.pagination.per_page', 10);

        $this->getJson('/api/donations/history?per_page=10&page=2')
            ->assertOk()
            ->assertJsonCount(5, 'data');
    }

    public function test_donation_history_returns_empty_when_no_donations(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/donations/history')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.pagination.total', 0);
    }

    public function test_user_only_sees_their_own_donation_history(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $campaign = Campaign::factory()->active()->create();

        MoneyDonation::factory()->create([
            'user_id' => $user1->id,
            'campaign_id' => $campaign->id,
        ]);

        Sanctum::actingAs($user2);

        $this->getJson('/api/donations/history')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }
}
