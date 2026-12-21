<?php

namespace Tests\Feature;

use App\Enums\ItemCondition;
use App\Enums\ItemDonationStatus;
use App\Models\ItemCategory;
use App\Models\ItemDonation;
use App\Models\ItemImage;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\ItemCategorySeeder;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ItemDonationTest extends TestCase
{
    public function test_master_data_returns_five_final_item_categories_without_medicine(): void
    {
        $this->seed(ItemCategorySeeder::class);

        $response = $this->getJson('/api/master-data');

        $response->assertOk()
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonMissingPath('data.medicine_types');

        $categories = $response->json('data.item_categories');

        $this->assertCount(5, $categories);

        $slugs = array_column($categories, 'slug');

        $this->assertSame([
            'makanan-instan',
            'pakaian',
            'perlengkapan-sekolah-buku',
            'perlengkapan-ibadah-kebersihan',
            'peralatan-rumah-tangga-lainnya',
        ], $slugs);

        $this->assertNotContains('obat-obatan-kesehatan', $slugs);

        foreach ($categories as $category) {
            $this->assertArrayNotHasKey('requires_medicine_type', $category);
        }
    }

    public function test_kyc_gate_on_store_item_donation(): void
    {
        $this->seed(ItemCategorySeeder::class);
        $pakaian = ItemCategory::where('slug', 'pakaian')->firstOrFail();

        $payload = [
            'item_category_id' => $pakaian->id,
            'title' => 'Jaket Hangat Layak Pakai',
            'description' => 'Jaket dewasa bersih siap pakai.',
            'condition' => ItemCondition::GoodUsed->value,
            'quantity' => 3,
            'pickup_province' => 'Jawa Timur',
            'pickup_city' => 'Surabaya',
            'pickup_district' => 'Gubeng',
            'pickup_latitude' => -7.27,
            'pickup_longitude' => 112.75,
        ];

        $this->postJson('/api/item-donations', $payload)->assertUnauthorized();

        $unverifiedUser = User::factory()->create();
        Sanctum::actingAs($unverifiedUser);
        $this->postJson('/api/item-donations', $payload)->assertForbidden();

        $pendingUser = User::factory()->pendingVerification()->create();
        Sanctum::actingAs($pendingUser);
        $this->postJson('/api/item-donations', $payload)->assertForbidden();

        $verifiedUser = User::factory()->verified()->create();
        Sanctum::actingAs($verifiedUser);

        $createResponse = $this->postJson('/api/item-donations', $payload);

        $createResponse->assertCreated()
            ->assertJsonPath('data.status', ItemDonationStatus::PendingModeration->value)
            ->assertJsonPath('data.unit', $pakaian->default_unit);

        $donationId = $createResponse->json('data.id');

        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $this->postJson("/api/admin/item-donations/{$donationId}/approve")
            ->assertOk()
            ->assertJsonPath('data.status', ItemDonationStatus::Available->value);
    }

    public function test_approximate_location_privacy_rounding_and_validation(): void
    {
        $this->seed(ItemCategorySeeder::class);
        $pakaian = ItemCategory::where('slug', 'pakaian')->firstOrFail();
        $verifiedUser = User::factory()->verified()->create();

        Sanctum::actingAs($verifiedUser);

        $response = $this->postJson('/api/item-donations', [
            'item_category_id' => $pakaian->id,
            'title' => 'Baju Anak Bersih',
            'condition' => ItemCondition::GoodUsed->value,
            'quantity' => 2,
            'pickup_province' => 'Jawa Timur',
            'pickup_city' => 'Malang',
            'pickup_district' => 'Lowokwaru',
            'pickup_latitude' => -7.9438215,
            'pickup_longitude' => 112.6145821,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.location.approximate_latitude', -7.94)
            ->assertJsonPath('data.location.approximate_longitude', 112.61)
            ->assertJsonPath('data.location.is_approximate', true);

        $donationId = $response->json('data.id');
        $donation = ItemDonation::findOrFail($donationId);

        $this->assertEqualsWithDelta(-7.94, (float) $donation->pickup_latitude, 0.0001);
        $this->assertEqualsWithDelta(112.61, (float) $donation->pickup_longitude, 0.0001);

        $this->postJson('/api/item-donations', [
            'item_category_id' => $pakaian->id,
            'title' => 'Koordinat Pincang',
            'condition' => ItemCondition::GoodUsed->value,
            'quantity' => 1,
            'pickup_city' => 'Malang',
            'pickup_latitude' => -7.94,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['pickup_longitude'], 'meta.errors');

        $this->postJson('/api/item-donations', [
            'item_category_id' => $pakaian->id,
            'title' => 'Koordinat Tidak Valid',
            'condition' => ItemCondition::GoodUsed->value,
            'quantity' => 1,
            'pickup_city' => 'Malang',
            'pickup_latitude' => 95,
            'pickup_longitude' => 112.61,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['pickup_latitude'], 'meta.errors');
    }

    public function test_food_category_strict_condition_and_expiry_validation(): void
    {
        $this->seed(ItemCategorySeeder::class);
        $food = ItemCategory::where('slug', 'makanan-instan')->firstOrFail();
        $verifiedUser = User::factory()->verified()->create();

        Sanctum::actingAs($verifiedUser);

        $basePayload = [
            'item_category_id' => $food->id,
            'title' => 'Mie Instan 2 Kardus',
            'quantity' => 2,
            'pickup_city' => 'Surabaya',
        ];

        $this->postJson('/api/item-donations', array_merge($basePayload, [
            'condition' => ItemCondition::GoodUsed->value,
            'expired_at' => now()->addDays(45)->toDateString(),
        ]))->assertUnprocessable()
            ->assertJsonValidationErrors(['condition'], 'meta.errors');

        $this->postJson('/api/item-donations', array_merge($basePayload, [
            'condition' => ItemCondition::Sealed->value,
        ]))->assertUnprocessable()
            ->assertJsonValidationErrors(['expired_at'], 'meta.errors');

        $this->postJson('/api/item-donations', array_merge($basePayload, [
            'condition' => ItemCondition::Sealed->value,
            'expired_at' => now()->addDays(15)->toDateString(),
        ]))->assertUnprocessable()
            ->assertJsonValidationErrors(['expired_at'], 'meta.errors');

        $this->postJson('/api/item-donations', array_merge($basePayload, [
            'condition' => ItemCondition::Sealed->value,
            'expired_at' => now()->addDays(35)->toDateString(),
        ]))->assertCreated()
            ->assertJsonPath('data.unit', 'kardus');
    }

    public function test_other_category_min_quantity_and_allowed_conditions_validation(): void
    {
        $this->seed(ItemCategorySeeder::class);
        $pakaian = ItemCategory::where('slug', 'pakaian')->firstOrFail();
        $pakaian->update(['min_quantity' => 2]);

        $verifiedUser = User::factory()->verified()->create();
        Sanctum::actingAs($verifiedUser);

        $this->postJson('/api/item-donations', [
            'item_category_id' => $pakaian->id,
            'title' => 'Kaos Satuan',
            'condition' => ItemCondition::GoodUsed->value,
            'quantity' => 1,
            'pickup_city' => 'Surabaya',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['quantity'], 'meta.errors');

        $this->postJson('/api/item-donations', [
            'item_category_id' => $pakaian->id,
            'title' => 'Kaos Tersegel',
            'condition' => ItemCondition::Sealed->value,
            'quantity' => 2,
            'pickup_city' => 'Surabaya',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['condition'], 'meta.errors');
    }

    public function test_public_feed_filters_radius_and_detail_response(): void
    {
        $this->seed(ItemCategorySeeder::class);
        $pakaian = ItemCategory::where('slug', 'pakaian')->firstOrFail();
        $food = ItemCategory::where('slug', 'makanan-instan')->firstOrFail();
        $donor = User::factory()->verified()->create(['name' => 'Budi Donor']);

        $surabayaItem = ItemDonation::factory()->create([
            'user_id' => $donor->id,
            'item_category_id' => $pakaian->id,
            'title' => 'Jaket Musim Hujan Surabaya',
            'condition' => ItemCondition::GoodUsed,
            'status' => ItemDonationStatus::Available,
            'pickup_city' => 'Surabaya',
            'pickup_district' => 'Gubeng',
            'pickup_latitude' => -7.27,
            'pickup_longitude' => 112.75,
        ]);

        ItemImage::factory()->create([
            'item_donation_id' => $surabayaItem->id,
            'image_path' => 'item-donations/jaket.jpg',
        ]);

        ItemDonation::factory()->create([
            'user_id' => $donor->id,
            'item_category_id' => $food->id,
            'title' => 'Beras Kemasan Malang',
            'condition' => ItemCondition::Sealed,
            'unit' => 'kardus',
            'status' => ItemDonationStatus::Unavailable,
            'pickup_city' => 'Malang',
            'pickup_district' => 'Lowokwaru',
            'pickup_latitude' => -7.94,
            'pickup_longitude' => 112.61,
            'expired_at' => now()->addDays(60)->toDateString(),
        ]);

        $this->getJson("/api/item-donations?item_category_id={$pakaian->id}&condition=good_used&city=Surabaya&district=Gubeng&search=Jaket")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $surabayaItem->id);

        $this->getJson('/api/item-donations?status=unavailable')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status', ItemDonationStatus::Unavailable->value);

        $this->getJson('/api/item-donations?status=all')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $radiusResponse = $this->getJson('/api/item-donations?status=all&lat=-7.27&lng=112.75&radius_km=15');
        $radiusResponse->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $surabayaItem->id);
        $this->assertNotNull($radiusResponse->json('data.0.distance_km'));

        $this->getJson("/api/item-donations/{$surabayaItem->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $surabayaItem->id)
            ->assertJsonPath('data.donor.name', 'Budi Donor')
            ->assertJsonPath('data.category.slug', 'pakaian')
            ->assertJsonPath('data.location.city', 'Surabaya')
            ->assertJsonCount(1, 'data.images');
    }

    public function test_owner_can_manage_own_item_donations_and_other_user_is_forbidden(): void
    {
        $this->seed(ItemCategorySeeder::class);
        $pakaian = ItemCategory::where('slug', 'pakaian')->firstOrFail();

        $owner = User::factory()->verified()->create();
        $otherUser = User::factory()->verified()->create();

        $donation = ItemDonation::factory()->create([
            'user_id' => $owner->id,
            'item_category_id' => $pakaian->id,
            'title' => 'Kemeja Kerja Layak Pakai',
            'status' => ItemDonationStatus::Available,
        ]);

        Sanctum::actingAs($otherUser);

        $this->putJson("/api/item-donations/{$donation->id}", ['title' => 'Diubah Orang Lain'])
            ->assertForbidden();

        $this->patchJson("/api/item-donations/{$donation->id}/status", [
            'status' => ItemDonationStatus::Unavailable->value,
        ])->assertForbidden();

        $this->deleteJson("/api/item-donations/{$donation->id}")
            ->assertForbidden();

        Sanctum::actingAs($owner);

        $this->getJson('/api/my/item-donations')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $donation->id);

        $this->patchJson("/api/item-donations/{$donation->id}/status", [
            'status' => ItemDonationStatus::Unavailable->value,
        ])->assertOk()
            ->assertJsonPath('data.status', ItemDonationStatus::Unavailable->value);

        $this->patchJson("/api/item-donations/{$donation->id}/status", [
            'status' => ItemDonationStatus::Available->value,
        ])->assertOk()
            ->assertJsonPath('data.status', ItemDonationStatus::Available->value);

        $this->putJson("/api/item-donations/{$donation->id}", [
            'title' => 'Kemeja Kerja Bersih Update',
            'quantity' => 5,
        ])->assertOk()
            ->assertJsonPath('data.title', 'Kemeja Kerja Bersih Update')
            ->assertJsonPath('data.quantity', 5);

        $this->deleteJson("/api/item-donations/{$donation->id}")
            ->assertOk();

        $this->assertSoftDeleted('item_donations', ['id' => $donation->id]);
    }

    public function test_database_seeder_is_idempotent_when_run_twice(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('users', 8);
        $this->assertDatabaseCount('fundraiser_applications', 4);
        $this->assertDatabaseCount('campaign_categories', 5);
        $this->assertDatabaseCount('item_categories', 5);
        $this->assertDatabaseCount('campaigns', 9);
        $this->assertDatabaseCount('money_donations', 17);
        $this->assertDatabaseCount('payment_logs', 16);
        $this->assertDatabaseCount('withdrawals', 6);
        $this->assertDatabaseCount('usage_reports', 4);
        $this->assertDatabaseCount('campaign_comments', 6);
        $this->assertDatabaseCount('item_donations', 9);
        $this->assertDatabaseCount('item_images', 13);
        $this->assertDatabaseCount('bookmarks', 8);
        $this->assertDatabaseCount('conversations', 3);
        $this->assertDatabaseCount('messages', 6);
        $this->assertDatabaseCount('notifications', 6);
        $this->assertDatabaseCount('notification_reads', 1);
        $this->assertDatabaseCount('faqs', 6);
        $this->assertDatabaseCount('settings', 5);
        $this->assertDatabaseCount('audit_logs', 4);
    }
}
