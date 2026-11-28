<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\CampaignStatus;
use App\Enums\DonationType;
use App\Enums\FundraiserStatus;
use App\Enums\ItemCategoryType;
use App\Models\Bookmark;
use App\Models\Campaign;
use App\Models\CampaignCategory;
use App\Models\CampaignItemRequirement;
use App\Models\FundraiserApplication;
use App\Models\ItemCategory;
use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CoreApiAlignmentTest extends TestCase
{
    use DatabaseTransactions;

    public function test_master_data_returns_categories_active_master_locations_and_cities(): void
    {
        $campaignCategory = CampaignCategory::create([
            'name' => 'Pendidikan Test',
            'slug' => 'pendidikan-test-'.uniqid(),
            'icon' => 'book',
        ]);

        $itemCategory = ItemCategory::factory()->create([
            'name' => 'Pangan Test',
            'type' => ItemCategoryType::FOOD,
            'unit' => 'kg',
        ]);

        $masterActive = Location::factory()->create([
            'campaign_id' => null,
            'city' => 'Surabaya',
            'is_active' => true,
        ]);

        Location::factory()->create([
            'campaign_id' => null,
            'city' => 'Bandung',
            'is_active' => false,
        ]);

        $campaign = Campaign::factory()->active()->create();
        Location::factory()->create([
            'campaign_id' => $campaign->id,
            'city' => 'Medan',
            'is_active' => true,
        ]);

        $response = $this->getJson('/api/master-data')
            ->assertStatus(200)
            ->assertJsonPath('meta.code', 200)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'meta' => ['code', 'status', 'message'],
                'data' => ['campaign_categories', 'item_categories', 'locations', 'cities'],
                'success',
            ]);

        $data = $response->json('data');

        $this->assertTrue(collect($data['campaign_categories'])->contains('id', $campaignCategory->id));
        $this->assertTrue(collect($data['item_categories'])->contains('id', $itemCategory->id));

        $locationIds = collect($data['locations'])->pluck('id');
        $this->assertTrue($locationIds->contains($masterActive->id));
        $this->assertContains('Surabaya', $data['cities']);
        $this->assertNotContains('Bandung', $data['cities']);
        $this->assertNotContains('Medan', $data['cities']);
    }

    public function test_public_campaigns_supports_filters_sorting_and_bookmark_flag(): void
    {
        $fundraiser = User::factory()->fundraiser()->create();
        $donor = User::factory()->create();
        $categoryA = CampaignCategory::create(['name' => 'Cat A', 'slug' => 'cat-a-'.uniqid()]);
        $categoryB = CampaignCategory::create(['name' => 'Cat B', 'slug' => 'cat-b-'.uniqid()]);

        $location = Location::factory()->create(['campaign_id' => null, 'city' => 'Yogyakarta', 'is_active' => true]);

        $campaignOne = Campaign::factory()->active()->create([
            'user_id' => $fundraiser->id,
            'category_id' => $categoryA->id,
            'title' => 'Bantuan Sembako Jogja',
            'donation_type' => DonationType::BOTH,
            'target_amount' => 1000000,
            'collected_amount' => 500000,
            'donor_count' => 10,
            'end_date' => now()->addDays(3)->toDateString(),
        ]);
        $campaignOne->locations()->attach($location->id);

        $campaignTwo = Campaign::factory()->active()->create([
            'user_id' => $fundraiser->id,
            'category_id' => $categoryB->id,
            'title' => 'Renovasi Sekolah',
            'donation_type' => DonationType::MONEY,
            'target_amount' => 2000000,
            'collected_amount' => 1800000,
            'donor_count' => 50,
            'end_date' => now()->addDays(20)->toDateString(),
        ]);

        Campaign::factory()->completed()->create([
            'user_id' => $fundraiser->id,
            'category_id' => $categoryA->id,
            'title' => 'Campaign Selesai',
        ]);

        Bookmark::create([
            'user_id' => $donor->id,
            'campaign_id' => $campaignOne->id,
            'bookmarked_at' => now(),
        ]);

        // Guest sees is_bookmarked = false and no slug
        $guestRes = $this->getJson('/api/campaigns?city=Yogyakarta&donation_type=both&search=Sembako')
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $items = $guestRes->json('data');
        $this->assertCount(1, $items);
        $this->assertSame($campaignOne->id, $items[0]['id']);
        $this->assertFalse($items[0]['is_bookmarked']);
        $this->assertArrayNotHasKey('slug', $items[0]);
        $this->assertSame(50, (int) $items[0]['progress_percentage']);
        $this->assertSame(10, $items[0]['donor_count']);
        $this->assertTrue($items[0]['fundraiser']['verified']);

        // Authenticated user sees is_bookmarked = true and exclude_id works
        Sanctum::actingAs($donor);
        $authRes = $this->getJson("/api/campaigns?sort=most_donors&exclude_id={$campaignTwo->id}")
            ->assertStatus(200);

        $authIds = collect($authRes->json('data'))->pluck('id');
        $this->assertFalse($authIds->contains($campaignTwo->id));
        $matched = collect($authRes->json('data'))->firstWhere('id', $campaignOne->id);
        $this->assertTrue($matched['is_bookmarked']);

        // Sort most_funded puts campaignTwo first
        $fundedRes = $this->getJson('/api/campaigns?sort=most_funded')->assertStatus(200);
        $this->assertSame($campaignTwo->id, $fundedRes->json('data.0.id'));
    }

    public function test_public_campaign_detail_returns_404_for_non_active_and_full_payload_for_active(): void
    {
        $fundraiser = User::factory()->fundraiser()->create(['phone' => '+62811111111']);
        $campaign = Campaign::factory()->active()->create([
            'user_id' => $fundraiser->id,
            'target_amount' => 1000000,
            'collected_amount' => 250000,
            'donor_count' => 4,
        ]);

        $draftCampaign = Campaign::factory()->create(['user_id' => $fundraiser->id, 'status' => CampaignStatus::DRAFT]);
        $completedCampaign = Campaign::factory()->completed()->create(['user_id' => $fundraiser->id]);

        $itemCategory = ItemCategory::factory()->create();
        CampaignItemRequirement::create([
            'campaign_id' => $campaign->id,
            'item_category_id' => $itemCategory->id,
            'item_name' => 'Selimut',
            'specification' => 'Tebal',
            'accepted_conditions' => ['new'],
            'unit' => 'pcs',
            'target_quantity' => 100,
            'collected_quantity' => 25,
        ]);

        $location = Location::factory()->create(['campaign_id' => null, 'city' => 'Semarang', 'is_active' => true]);
        $campaign->locations()->attach($location->id);

        $this->getJson("/api/campaigns/{$draftCampaign->id}")->assertStatus(404);
        $this->getJson("/api/campaigns/{$completedCampaign->id}")->assertStatus(404);

        $detail = $this->getJson("/api/campaigns/{$campaign->id}")
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $campaign->id)
            ->assertJsonPath('data.fundraiser.phone', '+62811111111')
            ->assertJsonPath('data.item_requirements.0.item_name', 'Selimut')
            ->assertJsonPath('data.dropoff_locations.0.city', 'Semarang');

        $this->assertArrayNotHasKey('slug', $detail->json('data'));
        $this->assertSame(25, (int) $detail->json('data.item_requirements.0.progress_percentage'));
        $this->assertGreaterThanOrEqual(1, $detail->json('data.fundraiser.campaigns_count'));
    }

    public function test_login_includes_fundraiser_status_and_token_type_and_profile_updates_password_and_avatar(): void
    {
        Storage::fake('public');

        $user = User::factory()->create([
            'email' => 'profile-align@dondu.test',
            'password' => Hash::make('oldpassword123'),
            'account_status' => AccountStatus::ACTIVE,
            'fundraiser_status' => FundraiserStatus::NONE,
        ]);

        $loginRes = $this->postJson('/api/login', [
            'email' => 'profile-align@dondu.test',
            'password' => 'oldpassword123',
        ])->assertStatus(200)
            ->assertJsonPath('data.fundraiser_status', 'none')
            ->assertJsonPath('data.token_type', 'Bearer');

        $token = $loginRes->json('data.token');

        $uploadRes = $this->withToken($token)->postJson('/api/uploads', [
            'type' => 'avatar',
            'file' => UploadedFile::fake()->image('avatar.png'),
        ])->assertCreated();

        $avatarPath = $uploadRes->json('data.path');

        // Email change prohibited
        $this->withToken($token)->putJson('/api/profile', [
            'email' => 'other@dondu.test',
        ])->assertStatus(422)->assertJsonValidationErrors(['email'], 'meta.errors');

        // Wrong current_password rejected
        $this->withToken($token)->putJson('/api/profile', [
            'current_password' => 'wrongpassword',
            'new_password' => 'newpassword123',
        ])->assertStatus(422)->assertJsonValidationErrors(['current_password'], 'meta.errors');

        // Valid profile + avatar + password update
        $this->withToken($token)->putJson('/api/profile', [
            'name' => 'Nama Baru',
            'avatar' => $avatarPath,
            'current_password' => 'oldpassword123',
            'new_password' => 'newpassword123',
        ])->assertStatus(200)
            ->assertJsonPath('data.name', 'Nama Baru');

        $this->assertTrue(Hash::check('newpassword123', $user->fresh()->password));
    }

    public function test_admin_kyc_revision_requires_admin_notes_and_streams_private_ktp(): void
    {
        Storage::fake('local');

        $applicant = User::factory()->create([
            'fundraiser_status' => FundraiserStatus::PENDING_VERIFICATION,
        ]);
        $ktpPath = 'kyc/ktp/'.$applicant->id.'/ktp-doc.jpg';
        Storage::disk('local')->put($ktpPath, 'fake-ktp-binary');

        $application = FundraiserApplication::factory()->create([
            'user_id' => $applicant->id,
            'ktp_image_url' => $ktpPath,
            'status' => FundraiserStatus::PENDING_VERIFICATION,
        ]);

        $admin = User::factory()->admin()->create();

        // Non-admin user gets 403 on KTP stream
        Sanctum::actingAs($applicant);
        $this->get("/api/admin/fundraiser-verifications/{$application->id}/ktp")
            ->assertStatus(403)
            ->assertJsonPath('meta.code', 403)
            ->assertJsonPath('success', false);

        // Admin can stream KTP (200)
        Sanctum::actingAs($admin);
        $this->get("/api/admin/fundraiser-verifications/{$application->id}/ktp")
            ->assertStatus(200);

        // Missing admin_notes on revision returns 422
        $this->postJson("/api/admin/fundraiser-verifications/{$application->id}/revision", [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['admin_notes'], 'meta.errors');

        // Valid revision updates status to revision_needed
        $this->postJson("/api/admin/fundraiser-verifications/{$application->id}/revision", [
            'admin_notes' => 'Foto KTP kurang jelas, silakan unggah ulang.',
        ])->assertStatus(200)
            ->assertJsonPath('data.status', 'revision_needed');

        $this->assertSame(FundraiserStatus::REVISION_NEEDED, $application->fresh()->status);
        $this->assertSame(FundraiserStatus::REVISION_NEEDED, $applicant->fresh()->fundraiser_status);

        // Missing admin_notes on campaign reject returns 422
        $campaign = Campaign::factory()->pendingVerification()->create();
        $this->postJson("/api/admin/campaigns/{$campaign->id}/reject", [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['admin_notes'], 'meta.errors');
    }
}
