<?php

namespace Tests\Feature;

use App\Enums\CampaignStatus;
use App\Enums\DonationType;
use App\Models\Campaign;
use App\Models\CampaignCategory;
use App\Models\CampaignItemRequirement;
use App\Models\ItemCategory;
use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FundraiserCampaignRefactorTest extends TestCase
{
    use DatabaseTransactions;

    public function test_create_and_update_campaign_validation_and_ignores_client_status(): void
    {
        $fundraiser = User::factory()->fundraiser()->create();
        $category = CampaignCategory::create(['name' => 'Sosial', 'slug' => 'sosial-'.uniqid()]);

        Sanctum::actingAs($fundraiser);

        // Money campaign without target_amount fails 422
        $this->postJson('/api/my-campaigns', [
            'category_id' => $category->id,
            'title' => 'Donasi Uang',
            'description' => 'Deskripsi uang',
            'donation_type' => DonationType::MONEY->value,
            'start_date' => now()->addDay()->toDateString(),
            'end_date' => now()->addDays(10)->toDateString(),
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['target_amount'], 'meta.errors');

        // Item campaign without target_amount succeeds and ignores client status=active
        $createRes = $this->postJson('/api/my-campaigns', [
            'category_id' => $category->id,
            'title' => 'Donasi Barang',
            'description' => 'Deskripsi barang',
            'donation_type' => DonationType::ITEM->value,
            'status' => CampaignStatus::ACTIVE->value,
            'start_date' => now()->addDay()->toDateString(),
            'end_date' => now()->addDays(10)->toDateString(),
        ])->assertCreated()
            ->assertJsonPath('meta.code', 201)
            ->assertJsonPath('data.status', CampaignStatus::DRAFT->value)
            ->assertJsonPath('data.donation_type', DonationType::ITEM->value);

        $campaignId = $createRes->json('data.id');
        $this->assertArrayNotHasKey('slug', $createRes->json('data'));

        // Update ignores client status
        $this->putJson("/api/my-campaigns/{$campaignId}", [
            'title' => 'Donasi Barang Revisi',
            'status' => CampaignStatus::ACTIVE->value,
        ])->assertOk()
            ->assertJsonPath('data.title', 'Donasi Barang Revisi')
            ->assertJsonPath('data.status', CampaignStatus::DRAFT->value);
    }

    public function test_submit_goods_campaign_requires_item_requirements_and_locations(): void
    {
        $fundraiser = User::factory()->fundraiser()->create();
        $campaign = Campaign::factory()->create([
            'user_id' => $fundraiser->id,
            'donation_type' => DonationType::ITEM,
            'target_amount' => 0,
            'status' => CampaignStatus::DRAFT,
        ]);
        $itemCategory = ItemCategory::factory()->create();
        $masterLocation = Location::factory()->create(['campaign_id' => null, 'is_active' => true]);

        Sanctum::actingAs($fundraiser);

        // Fails 422 before item_requirements exist
        $this->postJson("/api/my-campaigns/{$campaign->id}/submit")
            ->assertStatus(422)
            ->assertJsonValidationErrors(['item_requirements'], 'meta.errors');

        // Add item requirement
        $this->postJson("/api/my-campaigns/{$campaign->id}/item-requirements", [
            'item_category_id' => $itemCategory->id,
            'item_name' => 'Beras',
            'specification' => 'Kualitas baik',
            'accepted_conditions' => ['new'],
            'unit' => 'kg',
            'target_quantity' => 50,
        ])->assertCreated();

        // Fails 422 before location attached
        $this->postJson("/api/my-campaigns/{$campaign->id}/submit")
            ->assertStatus(422)
            ->assertJsonValidationErrors(['locations'], 'meta.errors');

        // Attach master location
        $this->postJson("/api/my-campaigns/{$campaign->id}/locations", [
            'location_id' => $masterLocation->id,
        ])->assertCreated();

        // Submit succeeds
        $this->postJson("/api/my-campaigns/{$campaign->id}/submit")
            ->assertOk()
            ->assertJsonPath('data.status', CampaignStatus::PENDING_VERIFICATION->value);

        // Preview and show include item_requirements, dropoff_locations, admin_notes without slug
        $detail = $this->getJson("/api/my-campaigns/{$campaign->id}/preview")
            ->assertOk()
            ->assertJsonStructure([
                'data' => ['id', 'item_requirements', 'dropoff_locations', 'admin_notes'],
            ]);

        $this->assertArrayNotHasKey('slug', $detail->json('data'));
        $this->assertCount(1, $detail->json('data.item_requirements'));
        $this->assertCount(1, $detail->json('data.dropoff_locations'));
    }

    public function test_item_requirements_crud_scope_bindings_and_active_status_protection(): void
    {
        $fundraiser = User::factory()->fundraiser()->create();
        $campaign = Campaign::factory()->create([
            'user_id' => $fundraiser->id,
            'donation_type' => DonationType::BOTH,
            'status' => CampaignStatus::DRAFT,
        ]);
        $otherCampaign = Campaign::factory()->create([
            'user_id' => $fundraiser->id,
            'donation_type' => DonationType::BOTH,
            'status' => CampaignStatus::DRAFT,
        ]);
        $itemCategory = ItemCategory::factory()->create();

        Sanctum::actingAs($fundraiser);

        $createRes = $this->postJson("/api/my-campaigns/{$campaign->id}/item-requirements", [
            'item_category_id' => $itemCategory->id,
            'item_name' => 'Selimut',
            'specification' => 'Bahan wol',
            'accepted_conditions' => ['new', 'good_used'],
            'unit' => 'pcs',
            'target_quantity' => 30,
            'collected_quantity' => 999,
        ])->assertCreated()
            ->assertJsonPath('data.collected_quantity', 0);

        $reqId = $createRes->json('data.id');

        $this->getJson("/api/my-campaigns/{$campaign->id}/item-requirements")
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->getJson("/api/my-campaigns/{$campaign->id}/item-requirements/{$reqId}")
            ->assertOk()
            ->assertJsonPath('data.item_name', 'Selimut');

        // Cross-campaign access blocked by scopeBindings -> 404
        $this->getJson("/api/my-campaigns/{$otherCampaign->id}/item-requirements/{$reqId}")
            ->assertStatus(404);

        $this->putJson("/api/my-campaigns/{$campaign->id}/item-requirements/{$reqId}", [
            'target_quantity' => 60,
        ])->assertOk()
            ->assertJsonPath('data.target_quantity', 60);

        // Editing rejected when campaign is active
        $campaign->update(['status' => CampaignStatus::ACTIVE]);

        $this->putJson("/api/my-campaigns/{$campaign->id}/item-requirements/{$reqId}", [
            'target_quantity' => 80,
        ])->assertStatus(422);

        $this->deleteJson("/api/my-campaigns/{$campaign->id}/item-requirements/{$reqId}")
            ->assertStatus(422);

        // Reset to revision_needed allows delete
        $campaign->update(['status' => CampaignStatus::REVISION_NEEDED]);
        $this->deleteJson("/api/my-campaigns/{$campaign->id}/item-requirements/{$reqId}")
            ->assertOk();

        $this->assertNull(CampaignItemRequirement::find($reqId));
    }

    public function test_locations_pivot_master_readonly_and_custom_crud(): void
    {
        $fundraiser = User::factory()->fundraiser()->create();
        $campaign = Campaign::factory()->create([
            'user_id' => $fundraiser->id,
            'donation_type' => DonationType::ITEM,
            'target_amount' => 0,
            'status' => CampaignStatus::DRAFT,
        ]);
        $masterLocation = Location::factory()->create(['campaign_id' => null, 'is_active' => true]);

        Sanctum::actingAs($fundraiser);

        // Attach master location
        $this->postJson("/api/my-campaigns/{$campaign->id}/locations", [
            'location_id' => $masterLocation->id,
        ])->assertCreated()
            ->assertJsonPath('data.is_master', true);

        // Create custom location
        $customRes = $this->postJson("/api/my-campaigns/{$campaign->id}/locations", [
            'name' => 'Posko Mandiri',
            'address' => 'Jl. Merdeka 10',
            'city' => 'Bandung',
            'pic_name' => 'Siti',
            'pic_phone' => '08123456789',
            'operational_hours' => '09:00-16:00',
        ])->assertCreated()
            ->assertJsonPath('data.is_master', false)
            ->assertJsonPath('data.campaign_id', $campaign->id);

        $customId = $customRes->json('data.id');

        $this->getJson("/api/my-campaigns/{$campaign->id}/locations")
            ->assertOk()
            ->assertJsonCount(2, 'data');

        // Updating master location returns 403
        $this->putJson("/api/my-campaigns/{$campaign->id}/locations/{$masterLocation->id}", [
            'name' => 'Hacked Master',
        ])->assertStatus(403);

        // Updating custom location succeeds
        $this->putJson("/api/my-campaigns/{$campaign->id}/locations/{$customId}", [
            'name' => 'Posko Mandiri Updated',
        ])->assertOk()
            ->assertJsonPath('data.name', 'Posko Mandiri Updated');

        // Deleting master location only detaches pivot, master record stays intact
        $this->deleteJson("/api/my-campaigns/{$campaign->id}/locations/{$masterLocation->id}")
            ->assertOk();

        $this->assertNotNull(Location::find($masterLocation->id));
        $this->assertFalse(
            DB::table('campaign_locations')
                ->where('campaign_id', $campaign->id)
                ->where('location_id', $masterLocation->id)
                ->exists()
        );

        // Deleting custom location detaches and soft-deletes
        $this->deleteJson("/api/my-campaigns/{$campaign->id}/locations/{$customId}")
            ->assertOk();

        $this->assertSoftDeleted('locations', ['id' => $customId]);
    }

    public function test_old_fundraiser_allocation_routes_return_404(): void
    {
        $fundraiser = User::factory()->fundraiser()->create();
        $campaign = Campaign::factory()->create(['user_id' => $fundraiser->id]);
        $location = Location::factory()->create(['campaign_id' => $campaign->id]);

        Sanctum::actingAs($fundraiser);

        $this->getJson("/api/my-campaigns/{$campaign->id}/locations/{$location->id}/allocations")->assertStatus(404);
        $this->postJson("/api/my-campaigns/{$campaign->id}/locations/{$location->id}/allocations", [])->assertStatus(404);
        $this->putJson("/api/my-campaigns/{$campaign->id}/locations/{$location->id}/allocations/1", [])->assertStatus(404);
        $this->deleteJson("/api/my-campaigns/{$campaign->id}/locations/{$location->id}/allocations/1")->assertStatus(404);
    }
}
