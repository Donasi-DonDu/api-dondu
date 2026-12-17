<?php

namespace Tests\Feature;

use App\Enums\CampaignStatus;
use App\Enums\DonationType;
use App\Enums\FundraiserStatus;
use App\Models\Campaign;
use App\Models\CampaignCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BookmarkAndCommentTest extends TestCase
{
    use DatabaseTransactions;

    public function test_user_can_bookmark_list_and_unbookmark_active_campaign(): void
    {
        $fundraiser = User::factory()->create([
            'fundraiser_status' => FundraiserStatus::APPROVED,
        ]);
        $donor = User::factory()->create();
        $category = CampaignCategory::factory()->create();

        $activeCampaign = Campaign::factory()->create([
            'user_id' => $fundraiser->id,
            'category_id' => $category->id,
            'donation_type' => DonationType::MONEY->value,
            'status' => CampaignStatus::ACTIVE->value,
        ]);

        $draftCampaign = Campaign::factory()->create([
            'user_id' => $fundraiser->id,
            'category_id' => $category->id,
            'donation_type' => DonationType::MONEY->value,
            'status' => CampaignStatus::DRAFT->value,
        ]);

        Sanctum::actingAs($donor);

        // Cannot bookmark draft campaign
        $this->postJson('/api/bookmarks', [
            'campaign_id' => $draftCampaign->id,
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['campaign_id'], 'meta.errors');

        // Bookmark active campaign
        $this->postJson('/api/bookmarks', [
            'campaign_id' => $activeCampaign->id,
        ])
            ->assertStatus(200)
            ->assertJsonPath('data.campaign_id', $activeCampaign->id)
            ->assertJsonPath('data.is_bookmarked', true);

        // Appears in user's bookmark list
        $this->getJson('/api/bookmarks')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $activeCampaign->id);

        // Remove bookmark
        $this->deleteJson("/api/bookmarks/{$activeCampaign->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.campaign_id', $activeCampaign->id)
            ->assertJsonPath('data.is_bookmarked', false);

        $this->getJson('/api/bookmarks')
            ->assertStatus(200)
            ->assertJsonCount(0, 'data');
    }

    public function test_user_can_comment_reply_sanitize_html_and_respect_delete_authorization(): void
    {
        $fundraiser = User::factory()->create([
            'fundraiser_status' => FundraiserStatus::APPROVED,
        ]);
        $donor = User::factory()->create();
        $stranger = User::factory()->create();
        $category = CampaignCategory::factory()->create();

        $campaign = Campaign::factory()->create([
            'user_id' => $fundraiser->id,
            'category_id' => $category->id,
            'donation_type' => DonationType::MONEY->value,
            'status' => CampaignStatus::ACTIVE->value,
        ]);

        Sanctum::actingAs($donor);

        // Create comment with HTML tags -> stripped cleanly
        $commentResponse = $this->postJson("/api/campaigns/{$campaign->id}/comments", [
            'content' => '<b>Semoga lancar</b> bantuannya!',
            'parent_id' => null,
        ]);

        $commentResponse->assertStatus(201)
            ->assertJsonPath('data.content', 'Semoga lancar bantuannya!');

        $commentId = (int) $commentResponse->json('data.id');

        // Fundraiser replies to comment
        Sanctum::actingAs($fundraiser);
        $replyResponse = $this->postJson("/api/campaigns/{$campaign->id}/comments", [
            'content' => 'Terima kasih banyak atas dukungannya.',
            'parent_id' => $commentId,
        ]);

        $replyResponse->assertStatus(201)
            ->assertJsonPath('data.parent_id', $commentId);

        // Public can view comments
        $this->getJson("/api/campaigns/{$campaign->id}/comments")
            ->assertStatus(200)
            ->assertJsonPath('data.0.id', $commentId);

        // Stranger cannot delete donor's comment
        Sanctum::actingAs($stranger);
        $this->deleteJson("/api/comments/{$commentId}")
            ->assertStatus(403);

        // Owner (donor) can delete their own comment
        Sanctum::actingAs($donor);
        $this->deleteJson("/api/comments/{$commentId}")
            ->assertStatus(200)
            ->assertJsonPath('success', true);
    }
}
