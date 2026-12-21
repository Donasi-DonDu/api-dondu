<?php

namespace Tests\Feature;

use App\Enums\CampaignStatus;
use App\Enums\FundraiserStatus;
use App\Models\Campaign;
use App\Models\Conversation;
use App\Models\ItemDonation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ConversationTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_requests_to_conversation_endpoints_return_401(): void
    {
        $this->getJson('/api/conversations')
            ->assertUnauthorized()
            ->assertJsonPath('meta.status', 'error');

        $this->postJson('/api/campaigns/1/conversations')
            ->assertUnauthorized()
            ->assertJsonPath('meta.status', 'error');

        $this->postJson('/api/item-donations/1/conversations')
            ->assertUnauthorized()
            ->assertJsonPath('meta.status', 'error');

        $this->getJson('/api/conversations/1/messages')
            ->assertUnauthorized()
            ->assertJsonPath('meta.status', 'error');

        $this->postJson('/api/conversations/1/messages', ['content' => 'Halo'])
            ->assertUnauthorized()
            ->assertJsonPath('meta.status', 'error');

        $this->putJson('/api/conversations/1/read')
            ->assertUnauthorized()
            ->assertJsonPath('meta.status', 'error');

        $this->putJson('/api/conversations/1/favorite', ['favorite' => true])
            ->assertUnauthorized()
            ->assertJsonPath('meta.status', 'error');

        $this->deleteJson('/api/conversations/1')
            ->assertUnauthorized()
            ->assertJsonPath('meta.status', 'error');
    }

    public function test_donor_can_start_and_reuse_campaign_conversation(): void
    {
        $fundraiser = User::factory()->verified()->create();
        $donor = User::factory()->create();
        $campaign = Campaign::factory()->create([
            'user_id' => $fundraiser->id,
            'status' => CampaignStatus::ACTIVE->value,
        ]);

        Sanctum::actingAs($donor);

        $firstResponse = $this->postJson("/api/campaigns/{$campaign->id}/conversations");

        $firstResponse->assertCreated()
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.campaign.id', $campaign->id)
            ->assertJsonPath('data.participant.id', $fundraiser->id)
            ->assertJsonPath('data.participant.is_fundraiser', true)
            ->assertJsonPath('data.is_fundraiser_inbox', false);

        $conversationId = $firstResponse->json('data.id');

        $secondResponse = $this->postJson("/api/campaigns/{$campaign->id}/conversations");

        $secondResponse->assertCreated()
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.id', $conversationId);

        $this->assertDatabaseCount('conversations', 1);
    }

    public function test_user_can_start_and_reuse_conversation_from_available_item_donation(): void
    {
        $itemDonor = User::factory()->verified()->create();
        $recipient = User::factory()->create();
        $itemDonation = ItemDonation::factory()->create(['user_id' => $itemDonor->id]);

        Sanctum::actingAs($recipient);

        $firstResponse = $this->postJson("/api/item-donations/{$itemDonation->id}/conversations");

        $firstResponse->assertCreated()
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.item_donation.id', $itemDonation->id)
            ->assertJsonPath('data.item_donation.title', $itemDonation->title)
            ->assertJsonPath('data.participant.id', $itemDonor->id)
            ->assertJsonPath('data.is_fundraiser_inbox', false);

        $conversationId = $firstResponse->json('data.id');
        $this->postJson("/api/item-donations/{$itemDonation->id}/conversations")
            ->assertCreated()
            ->assertJsonPath('data.id', $conversationId);

        $this->assertDatabaseCount('conversations', 1);

        Sanctum::actingAs($itemDonor);
        $this->getJson('/api/conversations')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $conversationId)
            ->assertJsonPath('data.0.is_fundraiser_inbox', false);

        $this->getJson("/api/conversations/{$conversationId}/messages")
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_user_cannot_start_item_donation_conversation_with_self_or_unavailable_item(): void
    {
        $itemDonor = User::factory()->verified()->create();
        $recipient = User::factory()->create();
        $availableItem = ItemDonation::factory()->create(['user_id' => $itemDonor->id]);
        $unavailableItem = ItemDonation::factory()->unavailable()->create(['user_id' => $itemDonor->id]);

        Sanctum::actingAs($itemDonor);
        $this->postJson("/api/item-donations/{$availableItem->id}/conversations")
            ->assertForbidden()
            ->assertJsonPath('meta.status', 'error');

        Sanctum::actingAs($recipient);
        $this->postJson("/api/item-donations/{$unavailableItem->id}/conversations")
            ->assertNotFound()
            ->assertJsonPath('meta.status', 'error');

        $this->postJson('/api/item-donations/999999/conversations')
            ->assertNotFound()
            ->assertJsonPath('meta.status', 'error');
    }

    public function test_start_conversation_enforces_self_chat_fundraiser_and_campaign_boundaries(): void
    {
        $fundraiser = User::factory()->verified()->create();
        $donor = User::factory()->create();
        $activeCampaign = Campaign::factory()->create([
            'user_id' => $fundraiser->id,
            'status' => CampaignStatus::ACTIVE->value,
        ]);
        $draftCampaign = Campaign::factory()->create([
            'user_id' => $fundraiser->id,
            'status' => CampaignStatus::DRAFT->value,
        ]);

        $nonFundraiserOwner = User::factory()->create(['fundraiser_status' => FundraiserStatus::NONE]);
        $unverifiedOwnerCampaign = Campaign::factory()->create([
            'user_id' => $nonFundraiserOwner->id,
            'status' => CampaignStatus::ACTIVE->value,
        ]);

        Sanctum::actingAs($fundraiser);
        $this->postJson("/api/campaigns/{$activeCampaign->id}/conversations")
            ->assertForbidden()
            ->assertJsonPath('meta.status', 'error');

        Sanctum::actingAs($donor);
        $this->postJson("/api/campaigns/{$draftCampaign->id}/conversations")
            ->assertNotFound()
            ->assertJsonPath('meta.status', 'error');

        $this->postJson('/api/campaigns/999999/conversations')
            ->assertNotFound()
            ->assertJsonPath('meta.status', 'error');

        $this->postJson("/api/campaigns/{$unverifiedOwnerCampaign->id}/conversations")
            ->assertForbidden()
            ->assertJsonPath('meta.status', 'error');
    }

    public function test_participants_can_send_list_and_mark_messages_read(): void
    {
        $fundraiser = User::factory()->verified()->create();
        $donor = User::factory()->create();
        $campaign = Campaign::factory()->create([
            'user_id' => $fundraiser->id,
            'status' => CampaignStatus::ACTIVE->value,
        ]);
        $conversation = Conversation::create([
            'campaign_id' => $campaign->id,
            'donor_id' => $donor->id,
            'fundraiser_id' => $fundraiser->id,
        ]);

        Sanctum::actingAs($donor);
        $sendResponse = $this->postJson("/api/conversations/{$conversation->id}/messages", [
            'content' => '  <b>Halo</b>, apakah campaign ini masih dibuka?  ',
        ]);

        $sendResponse->assertCreated()
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.content', 'Halo, apakah campaign ini masih dibuka?')
            ->assertJsonPath('data.is_mine', true);

        $messageId = $sendResponse->json('data.id');

        Sanctum::actingAs($fundraiser);
        $unreadListResponse = $this->getJson('/api/conversations?filter=unread');

        $unreadListResponse->assertOk()
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $conversation->id)
            ->assertJsonPath('data.0.is_fundraiser_inbox', true)
            ->assertJsonPath('data.0.unread_count', 1);

        $messagesResponse = $this->getJson("/api/conversations/{$conversation->id}/messages");

        $messagesResponse->assertOk()
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $messageId)
            ->assertJsonPath('data.0.is_mine', false);

        $this->assertNotNull(Message::findOrFail($messageId)->read_at);

        $this->getJson('/api/conversations?filter=unread')
            ->assertOk()
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonCount(0, 'data');

        $secondMessage = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $donor->id,
            'content' => 'Pesan lanjutan untuk dicek.',
        ]);

        $this->putJson("/api/conversations/{$conversation->id}/read")
            ->assertOk()
            ->assertJsonPath('meta.status', 'success');

        $this->assertNotNull($secondMessage->fresh()->read_at);
    }

    public function test_participant_can_send_an_image_message(): void
    {
        Storage::fake('public');

        $fundraiser = User::factory()->verified()->create();
        $donor = User::factory()->create();
        $campaign = Campaign::factory()->create([
            'user_id' => $fundraiser->id,
            'status' => CampaignStatus::ACTIVE->value,
        ]);
        $conversation = Conversation::create([
            'campaign_id' => $campaign->id,
            'donor_id' => $donor->id,
            'fundraiser_id' => $fundraiser->id,
        ]);

        Sanctum::actingAs($donor);

        $response = $this->post("/api/conversations/{$conversation->id}/messages", [
            'image' => UploadedFile::fake()->image('donation.jpg'),
        ]);

        $response->assertCreated()
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.content', null)
            ->assertJsonPath('data.is_mine', true);

        $files = Storage::disk('public')->files('chat-images/'.$donor->id);

        $this->assertCount(1, $files);
        $this->assertNotNull($response->json('data.image_url'));
        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'sender_id' => $donor->id,
            'image_path' => $files[0],
        ]);
    }

    public function test_participant_can_favorite_and_archive_conversation(): void
    {
        $fundraiser = User::factory()->verified()->create();
        $donor = User::factory()->create();
        $campaign = Campaign::factory()->create([
            'user_id' => $fundraiser->id,
            'status' => CampaignStatus::ACTIVE->value,
        ]);
        $conversation = Conversation::create([
            'campaign_id' => $campaign->id,
            'donor_id' => $donor->id,
            'fundraiser_id' => $fundraiser->id,
        ]);

        Sanctum::actingAs($donor);

        $this->putJson("/api/conversations/{$conversation->id}/favorite", ['favorite' => true])
            ->assertOk()
            ->assertJsonPath('meta.status', 'success');

        $this->getJson('/api/conversations?filter=favorite')
            ->assertOk()
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $conversation->id)
            ->assertJsonPath('data.0.is_favorite', true);

        $this->putJson("/api/conversations/{$conversation->id}/favorite", ['favorite' => false])
            ->assertOk()
            ->assertJsonPath('meta.status', 'success');

        $this->getJson('/api/conversations?filter=favorite')
            ->assertOk()
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonCount(0, 'data');

        $this->deleteJson("/api/conversations/{$conversation->id}")
            ->assertOk()
            ->assertJsonPath('meta.status', 'success');

        $this->getJson('/api/conversations')
            ->assertOk()
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonCount(0, 'data');

        Sanctum::actingAs($fundraiser);
        $this->getJson('/api/conversations')
            ->assertOk()
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonCount(1, 'data');
    }

    public function test_conversation_endpoints_validate_inputs_and_return_meta_errors(): void
    {
        $fundraiser = User::factory()->verified()->create();
        $donor = User::factory()->create();
        $campaign = Campaign::factory()->create([
            'user_id' => $fundraiser->id,
            'status' => CampaignStatus::ACTIVE->value,
        ]);
        $conversation = Conversation::create([
            'campaign_id' => $campaign->id,
            'donor_id' => $donor->id,
            'fundraiser_id' => $fundraiser->id,
        ]);

        Sanctum::actingAs($donor);

        $this->getJson('/api/conversations?filter=invalid&per_page=0')
            ->assertUnprocessable()
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['filter', 'per_page'], 'meta.errors');

        $this->getJson("/api/conversations/{$conversation->id}/messages?per_page=51")
            ->assertUnprocessable()
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['per_page'], 'meta.errors');

        $this->postJson("/api/conversations/{$conversation->id}/messages", ['content' => '   <b></b>   '])
            ->assertUnprocessable()
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['content'], 'meta.errors');

        $this->putJson("/api/conversations/{$conversation->id}/favorite", ['favorite' => 'not-a-boolean'])
            ->assertUnprocessable()
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['favorite'], 'meta.errors');
    }

    public function test_non_participant_and_unverified_fundraiser_cannot_access_conversation(): void
    {
        $fundraiser = User::factory()->verified()->create();
        $donor = User::factory()->create();
        $outsider = User::factory()->create();
        $campaign = Campaign::factory()->create([
            'user_id' => $fundraiser->id,
            'status' => CampaignStatus::ACTIVE->value,
        ]);
        $conversation = Conversation::create([
            'campaign_id' => $campaign->id,
            'donor_id' => $donor->id,
            'fundraiser_id' => $fundraiser->id,
        ]);

        Sanctum::actingAs($outsider);

        $this->getJson("/api/conversations/{$conversation->id}/messages")
            ->assertNotFound()
            ->assertJsonPath('meta.status', 'error');

        $this->postJson("/api/conversations/{$conversation->id}/messages", ['content' => 'Halo'])
            ->assertNotFound()
            ->assertJsonPath('meta.status', 'error');

        $this->putJson("/api/conversations/{$conversation->id}/read")
            ->assertNotFound()
            ->assertJsonPath('meta.status', 'error');

        $this->putJson("/api/conversations/{$conversation->id}/favorite", ['favorite' => true])
            ->assertNotFound()
            ->assertJsonPath('meta.status', 'error');

        $this->deleteJson("/api/conversations/{$conversation->id}")
            ->assertNotFound()
            ->assertJsonPath('meta.status', 'error');

        $fundraiser->update(['fundraiser_status' => FundraiserStatus::NONE]);
        Sanctum::actingAs($fundraiser->fresh());

        $this->getJson("/api/conversations/{$conversation->id}/messages")
            ->assertForbidden()
            ->assertJsonPath('meta.status', 'error');
    }
}
