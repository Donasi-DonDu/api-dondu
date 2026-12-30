<?php

namespace Tests\Feature;

use App\Enums\CampaignStatus;
use App\Enums\DonationType;
use App\Models\Campaign;
use App\Models\CampaignCategory;
use App\Models\CampaignComment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CampaignTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_campaign_list_can_include_filters_in_meta(): void
    {
        $category = CampaignCategory::factory()->create([
            'name' => 'Banjir',
            'slug' => 'banjir',
        ]);

        $this->getJson('/api/campaigns?include_filters=true')
            ->assertOk()
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('meta.filters.categories.0.id', $category->id)
            ->assertJsonPath('meta.filters.categories.0.name', 'Banjir')
            ->assertJsonPath('meta.filters.search', true)
            ->assertJsonPath('meta.filters.category_id', true)
            ->assertJsonPath('meta.filters.donation_type.0', 'money');
    }

    public function test_public_campaigns_index_returns_only_active_campaigns_with_filters(): void
    {
        $categoryA = CampaignCategory::factory()->create();
        $categoryB = CampaignCategory::factory()->create();

        $activeMatch = Campaign::factory()->create([
            'category_id' => $categoryA->id,
            'title' => 'Bantu Pendidikan Anak Pesisir',
            'status' => CampaignStatus::ACTIVE->value,
        ]);

        Campaign::factory()->create([
            'category_id' => $categoryB->id,
            'title' => 'Bantuan Kesehatan Lansia',
            'status' => CampaignStatus::ACTIVE->value,
        ]);

        Campaign::factory()->create([
            'category_id' => $categoryA->id,
            'title' => 'Draft Campaign Pendidikan',
            'status' => CampaignStatus::DRAFT->value,
        ]);

        Campaign::factory()->create([
            'category_id' => $categoryA->id,
            'title' => 'Pending Campaign Pendidikan',
            'status' => CampaignStatus::PENDING_VERIFICATION->value,
        ]);

        $response = $this->getJson('/api/campaigns?category_id='.$categoryA->id.'&search=Pesisir');

        $response->assertOk()
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $activeMatch->id)
            ->assertJsonPath('data.0.donation_type', DonationType::MONEY->value);
    }

    public function test_public_campaign_show_returns_active_campaign_and_404_for_non_active(): void
    {
        $fundraiser = User::factory()->create(['phone' => '081234567890']);
        $activeCampaign = Campaign::factory()->create([
            'user_id' => $fundraiser->id,
            'status' => CampaignStatus::ACTIVE->value,
        ]);

        $draftCampaign = Campaign::factory()->create([
            'status' => CampaignStatus::DRAFT->value,
        ]);

        $this->getJson("/api/campaigns/{$activeCampaign->id}")
            ->assertOk()
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.id', $activeCampaign->id)
            ->assertJsonPath('data.donation_type', DonationType::MONEY->value)
            ->assertJsonMissingPath('data.fundraiser.phone');

        $this->getJson("/api/campaigns/{$draftCampaign->id}")
            ->assertNotFound()
            ->assertJsonPath('meta.status', 'error');

        $this->getJson('/api/campaigns/999999')
            ->assertNotFound()
            ->assertJsonPath('meta.status', 'error');
    }

    public function test_my_campaigns_requires_authentication_and_approved_fundraiser_role(): void
    {
        $this->getJson('/api/my/campaigns')
            ->assertUnauthorized()
            ->assertJsonPath('meta.status', 'error');

        $this->postJson('/api/my/campaigns', [])
            ->assertUnauthorized()
            ->assertJsonPath('meta.status', 'error');

        $regularUser = User::factory()->create();
        Sanctum::actingAs($regularUser);

        $this->getJson('/api/my/campaigns')
            ->assertForbidden()
            ->assertJsonPath('meta.status', 'error');

        $this->postJson('/api/my/campaigns', [])
            ->assertForbidden()
            ->assertJsonPath('meta.status', 'error');
    }

    public function test_fundraiser_can_create_preview_update_submit_and_delete_campaign(): void
    {
        $fundraiser = User::factory()->verified()->create();
        $category = CampaignCategory::factory()->create();

        Sanctum::actingAs($fundraiser);

        $createResponse = $this->postJson('/api/my/campaigns', [
            'category_id' => $category->id,
            'title' => 'Renovasi Perpustakaan Desa',
            'description' => 'Penggalangan dana untuk renovasi atap dan rak buku.',
            'purpose' => 'Meningkatkan minat baca anak desa.',
            'beneficiaries' => '250 siswa SD di desa',
            'fund_usage_plan' => 'Pembelian material atap dan 5 rak buku.',
            'target_amount' => 15000000,
            'start_date' => now()->addDay()->toDateString(),
            'end_date' => now()->addDays(30)->toDateString(),
        ]);

        $createResponse->assertCreated()
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.status', CampaignStatus::DRAFT->value)
            ->assertJsonPath('data.donation_type', DonationType::MONEY->value)
            ->assertJsonPath('data.title', 'Renovasi Perpustakaan Desa');

        $campaignId = (int) $createResponse->json('data.id');

        $this->getJson('/api/my/campaigns')
            ->assertOk()
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonCount(1, 'data');

        $this->getJson("/api/my/campaigns/{$campaignId}")
            ->assertOk()
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.id', $campaignId);

        $this->getJson("/api/my/campaigns/{$campaignId}/preview")
            ->assertOk()
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.id', $campaignId);

        $this->putJson("/api/my/campaigns/{$campaignId}", [
            'title' => 'Renovasi Perpustakaan Desa Tahap 1',
            'target_amount' => 20000000,
        ])
            ->assertOk()
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.title', 'Renovasi Perpustakaan Desa Tahap 1');

        $this->postJson("/api/my/campaigns/{$campaignId}/submit")
            ->assertOk()
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.status', CampaignStatus::PENDING_VERIFICATION->value);

        $draftToDelete = Campaign::factory()->create([
            'user_id' => $fundraiser->id,
            'category_id' => $category->id,
            'status' => CampaignStatus::DRAFT->value,
        ]);

        $this->deleteJson("/api/my/campaigns/{$draftToDelete->id}")
            ->assertOk()
            ->assertJsonPath('meta.status', 'success');

        $this->assertSoftDeleted('campaigns', [
            'id' => $draftToDelete->id,
        ]);
    }

    public function test_my_campaigns_validation_and_status_transition_errors(): void
    {
        $fundraiser = User::factory()->verified()->create();
        $category = CampaignCategory::factory()->create();

        Sanctum::actingAs($fundraiser);

        $this->postJson('/api/my/campaigns', [])
            ->assertStatus(422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(
                ['category_id', 'title', 'description', 'target_amount', 'start_date', 'end_date'],
                'meta.errors'
            );

        $activeCampaign = Campaign::factory()->create([
            'user_id' => $fundraiser->id,
            'category_id' => $category->id,
            'status' => CampaignStatus::ACTIVE->value,
        ]);

        $this->putJson("/api/my/campaigns/{$activeCampaign->id}", [
            'title' => 'Attempted Edit On Active Campaign',
        ])
            ->assertStatus(422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['campaign'], 'meta.errors');

        $this->postJson("/api/my/campaigns/{$activeCampaign->id}/submit")
            ->assertStatus(422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['campaign'], 'meta.errors');

        $this->deleteJson("/api/my/campaigns/{$activeCampaign->id}")
            ->assertStatus(422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['campaign'], 'meta.errors');
    }

    public function test_non_owner_fundraiser_cannot_access_or_modify_another_fundraisers_campaign(): void
    {
        $owner = User::factory()->verified()->create();
        $otherFundraiser = User::factory()->verified()->create();
        $category = CampaignCategory::factory()->create();

        $campaign = Campaign::factory()->create([
            'user_id' => $owner->id,
            'category_id' => $category->id,
            'status' => CampaignStatus::DRAFT->value,
        ]);

        Sanctum::actingAs($otherFundraiser);

        $this->getJson("/api/my/campaigns/{$campaign->id}")
            ->assertForbidden()
            ->assertJsonPath('meta.status', 'error');

        $this->getJson("/api/my/campaigns/{$campaign->id}/preview")
            ->assertForbidden()
            ->assertJsonPath('meta.status', 'error');

        $this->putJson("/api/my/campaigns/{$campaign->id}", [
            'title' => 'Unauthorized Update',
        ])
            ->assertForbidden()
            ->assertJsonPath('meta.status', 'error');

        $this->postJson("/api/my/campaigns/{$campaign->id}/submit")
            ->assertForbidden()
            ->assertJsonPath('meta.status', 'error');

        $this->deleteJson("/api/my/campaigns/{$campaign->id}")
            ->assertForbidden()
            ->assertJsonPath('meta.status', 'error');
    }

    public function test_campaign_comments_public_listing_creation_reply_validation_and_deletion(): void
    {
        $fundraiser = User::factory()->verified()->create();
        $commenter = User::factory()->create();
        $otherUser = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $campaign = Campaign::factory()->create([
            'user_id' => $fundraiser->id,
            'status' => CampaignStatus::ACTIVE->value,
        ]);

        $draftCampaign = Campaign::factory()->create([
            'user_id' => $fundraiser->id,
            'status' => CampaignStatus::DRAFT->value,
        ]);

        $this->postJson("/api/campaigns/{$campaign->id}/comments", [
            'content' => 'Apakah penyaluran dilakukan bulan ini?',
        ])
            ->assertUnauthorized()
            ->assertJsonPath('meta.status', 'error');

        $this->getJson("/api/campaigns/{$draftCampaign->id}/comments")
            ->assertNotFound()
            ->assertJsonPath('meta.status', 'error');

        Sanctum::actingAs($commenter);

        $this->postJson("/api/campaigns/{$campaign->id}/comments", [])
            ->assertStatus(422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['content'], 'meta.errors');

        $parentResponse = $this->postJson("/api/campaigns/{$campaign->id}/comments", [
            'content' => 'Apakah ada laporan penggunaan dana?',
        ]);

        $parentResponse->assertCreated()
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.campaign_id', $campaign->id)
            ->assertJsonPath('data.user_id', $commenter->id);

        $parentId = (int) $parentResponse->json('data.id');

        Sanctum::actingAs($fundraiser);

        $replyResponse = $this->postJson("/api/campaigns/{$campaign->id}/comments", [
            'content' => 'Ya, laporan diunggah setiap akhir bulan.',
            'parent_id' => $parentId,
        ]);

        $replyResponse->assertCreated()
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.parent_id', $parentId)
            ->assertJsonPath('data.is_fundraiser', true);

        $replyId = (int) $replyResponse->json('data.id');

        $this->postJson("/api/campaigns/{$campaign->id}/comments", [
            'content' => 'Nested reply test',
            'parent_id' => $replyId,
        ])
            ->assertStatus(422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['parent_id'], 'meta.errors');

        $this->getJson("/api/campaigns/{$campaign->id}/comments")
            ->assertOk()
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $parentId);

        $this->getJson("/api/comments/{$parentId}/replies?per_page=1")
            ->assertOk()
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $replyId);

        Sanctum::actingAs($otherUser);

        $this->deleteJson("/api/comments/{$parentId}")
            ->assertForbidden()
            ->assertJsonPath('meta.status', 'error');

        Sanctum::actingAs($commenter);

        $this->deleteJson("/api/comments/{$parentId}")
            ->assertOk()
            ->assertJsonPath('meta.status', 'success');

        $this->assertSoftDeleted('campaign_comments', [
            'id' => $parentId,
        ]);

        $anotherComment = CampaignComment::create([
            'campaign_id' => $campaign->id,
            'user_id' => $otherUser->id,
            'content' => 'Komentar untuk dihapus admin.',
        ]);

        Sanctum::actingAs($admin);

        $this->deleteJson("/api/comments/{$anotherComment->id}")
            ->assertOk()
            ->assertJsonPath('meta.status', 'success');

        $this->assertSoftDeleted('campaign_comments', [
            'id' => $anotherComment->id,
        ]);
    }

    public function test_bookmarks_require_authentication_and_support_store_list_destroy_and_validation(): void
    {
        $activeCampaign = Campaign::factory()->create([
            'status' => CampaignStatus::ACTIVE->value,
        ]);

        $draftCampaign = Campaign::factory()->create([
            'status' => CampaignStatus::DRAFT->value,
        ]);

        $this->getJson('/api/bookmarks')
            ->assertUnauthorized()
            ->assertJsonPath('meta.status', 'error');

        $this->postJson('/api/bookmarks', ['campaign_id' => $activeCampaign->id])
            ->assertUnauthorized()
            ->assertJsonPath('meta.status', 'error');

        $this->deleteJson("/api/bookmarks/{$activeCampaign->id}")
            ->assertUnauthorized()
            ->assertJsonPath('meta.status', 'error');

        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/bookmarks', [])
            ->assertStatus(422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['campaign_id'], 'meta.errors');

        $this->postJson('/api/bookmarks', ['campaign_id' => $draftCampaign->id])
            ->assertStatus(422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['campaign_id'], 'meta.errors');

        $this->postJson('/api/bookmarks', ['campaign_id' => $activeCampaign->id])
            ->assertOk()
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.campaign_id', $activeCampaign->id)
            ->assertJsonPath('data.is_bookmarked', true);

        $this->getJson('/api/bookmarks')
            ->assertOk()
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $activeCampaign->id);

        $this->deleteJson("/api/bookmarks/{$activeCampaign->id}")
            ->assertOk()
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.campaign_id', $activeCampaign->id)
            ->assertJsonPath('data.is_bookmarked', false);

        $this->getJson('/api/bookmarks')
            ->assertOk()
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonCount(0, 'data');
    }
}
