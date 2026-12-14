<?php

namespace Tests\Feature;

use App\Enums\CampaignStatus;
use App\Enums\DonationType;
use App\Enums\FundraiserStatus;
use App\Enums\ItemAvailabilityType;
use App\Enums\ItemCategoryType;
use App\Enums\ItemCondition;
use App\Enums\ItemDonationStatus;
use App\Enums\ItemMeetupPreference;
use App\Enums\MedicineType;
use App\Models\Campaign;
use App\Models\CampaignCategory;
use App\Models\ItemCategory;
use App\Models\ItemDonation;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ItemDonationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_unverified_user_cannot_post_item_donation(): void
    {
        $user = User::factory()->create([
            'fundraiser_status' => FundraiserStatus::NONE,
        ]);
        $category = $this->createGeneralCategory();

        Sanctum::actingAs($user);

        $this->postJson('/api/item-donations', [
            'item_category_id' => $category->id,
            'title' => 'Jaket Tebal',
            'condition' => ItemCondition::GoodUsed->value,
            'quantity' => 2,
            'pickup_city' => 'Malang',
            'pickup_district' => 'Lowokwaru',
        ])
            ->assertStatus(403)
            ->assertJsonPath('meta.message', 'Akun Anda harus terverifikasi KYC terlebih dahulu untuk memposting donasi barang.');
    }

    public function test_kyc_verified_user_can_post_item_donation_with_approximate_coordinates(): void
    {
        $user = User::factory()->create([
            'fundraiser_status' => FundraiserStatus::APPROVED,
        ]);
        $category = $this->createGeneralCategory();

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/item-donations', [
            'item_category_id' => $category->id,
            'title' => 'Selimut Tebal',
            'description' => 'Kondisi bersih dan rapi',
            'condition' => ItemCondition::GoodUsed->value,
            'quantity' => 3,
            'pickup_province' => 'Jawa Timur',
            'pickup_city' => 'Malang',
            'pickup_district' => 'Lowokwaru',
            'pickup_latitude' => -7.9438215,
            'pickup_longitude' => 112.6145821,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.title', 'Selimut Tebal')
            ->assertJsonPath('data.status', ItemDonationStatus::PendingModeration->value)
            ->assertJsonPath('data.status_label', 'Menunggu Moderasi')
            ->assertJsonPath('data.pickup_city', 'Malang')
            ->assertJsonPath('data.pickup_district', 'Lowokwaru')
            ->assertJsonPath('data.location.approximate_latitude', -7.94)
            ->assertJsonPath('data.location.approximate_longitude', 112.61)
            ->assertJsonPath('data.location.radius_km', 3)
            ->assertJsonPath('data.location.is_approximate', true);

        $this->assertDatabaseHas('item_donations', [
            'user_id' => $user->id,
            'title' => 'Selimut Tebal',
            'status' => ItemDonationStatus::PendingModeration->value,
            'pickup_city' => 'Malang',
            'pickup_district' => 'Lowokwaru',
            'pickup_latitude' => -7.94,
            'pickup_longitude' => 112.61,
            'pickup_radius_km' => 3,
        ]);
    }

    public function test_coordinate_validation_requires_paired_and_valid_ranges(): void
    {
        $user = User::factory()->create([
            'fundraiser_status' => FundraiserStatus::APPROVED,
        ]);
        $category = $this->createGeneralCategory();

        Sanctum::actingAs($user);

        $this->postJson('/api/item-donations', [
            'item_category_id' => $category->id,
            'title' => 'Selimut',
            'condition' => ItemCondition::GoodUsed->value,
            'quantity' => 1,
            'pickup_city' => 'Malang',
            'pickup_district' => 'Lowokwaru',
            'pickup_latitude' => -7.94,
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['pickup_longitude']);

        $this->postJson('/api/item-donations', [
            'item_category_id' => $category->id,
            'title' => 'Selimut',
            'condition' => ItemCondition::GoodUsed->value,
            'quantity' => 1,
            'pickup_city' => 'Malang',
            'pickup_district' => 'Lowokwaru',
            'pickup_latitude' => -95,
            'pickup_longitude' => 200,
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['pickup_latitude', 'pickup_longitude']);
    }

    public function test_medicine_and_instant_food_strict_category_validation(): void
    {
        $user = User::factory()->create([
            'fundraiser_status' => FundraiserStatus::APPROVED,
        ]);

        $medicineCategory = ItemCategory::factory()->create([
            'name' => 'Obat-obatan & Kesehatan',
            'slug' => 'obat-kesehatan-test',
            'type' => ItemCategoryType::MEDICINE->value,
            'default_unit' => 'box',
            'min_quantity' => 1,
            'allowed_conditions' => [ItemCondition::New->value, ItemCondition::Sealed->value],
            'requires_expiry' => true,
            'min_expiry_days' => 90,
            'requires_medicine_type' => true,
        ]);

        $foodCategory = ItemCategory::factory()->create([
            'name' => 'Makanan Instan',
            'slug' => 'makanan-instan-test',
            'type' => ItemCategoryType::FOOD->value,
            'default_unit' => 'kardus',
            'min_quantity' => 1,
            'allowed_conditions' => [ItemCondition::New->value, ItemCondition::Sealed->value],
            'requires_expiry' => true,
            'min_expiry_days' => 30,
            'requires_medicine_type' => false,
        ]);

        Sanctum::actingAs($user);

        // Reject good_used for medicine
        $this->postJson('/api/item-donations', [
            'item_category_id' => $medicineCategory->id,
            'title' => 'Paracetamol',
            'condition' => ItemCondition::GoodUsed->value,
            'quantity' => 1,
            'pickup_city' => 'Sidoarjo',
            'pickup_district' => 'Waru',
            'expired_at' => now()->addDays(120)->toDateString(),
            'metadata' => ['medicine_type' => MedicineType::Otc->value],
        ])->assertStatus(422);

        // Reject missing or < 90 days expiry for medicine
        $this->postJson('/api/item-donations', [
            'item_category_id' => $medicineCategory->id,
            'title' => 'Paracetamol',
            'condition' => ItemCondition::Sealed->value,
            'quantity' => 1,
            'pickup_city' => 'Sidoarjo',
            'pickup_district' => 'Waru',
            'expired_at' => now()->addDays(45)->toDateString(),
            'metadata' => ['medicine_type' => MedicineType::Otc->value],
        ])->assertStatus(422);

        // Reject missing/invalid medicine_type
        $this->postJson('/api/item-donations', [
            'item_category_id' => $medicineCategory->id,
            'title' => 'Paracetamol',
            'condition' => ItemCondition::Sealed->value,
            'quantity' => 1,
            'pickup_city' => 'Sidoarjo',
            'pickup_district' => 'Waru',
            'expired_at' => now()->addDays(120)->toDateString(),
            'metadata' => ['medicine_type' => 'invalid_type'],
        ])->assertStatus(422);

        // Valid medicine succeeds
        $this->postJson('/api/item-donations', [
            'item_category_id' => $medicineCategory->id,
            'title' => 'Paracetamol',
            'condition' => ItemCondition::Sealed->value,
            'quantity' => 2,
            'pickup_city' => 'Sidoarjo',
            'pickup_district' => 'Waru',
            'expired_at' => now()->addDays(120)->toDateString(),
            'metadata' => ['medicine_type' => MedicineType::Otc->value],
        ])->assertStatus(201);

        // Reject < 30 days expiry for instant food
        $this->postJson('/api/item-donations', [
            'item_category_id' => $foodCategory->id,
            'title' => 'Mi Instan',
            'condition' => ItemCondition::Sealed->value,
            'quantity' => 1,
            'pickup_city' => 'Sidoarjo',
            'pickup_district' => 'Waru',
            'expired_at' => now()->addDays(10)->toDateString(),
        ])->assertStatus(422);
    }

    public function test_public_can_browse_filter_and_view_detail_with_donor_for_chat(): void
    {
        $donor = User::factory()->create([
            'name' => 'Budi Santoso',
            'fundraiser_status' => FundraiserStatus::APPROVED,
        ]);
        $category = $this->createGeneralCategory();

        $malangItem = ItemDonation::factory()->create([
            'user_id' => $donor->id,
            'item_category_id' => $category->id,
            'title' => 'Meja Belajar',
            'pickup_city' => 'Malang',
            'pickup_district' => 'Lowokwaru',
            'pickup_latitude' => -7.94,
            'pickup_longitude' => 112.61,
            'status' => ItemDonationStatus::Available->value,
        ]);

        ItemDonation::factory()->create([
            'user_id' => $donor->id,
            'item_category_id' => $category->id,
            'title' => 'Kursi Surabaya',
            'pickup_city' => 'Surabaya',
            'pickup_district' => 'Gubeng',
            'pickup_latitude' => -7.27,
            'pickup_longitude' => 112.75,
            'status' => ItemDonationStatus::Available->value,
        ]);

        // Filter by city & category
        $this->getJson("/api/item-donations?city=Malang&item_category_id={$category->id}&status=available")
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $malangItem->id);

        // Filter by radius around Malang (-7.98, 112.63, radius 20km) excludes Surabaya (~80km away)
        $this->getJson('/api/item-donations?lat=-7.98&lng=112.63&radius_km=20')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $malangItem->id);

        // Detail includes donor info for chat
        $this->getJson("/api/item-donations/{$malangItem->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.id', $malangItem->id)
            ->assertJsonPath('data.donor.id', $donor->id)
            ->assertJsonPath('data.donor.name', 'Budi Santoso');
    }

    public function test_public_item_donations_supports_geoly_latitude_longitude_radius_and_nearest_sort(): void
    {
        $donor = User::factory()->create([
            'fundraiser_status' => FundraiserStatus::APPROVED,
        ]);
        $category = $this->createGeneralCategory();

        $batuItem = ItemDonation::factory()->create([
            'user_id' => $donor->id,
            'item_category_id' => $category->id,
            'title' => 'Lemari Batu',
            'pickup_city' => 'Batu',
            'pickup_district' => 'Batu',
            'pickup_latitude' => -7.87,
            'pickup_longitude' => 112.52,
            'status' => ItemDonationStatus::Available->value,
        ]);

        $lowokwaruItem = ItemDonation::factory()->create([
            'user_id' => $donor->id,
            'item_category_id' => $category->id,
            'title' => 'Kasur Lowokwaru',
            'pickup_city' => 'Malang',
            'pickup_district' => 'Lowokwaru',
            'pickup_latitude' => -7.94,
            'pickup_longitude' => 112.61,
            'status' => ItemDonationStatus::Available->value,
        ]);

        ItemDonation::factory()->create([
            'user_id' => $donor->id,
            'item_category_id' => $category->id,
            'title' => 'Rak Surabaya',
            'pickup_city' => 'Surabaya',
            'pickup_district' => 'Gubeng',
            'pickup_latitude' => -7.27,
            'pickup_longitude' => 112.75,
            'status' => ItemDonationStatus::Available->value,
        ]);

        $response = $this->getJson('/api/item-donations?latitude=-7.98&longitude=112.63&radius_km=65&sort=nearest')
            ->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $lowokwaruItem->id)
            ->assertJsonPath('data.1.id', $batuItem->id);

        $this->assertNotNull($response->json('data.0.distance_km'));
        $this->assertLessThan(
            (float) $response->json('data.1.distance_km'),
            (float) $response->json('data.0.distance_km')
        );

        $this->getJson('/api/item-donations?sort=nearest')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['lat', 'lng']);
    }

    public function test_facebook_marketplace_form_draft_photos_private_sku_meetups_and_admin_moderation_flow(): void
    {
        Storage::fake('public');

        $donor = User::factory()->create([
            'fundraiser_status' => FundraiserStatus::APPROVED,
        ]);
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);
        $category = $this->createGeneralCategory();

        $imagePaths = [];
        for ($i = 1; $i <= 10; $i++) {
            $path = "item-images/{$donor->id}/photo-{$i}.jpg";
            Storage::disk('public')->put($path, "image-{$i}");
            $imagePaths[] = $path;
        }

        Sanctum::actingAs($donor);

        // 1. Save partial draft ("Simpan draf" on FB Marketplace without category/city/title yet)
        $draftResponse = $this->postJson('/api/item-donations', [
            'is_draft' => true,
            'sku' => 'RAK-GUDANG-01',
        ])
            ->assertStatus(201)
            ->assertJsonPath('data.status', ItemDonationStatus::Draft->value)
            ->assertJsonPath('data.status_label', 'Draf')
            ->assertJsonPath('data.sku', 'RAK-GUDANG-01');

        $itemId = (int) $draftResponse->json('data.id');

        // Draft must not appear in public catalog even with status=all
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/item-donations?status=all')
            ->assertStatus(200)
            ->assertJsonCount(0, 'data');

        $this->getJson("/api/item-donations/{$itemId}")
            ->assertStatus(404);

        // 2. Complete FB Marketplace form (10 photos, tags, private SKU, single_item, meetup preferences, city-only) & publish
        Sanctum::actingAs($donor);
        $this->putJson("/api/item-donations/{$itemId}", [
            'is_draft' => false,
            'item_category_id' => $category->id,
            'title' => 'Meja Kayu Belajar',
            'description' => 'Masih kokoh, siap diambil.',
            'tags' => ['meja', 'belajar', 'kayu'],
            'sku' => 'RAK-GUDANG-01',
            'condition' => ItemCondition::GoodUsed->value,
            'availability_type' => ItemAvailabilityType::SingleItem->value,
            'pickup_city' => 'Mojokerto Kabupaten',
            'pickup_latitude' => -7.4726,
            'pickup_longitude' => 112.4381,
            'meetup_preferences' => [
                ItemMeetupPreference::PublicMeetup->value,
                ItemMeetupPreference::DoorPickup->value,
                ItemMeetupPreference::DoorDelivery->value,
            ],
            'image_paths' => $imagePaths,
        ])
            ->assertStatus(200)
            ->assertJsonPath('data.status', ItemDonationStatus::PendingModeration->value)
            ->assertJsonPath('data.availability_type', ItemAvailabilityType::SingleItem->value)
            ->assertJsonPath('data.quantity', 1)
            ->assertJsonPath('data.pickup_city', 'Mojokerto Kabupaten')
            ->assertJsonPath('data.sku', 'RAK-GUDANG-01')
            ->assertJsonCount(10, 'data.images')
            ->assertJsonCount(3, 'data.meetup_preferences');

        // Owner cannot bypass admin moderation via PATCH /status
        $this->patchJson("/api/item-donations/{$itemId}/status", [
            'status' => ItemDonationStatus::Available->value,
        ])->assertStatus(422);

        // 3. Admin rejects with reason -> donor gets notification & sees reason -> donor fixes & resubmits
        Sanctum::actingAs($admin);
        $this->postJson("/api/admin/item-donations/{$itemId}/reject", [
            'rejection_reason' => 'Tambahkan keterangan ukuran meja.',
        ])
            ->assertStatus(200)
            ->assertJsonPath('data.status', ItemDonationStatus::Rejected->value)
            ->assertJsonPath('data.moderation.rejection_reason', 'Tambahkan keterangan ukuran meja.');

        $this->assertDatabaseHas('notifications', [
            'user_id' => $donor->id,
            'title' => 'Donasi Barang Ditolak',
        ]);

        Sanctum::actingAs($donor);
        $this->putJson("/api/item-donations/{$itemId}", [
            'description' => 'Ukuran 120x60 cm, masih kokoh.',
        ])
            ->assertStatus(200)
            ->assertJsonPath('data.status', ItemDonationStatus::PendingModeration->value)
            ->assertJsonPath('data.moderation.rejection_reason', null);

        // 4. Admin approves -> becomes available publicly, while private SKU stays hidden from guests
        Sanctum::actingAs($admin);
        $this->postJson("/api/admin/item-donations/{$itemId}/approve")
            ->assertStatus(200)
            ->assertJsonPath('data.status', ItemDonationStatus::Available->value);

        $this->app['auth']->forgetGuards();
        $publicDetail = $this->getJson("/api/item-donations/{$itemId}")
            ->assertStatus(200)
            ->assertJsonPath('data.status', ItemDonationStatus::Available->value)
            ->assertJsonPath('data.tags', ['meja', 'belajar', 'kayu'])
            ->assertJsonCount(3, 'data.meetup_preference_details');

        $this->assertArrayNotHasKey('sku', $publicDetail->json('data'));
        $this->assertArrayNotHasKey('moderation', $publicDetail->json('data'));
    }

    public function test_only_owner_can_toggle_item_donation_status(): void
    {
        $owner = User::factory()->create(['fundraiser_status' => FundraiserStatus::APPROVED]);
        $other = User::factory()->create(['fundraiser_status' => FundraiserStatus::APPROVED]);
        $category = $this->createGeneralCategory();

        $item = ItemDonation::factory()->create([
            'user_id' => $owner->id,
            'item_category_id' => $category->id,
            'status' => ItemDonationStatus::Available->value,
        ]);

        Sanctum::actingAs($other);
        $this->patchJson("/api/item-donations/{$item->id}/status", [
            'status' => ItemDonationStatus::Unavailable->value,
        ])->assertStatus(403);

        Sanctum::actingAs($owner);
        $this->patchJson("/api/item-donations/{$item->id}/status", [
            'status' => ItemDonationStatus::Unavailable->value,
        ])
            ->assertStatus(200)
            ->assertJsonPath('data.status', ItemDonationStatus::Unavailable->value)
            ->assertJsonPath('data.status_label', 'Sudah Habis');

        $this->patchJson("/api/item-donations/{$item->id}/status", [
            'status' => ItemDonationStatus::Available->value,
        ])
            ->assertStatus(200)
            ->assertJsonPath('data.status', ItemDonationStatus::Available->value)
            ->assertJsonPath('data.status_label', 'Masih Tersedia');
    }

    public function test_campaign_can_be_submitted_without_item_requirements_or_locations(): void
    {
        $fundraiser = User::factory()->create([
            'fundraiser_status' => FundraiserStatus::APPROVED,
        ]);
        $category = CampaignCategory::factory()->create();

        $campaign = Campaign::factory()->create([
            'user_id' => $fundraiser->id,
            'category_id' => $category->id,
            'donation_type' => DonationType::MONEY->value,
            'target_amount' => 5000000,
            'status' => CampaignStatus::DRAFT->value,
        ]);

        Sanctum::actingAs($fundraiser);

        $this->postJson("/api/my-campaigns/{$campaign->id}/submit")
            ->assertStatus(200)
            ->assertJsonPath('data.status', CampaignStatus::PENDING_VERIFICATION->value)
            ->assertJsonPath('data.donation_type', DonationType::MONEY->value);
    }

    private function createGeneralCategory(): ItemCategory
    {
        return ItemCategory::factory()->create([
            'name' => 'Pakaian & Alas Kaki',
            'slug' => 'pakaian-test-'.uniqid(),
            'type' => ItemCategoryType::GOODS->value,
            'default_unit' => 'pcs',
            'min_quantity' => 1,
            'allowed_conditions' => [ItemCondition::New->value, ItemCondition::GoodUsed->value],
            'requires_expiry' => false,
            'min_expiry_days' => 0,
            'requires_medicine_type' => false,
        ]);
    }
}
