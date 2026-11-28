<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BookmarkTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_bookmark_list_idempotently_delete_and_rebookmark_campaign(): void
    {
        $user = User::factory()->create();
        $activeCampaign = Campaign::factory()->active()->create();
        $otherCampaign = Campaign::factory()->active()->create();
        $draftCampaign = Campaign::factory()->create();

        Sanctum::actingAs($user);

        // Bookmark active campaign
        $this->postJson('/api/bookmarks', ['campaign_id' => $activeCampaign->id])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.campaign_id', $activeCampaign->id)
            ->assertJsonPath('data.is_bookmarked', true);

        // Duplicate POST is idempotent without unique constraint error
        $this->postJson('/api/bookmarks', ['campaign_id' => $activeCampaign->id])
            ->assertOk()
            ->assertJsonPath('data.campaign_id', $activeCampaign->id)
            ->assertJsonPath('data.is_bookmarked', true);

        // Draft campaign cannot be bookmarked (422)
        $this->postJson('/api/bookmarks', ['campaign_id' => $draftCampaign->id])
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['meta' => ['errors' => ['campaign_id']]]);

        // List bookmarks
        $this->getJson('/api/bookmarks')
            ->assertOk()
            ->assertJsonPath('meta.pagination.total', 1)
            ->assertJsonPath('data.0.id', $activeCampaign->id)
            ->assertJsonPath('data.0.is_bookmarked', true);

        // Public campaign list & detail reflect is_bookmarked: true/false
        $listResponse = $this->getJson('/api/campaigns');
        $listResponse->assertOk();
        $items = collect($listResponse->json('data'))->keyBy('id');
        $this->assertTrue($items[$activeCampaign->id]['is_bookmarked']);
        $this->assertFalse($items[$otherCampaign->id]['is_bookmarked']);

        $this->getJson("/api/campaigns/{$activeCampaign->id}")
            ->assertOk()
            ->assertJsonPath('data.is_bookmarked', true);

        // Delete bookmark
        $this->deleteJson("/api/bookmarks/{$activeCampaign->id}")
            ->assertOk()
            ->assertJsonPath('data.campaign_id', $activeCampaign->id)
            ->assertJsonPath('data.is_bookmarked', false);

        // Duplicate DELETE is idempotent
        $this->deleteJson("/api/bookmarks/{$activeCampaign->id}")
            ->assertOk()
            ->assertJsonPath('data.campaign_id', $activeCampaign->id)
            ->assertJsonPath('data.is_bookmarked', false);

        $this->getJson("/api/campaigns/{$activeCampaign->id}")
            ->assertOk()
            ->assertJsonPath('data.is_bookmarked', false);

        // Re-bookmark after DELETE restores without error
        $this->postJson('/api/bookmarks', ['campaign_id' => $activeCampaign->id])
            ->assertOk()
            ->assertJsonPath('data.campaign_id', $activeCampaign->id)
            ->assertJsonPath('data.is_bookmarked', true);

        $this->getJson('/api/bookmarks')
            ->assertOk()
            ->assertJsonPath('meta.pagination.total', 1)
            ->assertJsonPath('data.0.id', $activeCampaign->id);
    }
}
