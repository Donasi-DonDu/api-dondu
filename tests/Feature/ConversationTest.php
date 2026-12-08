<?php

namespace Tests\Feature;

use App\Enums\FundraiserStatus;
use App\Models\Campaign;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ConversationTest extends TestCase
{
    use RefreshDatabase;

    public function test_campaign_chat_is_created_once_and_appears_in_each_participants_inbox(): void
    {
        $fundraiser = User::factory()->fundraiser()->create();
        $donor = User::factory()->create();
        $campaign = Campaign::factory()->active()->create(['user_id' => $fundraiser->id]);
        Sanctum::actingAs($donor);

        $first = $this->postJson("/api/campaigns/{$campaign->id}/conversations")
            ->assertCreated()
            ->json('data.id');
        $second = $this->postJson("/api/campaigns/{$campaign->id}/conversations")
            ->assertCreated()
            ->json('data.id');

        $this->assertSame($first, $second);
        $this->assertDatabaseCount('conversations', 1);
        $this->getJson('/api/conversations')
            ->assertOk()
            ->assertJsonPath('data.0.id', $first)
            ->assertJsonPath('data.0.is_fundraiser_inbox', false);

        $this->postJson("/api/conversations/{$first}/messages", ['content' => fake()->sentence()])
            ->assertCreated();

        Sanctum::actingAs($fundraiser);
        $this->getJson('/api/conversations')
            ->assertOk()
            ->assertJsonPath('data.0.id', $first)
            ->assertJsonPath('data.0.is_fundraiser_inbox', true);
    }

    public function test_unverified_fundraiser_does_not_receive_campaign_inbox_conversations(): void
    {
        $fundraiser = User::factory()->fundraiser()->create();
        $donor = User::factory()->create();
        $campaign = Campaign::factory()->active()->create(['user_id' => $fundraiser->id]);
        Sanctum::actingAs($donor);
        $conversationId = $this->postJson("/api/campaigns/{$campaign->id}/conversations")
            ->assertCreated()
            ->json('data.id');
        $fundraiser->update(['fundraiser_status' => FundraiserStatus::PENDING_VERIFICATION]);
        Sanctum::actingAs($fundraiser);

        $this->getJson('/api/conversations')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->getJson("/api/conversations/{$conversationId}/messages")
            ->assertForbidden();
    }
}
