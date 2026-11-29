<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\CampaignComment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CampaignCommentTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_can_list_paginated_comments_for_active_campaign_and_gets_404_for_draft(): void
    {
        $fundraiser = User::factory()->fundraiser()->create();
        $donor = User::factory()->create();
        $activeCampaign = Campaign::factory()->active()->create(['user_id' => $fundraiser->id]);
        $draftCampaign = Campaign::factory()->create(['user_id' => $fundraiser->id]);

        $firstComment = CampaignComment::create([
            'campaign_id' => $activeCampaign->id,
            'user_id' => $donor->id,
            'content' => 'Komentar pertama',
        ]);
        $firstComment->forceFill(['created_at' => now()->subMinutes(10)])->save();

        $secondComment = CampaignComment::create([
            'campaign_id' => $activeCampaign->id,
            'user_id' => $donor->id,
            'content' => 'Komentar kedua',
        ]);
        $secondComment->forceFill(['created_at' => now()->subMinutes(5)])->save();

        $reply = CampaignComment::create([
            'campaign_id' => $activeCampaign->id,
            'user_id' => $fundraiser->id,
            'parent_id' => $secondComment->id,
            'content' => 'Terima kasih atas dukungannya',
        ]);

        $response = $this->getJson("/api/campaigns/{$activeCampaign->id}/comments?per_page=1");

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('meta.pagination.total', 2)
            ->assertJsonPath('meta.pagination.per_page', 1)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $secondComment->id)
            ->assertJsonPath('data.0.is_fundraiser', false)
            ->assertJsonPath('data.0.replies.0.id', $reply->id)
            ->assertJsonPath('data.0.replies.0.is_fundraiser', true);

        $this->getJson("/api/campaigns/{$draftCampaign->id}/comments")
            ->assertNotFound();
    }

    public function test_authenticated_user_can_post_sanitized_comment_and_fundraiser_can_reply(): void
    {
        $fundraiser = User::factory()->fundraiser()->create();
        $donor = User::factory()->create();
        $campaign = Campaign::factory()->active()->create(['user_id' => $fundraiser->id]);

        Sanctum::actingAs($donor);

        $commentResponse = $this->postJson("/api/campaigns/{$campaign->id}/comments", [
            'content' => '  <b>Semoga berkah</b> <script>alert(1)</script>  ',
        ]);

        $commentResponse->assertCreated()
            ->assertJsonPath('data.content', 'Semoga berkah alert(1)')
            ->assertJsonPath('data.is_fundraiser', false)
            ->assertJsonPath('data.user_id', $donor->id);

        $parentId = $commentResponse->json('data.id');

        Sanctum::actingAs($fundraiser);

        $replyResponse = $this->postJson("/api/campaigns/{$campaign->id}/comments", [
            'content' => 'Aamiin, terima kasih banyak!',
            'parent_id' => $parentId,
        ]);

        $replyResponse->assertCreated()
            ->assertJsonPath('data.parent_id', $parentId)
            ->assertJsonPath('data.is_fundraiser', true);

        $this->postJson("/api/campaigns/{$campaign->id}/comments", [
            'content' => '<b></b>',
        ])->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['meta' => ['errors' => ['content']]]);
    }

    public function test_reply_validates_same_campaign_and_disallows_nested_reply(): void
    {
        $user = User::factory()->create();
        $campaignA = Campaign::factory()->active()->create();
        $campaignB = Campaign::factory()->active()->create();

        $commentOnA = CampaignComment::create([
            'campaign_id' => $campaignA->id,
            'user_id' => $user->id,
            'content' => 'Komentar di campaign A',
        ]);

        $replyOnA = CampaignComment::create([
            'campaign_id' => $campaignA->id,
            'user_id' => $user->id,
            'parent_id' => $commentOnA->id,
            'content' => 'Balasan di campaign A',
        ]);

        Sanctum::actingAs($user);

        $this->postJson("/api/campaigns/{$campaignB->id}/comments", [
            'content' => 'Balasan lintas campaign',
            'parent_id' => $commentOnA->id,
        ])->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['meta' => ['errors' => ['parent_id']]]);

        $this->postJson("/api/campaigns/{$campaignA->id}/comments", [
            'content' => 'Balasan tingkat kedua',
            'parent_id' => $replyOnA->id,
        ])->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['meta' => ['errors' => ['parent_id']]]);
    }

    public function test_owner_and_admin_can_soft_delete_comment_while_other_user_gets_403(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $campaign = Campaign::factory()->active()->create();

        $ownerComment = CampaignComment::create([
            'campaign_id' => $campaign->id,
            'user_id' => $owner->id,
            'content' => 'Komentar milik owner',
        ]);

        $adminTargetComment = CampaignComment::create([
            'campaign_id' => $campaign->id,
            'user_id' => $owner->id,
            'content' => 'Komentar yang dihapus admin',
        ]);

        Sanctum::actingAs($otherUser);
        $this->deleteJson("/api/comments/{$ownerComment->id}")
            ->assertForbidden();

        Sanctum::actingAs($owner);
        $this->deleteJson("/api/comments/{$ownerComment->id}")
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertSoftDeleted('campaign_comments', ['id' => $ownerComment->id]);

        Sanctum::actingAs($admin);
        $this->deleteJson("/api/comments/{$adminTargetComment->id}")
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertSoftDeleted('campaign_comments', ['id' => $adminTargetComment->id]);
    }

    public function test_public_campaign_detail_includes_comments_count_and_latest_comments(): void
    {
        $fundraiser = User::factory()->fundraiser()->create();
        $donor = User::factory()->create();
        $campaign = Campaign::factory()->active()->create(['user_id' => $fundraiser->id]);

        $parent = CampaignComment::create([
            'campaign_id' => $campaign->id,
            'user_id' => $donor->id,
            'content' => 'Apakah barang masih dibutuhkan?',
        ]);

        CampaignComment::create([
            'campaign_id' => $campaign->id,
            'user_id' => $fundraiser->id,
            'parent_id' => $parent->id,
            'content' => 'Masih sangat dibutuhkan kak.',
        ]);

        $response = $this->getJson("/api/campaigns/{$campaign->id}");

        $response->assertOk()
            ->assertJsonPath('data.comments_count', 2)
            ->assertJsonCount(1, 'data.comments')
            ->assertJsonPath('data.comments.0.id', $parent->id)
            ->assertJsonPath('data.comments.0.is_fundraiser', false)
            ->assertJsonPath('data.comments.0.replies.0.is_fundraiser', true);
    }
}
