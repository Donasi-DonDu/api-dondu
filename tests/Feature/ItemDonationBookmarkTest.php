<?php

namespace Tests\Feature;

use App\Enums\ItemDonationStatus;
use App\Models\ItemDonation;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ItemDonationBookmarkTest extends TestCase
{
    use DatabaseTransactions;

    public function test_user_can_list_bookmarked_item_donations(): void
    {
        $user = User::factory()->create(['name' => fake()->name()]);
        $itemDonation = ItemDonation::factory()->create(['status' => ItemDonationStatus::Available]);
        Sanctum::actingAs($user);
        $this->postJson('/api/item-donations/bookmarks', [
            'item_donation_id' => $itemDonation->id,
        ])->assertOk();

        $this->getJson('/api/item-donations/bookmarks')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $itemDonation->id)
            ->assertJsonPath('data.0.is_bookmarked', true);
    }

    public function test_user_can_bookmark_available_item_donation(): void
    {
        $user = User::factory()->create();
        $itemDonation = ItemDonation::factory()->create(['status' => ItemDonationStatus::Available]);

        Sanctum::actingAs($user);

        $this->postJson('/api/item-donations/bookmarks', [
            'item_donation_id' => $itemDonation->id,
        ])
            ->assertOk()
            ->assertJsonPath('data.item_donation_id', $itemDonation->id)
            ->assertJsonPath('data.is_bookmarked', true);
    }

    public function test_item_donation_bookmark_requires_available_item_and_existing_record(): void
    {
        $user = User::factory()->create();
        $unavailableDonation = ItemDonation::factory()->unavailable()->create();

        Sanctum::actingAs($user);

        $this->postJson('/api/item-donations/bookmarks', [
            'item_donation_id' => $unavailableDonation->id,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['item_donation_id'], 'meta.errors');

        $this->postJson('/api/item-donations/bookmarks', [
            'item_donation_id' => 999999999,
        ])->assertNotFound();
    }

    public function test_user_can_remove_item_donation_bookmark(): void
    {
        $user = User::factory()->create();
        $itemDonation = ItemDonation::factory()->create(['status' => ItemDonationStatus::Available]);

        Sanctum::actingAs($user);
        $this->postJson('/api/item-donations/bookmarks', [
            'item_donation_id' => $itemDonation->id,
        ])->assertOk();

        $this->deleteJson("/api/item-donations/bookmarks/{$itemDonation->id}")
            ->assertOk()
            ->assertJsonPath('data.item_donation_id', $itemDonation->id)
            ->assertJsonPath('data.is_bookmarked', false);

        $this->getJson('/api/item-donations/bookmarks')->assertJsonCount(0, 'data');
    }

    public function test_guest_cannot_access_item_donation_bookmarks(): void
    {
        $this->getJson('/api/item-donations/bookmarks')->assertUnauthorized();
        $this->postJson('/api/item-donations/bookmarks', ['item_donation_id' => 1])->assertUnauthorized();
    }

    public function test_public_item_donation_listing_and_detail_include_bookmark_state_for_user(): void
    {
        $user = User::factory()->create();
        $itemDonation = ItemDonation::factory()->create(['status' => ItemDonationStatus::Available]);
        Sanctum::actingAs($user);
        $this->postJson('/api/item-donations/bookmarks', [
            'item_donation_id' => $itemDonation->id,
        ])->assertOk();

        $this->getJson('/api/item-donations')
            ->assertOk()
            ->assertJsonPath('data.0.id', $itemDonation->id)
            ->assertJsonPath('data.0.is_bookmarked', true);

        $this->getJson("/api/item-donations/{$itemDonation->id}")
            ->assertOk()
            ->assertJsonPath('data.is_bookmarked', true);
    }
}
