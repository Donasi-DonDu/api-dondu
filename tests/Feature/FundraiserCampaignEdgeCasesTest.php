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
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FundraiserCampaignEdgeCasesTest extends TestCase
{
    use DatabaseTransactions;

    private function itemCampaign(User $owner, array $attributes = []): Campaign
    {
        return Campaign::factory()->create(array_merge([
            'user_id' => $owner->id,
            'donation_type' => DonationType::ITEM,
            'status' => CampaignStatus::DRAFT,
        ], $attributes));
    }

    private function requirementPayload(): array
    {
        return [
            'item_category_id' => ItemCategory::factory()->create()->id,
            'item_name' => 'Selimut',
            'specification' => 'Tebal dan bersih',
            'accepted_conditions' => ['new', 'good_used'],
            'unit' => 'pcs',
            'target_quantity' => 50,
        ];
    }

    public function test_money_campaign_requires_positive_target_amount_and_end_date_rule(): void
    {
        $owner = User::factory()->fundraiser()->create();
        Sanctum::actingAs($owner);
        $category = CampaignCategory::factory()->create();

        $base = [
            'category_id' => $category->id,
            'title' => 'Judul',
            'description' => 'Deskripsi',
            'start_date' => now()->addDay()->toDateString(),
            'end_date' => now()->addDays(5)->toDateString(),
        ];

        $this->postJson('/api/my-campaigns', $base + ['donation_type' => 'both', 'target_amount' => 0])
            ->assertStatus(422)->assertJsonValidationErrors(['target_amount'], 'meta.errors');

        $this->postJson('/api/my-campaigns', array_merge($base, ['donation_type' => 'money', 'target_amount' => 1000, 'end_date' => now()->toDateString()]))
            ->assertStatus(422)->assertJsonValidationErrors(['end_date'], 'meta.errors');

        $id = $this->postJson('/api/my-campaigns', $base + ['donation_type' => 'item'])
            ->assertStatus(201)->json('data.id');

        $this->putJson("/api/my-campaigns/{$id}", ['donation_type' => 'money'])
            ->assertStatus(422)->assertJsonValidationErrors(['target_amount'], 'meta.errors');

        $this->putJson("/api/my-campaigns/{$id}", ['donation_type' => 'money', 'target_amount' => 2500000])
            ->assertStatus(200)->assertJsonPath('data.donation_type', 'money');
    }

    public function test_revision_needed_campaign_can_be_submitted_and_pending_cannot(): void
    {
        $owner = User::factory()->fundraiser()->create();
        Sanctum::actingAs($owner);

        $campaign = Campaign::factory()->create([
            'user_id' => $owner->id,
            'donation_type' => DonationType::MONEY,
            'status' => CampaignStatus::REVISION_NEEDED,
        ]);

        $this->postJson("/api/my-campaigns/{$campaign->id}/submit")
            ->assertStatus(200)->assertJsonPath('data.status', 'pending_verification');

        $this->postJson("/api/my-campaigns/{$campaign->id}/submit")->assertStatus(422);
    }

    public function test_item_requirement_access_rules_across_owners_and_types(): void
    {
        $owner = User::factory()->fundraiser()->create();
        Sanctum::actingAs($owner);
        $campaign = $this->itemCampaign($owner);

        $this->postJson("/api/my-campaigns/{$campaign->id}/item-requirements", array_merge($this->requirementPayload(), [
            'accepted_conditions' => [],
            'target_quantity' => 0,
        ]))->assertStatus(422)->assertJsonValidationErrors(['accepted_conditions', 'target_quantity'], 'meta.errors');

        $stranger = User::factory()->fundraiser()->create();
        $strangerCampaign = $this->itemCampaign($stranger);
        $strangerRequirement = CampaignItemRequirement::factory()->create(['campaign_id' => $strangerCampaign->id]);
        $this->getJson("/api/my-campaigns/{$strangerCampaign->id}/item-requirements")->assertStatus(403);
        $this->postJson("/api/my-campaigns/{$strangerCampaign->id}/item-requirements", $this->requirementPayload())->assertStatus(403);
        $this->deleteJson("/api/my-campaigns/{$strangerCampaign->id}/item-requirements/{$strangerRequirement->id}")->assertStatus(403);

        $moneyCampaign = Campaign::factory()->create([
            'user_id' => $owner->id,
            'donation_type' => DonationType::MONEY,
            'status' => CampaignStatus::DRAFT,
        ]);
        $this->postJson("/api/my-campaigns/{$moneyCampaign->id}/item-requirements", $this->requirementPayload())->assertStatus(422);

        $active = $this->itemCampaign($owner, ['status' => CampaignStatus::ACTIVE]);
        $activeRequirement = CampaignItemRequirement::factory()->create(['campaign_id' => $active->id]);
        $this->postJson("/api/my-campaigns/{$active->id}/item-requirements", $this->requirementPayload())->assertStatus(422);
        $this->putJson("/api/my-campaigns/{$active->id}/item-requirements/{$activeRequirement->id}", ['item_name' => 'X'])->assertStatus(422);

        $this->assertDatabaseCount('item_donations', 0);
    }

    public function test_location_attach_rules_for_inactive_master_duplicates_and_unlinked_locations(): void
    {
        $owner = User::factory()->fundraiser()->create();
        Sanctum::actingAs($owner);
        $campaign = $this->itemCampaign($owner);

        $master = Location::factory()->create(['campaign_id' => null, 'is_active' => true]);
        $inactive = Location::factory()->create(['campaign_id' => null, 'is_active' => false]);
        $unlinked = Location::factory()->create(['campaign_id' => null, 'is_active' => true]);

        $this->postJson("/api/my-campaigns/{$campaign->id}/locations", ['location_id' => $inactive->id])
            ->assertStatus(422)->assertJsonValidationErrors(['location_id'], 'meta.errors');

        $this->postJson("/api/my-campaigns/{$campaign->id}/locations", ['location_id' => $master->id])->assertStatus(201);
        $this->postJson("/api/my-campaigns/{$campaign->id}/locations", ['location_id' => $master->id])->assertStatus(201);
        $this->assertDatabaseCount('campaign_locations', 1);

        $this->postJson("/api/my-campaigns/{$campaign->id}/locations", ['name' => 'Tanpa data lain'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['address', 'city', 'pic_name', 'pic_phone', 'operational_hours'], 'meta.errors');

        $this->getJson("/api/my-campaigns/{$campaign->id}/locations/{$unlinked->id}")->assertStatus(404);

        $active = $this->itemCampaign($owner, ['status' => CampaignStatus::ACTIVE]);
        $this->postJson("/api/my-campaigns/{$active->id}/locations", ['location_id' => $master->id])->assertStatus(422);
    }
}
