<?php

namespace Tests\Feature;

use App\Enums\DonationType;
use App\Enums\ItemCondition;
use App\Enums\ItemDonationStatus;
use App\Helpers\UploadType;
use App\Models\Campaign;
use App\Models\CampaignItemRequirement;
use App\Models\ItemCategory;
use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ItemDonationTest extends TestCase
{
    use RefreshDatabase;

    public function test_donor_can_create_item_donation_atomically_and_rejects_invalid_inputs(): void
    {
        Storage::fake('public');

        $fundraiser = User::factory()->fundraiser()->create();
        $donor = User::factory()->create();
        $category = ItemCategory::factory()->create();
        $campaign = Campaign::factory()->active()->create([
            'user_id' => $fundraiser->id,
            'donation_type' => DonationType::ITEM,
        ]);
        $draftCampaign = Campaign::factory()->create([
            'user_id' => $fundraiser->id,
            'donation_type' => DonationType::ITEM,
        ]);
        $moneyOnlyCampaign = Campaign::factory()->active()->create([
            'user_id' => $fundraiser->id,
            'donation_type' => DonationType::MONEY,
        ]);

        $campaignLocation = Location::factory()->create();
        $otherLocation = Location::factory()->create();
        $campaign->locations()->attach($campaignLocation->id);

        $requirement = CampaignItemRequirement::factory()->create([
            'campaign_id' => $campaign->id,
            'item_category_id' => $category->id,
            'item_name' => 'Selimut Tebal',
            'unit' => 'pcs',
            'accepted_conditions' => [ItemCondition::New->value, ItemCondition::Sealed->value],
            'target_quantity' => 10,
            'collected_quantity' => 2,
        ]);
        $draftRequirement = CampaignItemRequirement::factory()->create([
            'campaign_id' => $draftCampaign->id,
            'item_category_id' => $category->id,
            'accepted_conditions' => [ItemCondition::New->value],
            'target_quantity' => 10,
        ]);
        $moneyRequirement = CampaignItemRequirement::factory()->create([
            'campaign_id' => $moneyOnlyCampaign->id,
            'item_category_id' => $category->id,
            'accepted_conditions' => [ItemCondition::New->value],
            'target_quantity' => 10,
        ]);

        $imagePath = UploadType::ItemImage->directory()."/{$donor->id}/selimut.jpg";
        Storage::disk('public')->put($imagePath, 'fake-image-content');

        Sanctum::actingAs($donor);

        // Non-active campaign rejected (422)
        $this->postJson('/api/item-donations', [
            'requirement_id' => $draftRequirement->id,
            'quantity' => 1,
            'condition' => ItemCondition::New->value,
            'location_id' => $campaignLocation->id,
        ])->assertUnprocessable()
            ->assertJsonStructure(['meta' => ['errors' => ['requirement_id']]]);

        // Money-only campaign rejected (422)
        $this->postJson('/api/item-donations', [
            'requirement_id' => $moneyRequirement->id,
            'quantity' => 1,
            'condition' => ItemCondition::New->value,
            'location_id' => $campaignLocation->id,
        ])->assertUnprocessable()
            ->assertJsonStructure(['meta' => ['errors' => ['requirement_id']]]);

        // Unaccepted condition rejected (422)
        $this->postJson('/api/item-donations', [
            'requirement_id' => $requirement->id,
            'quantity' => 2,
            'condition' => ItemCondition::GoodUsed->value,
            'location_id' => $campaignLocation->id,
        ])->assertUnprocessable()
            ->assertJsonStructure(['meta' => ['errors' => ['condition']]]);

        // Location not belonging to campaign rejected (422)
        $this->postJson('/api/item-donations', [
            'requirement_id' => $requirement->id,
            'quantity' => 2,
            'condition' => ItemCondition::New->value,
            'location_id' => $otherLocation->id,
        ])->assertUnprocessable()
            ->assertJsonStructure(['meta' => ['errors' => ['location_id']]]);

        // Quantity exceeding remaining (10 - 2 = 8) rejected (422)
        $this->postJson('/api/item-donations', [
            'requirement_id' => $requirement->id,
            'quantity' => 9,
            'condition' => ItemCondition::New->value,
            'location_id' => $campaignLocation->id,
        ])->assertUnprocessable()
            ->assertJsonStructure(['meta' => ['errors' => ['quantity']]]);

        // Valid creation (201)
        $response = $this->postJson('/api/item-donations', [
            'requirement_id' => $requirement->id,
            'quantity' => 5,
            'condition' => ItemCondition::New->value,
            'image_path' => $imagePath,
            'metadata' => ['size' => 'L', 'color' => 'blue'],
            'expired_at' => now()->addMonths(6)->toDateString(),
            'notes' => 'Dikemas dalam kardus rapi',
            'location_id' => $campaignLocation->id,
            'dropoff_schedule' => now()->addDays(2)->toISOString(),
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.campaign_id', $campaign->id)
            ->assertJsonPath('data.requirement_id', $requirement->id)
            ->assertJsonPath('data.item_name', 'Selimut Tebal')
            ->assertJsonPath('data.unit', 'pcs')
            ->assertJsonPath('data.total_quantity', 5)
            ->assertJsonPath('data.condition', ItemCondition::New->value)
            ->assertJsonPath('data.notes', 'Dikemas dalam kardus rapi')
            ->assertJsonPath('data.status', ItemDonationStatus::SCHEDULED->value)
            ->assertJsonPath('data.allocation.status', ItemDonationStatus::WAITING_DELIVERY->value)
            ->assertJsonPath('data.allocation.allocated_quantity', 5)
            ->assertJsonPath('data.allocation.location.id', $campaignLocation->id)
            ->assertJsonCount(1, 'data.images');

        $donationCode = $response->json('data.donation_code');
        $this->assertMatchesRegularExpression('/^DND-\d{2}-\d{6}$/', $donationCode);

        $this->assertDatabaseHas('item_donations', [
            'donation_code' => $donationCode,
            'user_id' => $donor->id,
            'campaign_id' => $campaign->id,
            'requirement_id' => $requirement->id,
            'total_quantity' => 5,
            'status' => ItemDonationStatus::SCHEDULED->value,
        ]);

        $this->assertDatabaseHas('item_donation_locations', [
            'item_donation_id' => $response->json('data.id'),
            'location_id' => $campaignLocation->id,
            'allocated_quantity' => 5,
            'status' => ItemDonationStatus::WAITING_DELIVERY->value,
        ]);

        $this->assertDatabaseHas('item_images', [
            'item_donation_id' => $response->json('data.id'),
            'image_url' => $imagePath,
            'is_primary' => true,
        ]);

        // Next donation exceeding remaining (8 - 5 = 3 remaining) is rejected (422)
        $this->postJson('/api/item-donations', [
            'requirement_id' => $requirement->id,
            'quantity' => 4,
            'condition' => ItemCondition::New->value,
            'location_id' => $campaignLocation->id,
        ])->assertUnprocessable()
            ->assertJsonStructure(['meta' => ['errors' => ['quantity']]]);
    }

    public function test_donor_history_detail_authorization_and_cancellation(): void
    {
        $fundraiser = User::factory()->fundraiser()->create();
        $donor = User::factory()->create();
        $otherUser = User::factory()->create();
        $campaign = Campaign::factory()->active()->create([
            'user_id' => $fundraiser->id,
            'donation_type' => DonationType::BOTH,
        ]);
        $location = Location::factory()->create();
        $campaign->locations()->attach($location->id);
        $requirement = CampaignItemRequirement::factory()->create([
            'campaign_id' => $campaign->id,
            'accepted_conditions' => [ItemCondition::New->value],
            'target_quantity' => 20,
        ]);

        Sanctum::actingAs($donor);

        $created = $this->postJson('/api/item-donations', [
            'requirement_id' => $requirement->id,
            'quantity' => 3,
            'condition' => ItemCondition::New->value,
            'location_id' => $location->id,
        ])->assertCreated();

        $donationId = $created->json('data.id');

        // History
        $this->getJson('/api/item-donations/history')
            ->assertOk()
            ->assertJsonPath('meta.pagination.total', 1)
            ->assertJsonPath('data.0.id', $donationId);

        // Detail allowed for owner & campaign fundraiser, forbidden for other user
        $this->getJson("/api/item-donations/{$donationId}")
            ->assertOk()
            ->assertJsonPath('data.id', $donationId);

        Sanctum::actingAs($fundraiser);
        $this->getJson("/api/item-donations/{$donationId}")->assertOk();

        Sanctum::actingAs($otherUser);
        $this->getJson("/api/item-donations/{$donationId}")->assertForbidden();

        // Cancel by owner succeeds while waiting_delivery/scheduled
        Sanctum::actingAs($donor);
        $this->patchJson("/api/item-donations/{$donationId}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', ItemDonationStatus::CANCELLED->value)
            ->assertJsonPath('data.allocation.status', ItemDonationStatus::CANCELLED->value);

        // Cancelling again fails with 422
        $this->patchJson("/api/item-donations/{$donationId}/cancel")
            ->assertUnprocessable()
            ->assertJsonStructure(['meta' => ['errors' => ['status']]]);
    }

    public function test_fundraiser_monitoring_receive_anti_double_count_and_sequential_status_transitions(): void
    {
        $fundraiser = User::factory()->fundraiser()->create();
        $otherFundraiser = User::factory()->fundraiser()->create();
        $donor = User::factory()->create(['name' => 'Budi Santoso']);
        $campaign = Campaign::factory()->active()->create([
            'user_id' => $fundraiser->id,
            'donation_type' => DonationType::ITEM,
            'donor_count' => 0,
        ]);
        $location = Location::factory()->create(['name' => 'Posko Utama']);
        $campaign->locations()->attach($location->id);

        $requirement = CampaignItemRequirement::factory()->create([
            'campaign_id' => $campaign->id,
            'item_name' => 'Beras',
            'unit' => 'kg',
            'accepted_conditions' => [ItemCondition::Sealed->value],
            'target_quantity' => 50,
            'collected_quantity' => 0,
        ]);

        Sanctum::actingAs($donor);
        $created = $this->postJson('/api/item-donations', [
            'requirement_id' => $requirement->id,
            'quantity' => 10,
            'condition' => ItemCondition::Sealed->value,
            'location_id' => $location->id,
        ])->assertCreated();

        $donationId = $created->json('data.id');
        $donationCode = $created->json('data.donation_code');
        $allocationId = $created->json('data.allocation.id');

        // Other fundraiser gets 403 on monitoring & receive
        Sanctum::actingAs($otherFundraiser);
        $this->getJson("/api/fundraiser/campaigns/{$campaign->id}/donations")->assertForbidden();
        $this->putJson("/api/fundraiser/item-allocations/{$allocationId}/receive")->assertForbidden();

        // Owner fundraiser monitors with code & status filter
        Sanctum::actingAs($fundraiser);
        $this->getJson("/api/fundraiser/campaigns/{$campaign->id}/donations?code={$donationCode}&status=waiting_delivery")
            ->assertOk()
            ->assertJsonPath('data.item_progress.0.id', $requirement->id)
            ->assertJsonPath('data.item_progress.0.target_quantity', 50)
            ->assertJsonPath('data.item_progress.0.collected_quantity', 0)
            ->assertJsonCount(1, 'data.item_donations')
            ->assertJsonPath('data.item_donations.0.allocation_id', $allocationId)
            ->assertJsonPath('data.item_donations.0.donation_code', $donationCode)
            ->assertJsonPath('data.item_donations.0.donor_name', 'Budi Santoso')
            ->assertJsonPath('data.item_donations.0.location_name', 'Posko Utama');

        // Receive item allocation
        $this->putJson("/api/fundraiser/item-allocations/{$allocationId}/receive")
            ->assertOk()
            ->assertJsonPath('data.status', ItemDonationStatus::RECEIVED->value)
            ->assertJsonPath('data.received_by', $fundraiser->id);

        $requirement->refresh();
        $campaign->refresh();
        $this->assertSame(10, $requirement->collected_quantity);
        $this->assertSame(1, $campaign->donor_count);

        // Double-receive rejected (422)
        $this->putJson("/api/fundraiser/item-allocations/{$allocationId}/receive")
            ->assertUnprocessable()
            ->assertJsonStructure(['meta' => ['errors' => ['status']]]);

        // Donor cannot cancel after received (422)
        Sanctum::actingAs($donor);
        $this->patchJson("/api/item-donations/{$donationId}/cancel")
            ->assertUnprocessable();

        // Skipping stage received -> distributed rejected (422)
        Sanctum::actingAs($fundraiser);
        $this->putJson("/api/fundraiser/item-allocations/{$allocationId}/status", [
            'status' => ItemDonationStatus::Distributed->value,
        ])->assertUnprocessable()
            ->assertJsonStructure(['meta' => ['errors' => ['status']]]);

        // Sequential: received -> in_distribution -> distributed
        $this->putJson("/api/fundraiser/item-allocations/{$allocationId}/status", [
            'status' => ItemDonationStatus::InDistribution->value,
        ])->assertOk()
            ->assertJsonPath('data.status', ItemDonationStatus::InDistribution->value);

        $this->putJson("/api/fundraiser/item-allocations/{$allocationId}/status", [
            'status' => ItemDonationStatus::Distributed->value,
        ])->assertOk()
            ->assertJsonPath('data.status', ItemDonationStatus::Distributed->value);

        // Public campaign detail includes recent_donations feed
        $this->getJson("/api/campaigns/{$campaign->id}")
            ->assertOk()
            ->assertJsonPath('data.recent_donations.0.type', 'item')
            ->assertJsonPath('data.recent_donations.0.donor_name', 'Budi Santoso')
            ->assertJsonPath('data.recent_donations.0.quantity', 10)
            ->assertJsonPath('data.recent_donations.0.unit', 'kg')
            ->assertJsonPath('data.recent_donations.0.item_name', 'Beras')
            ->assertJsonPath('data.recent_donations.0.location_name', 'Posko Utama');
    }
}
