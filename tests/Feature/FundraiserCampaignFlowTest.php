<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FundraiserCampaignFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_submit_fundraiser_verification_with_identity_payload(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/fundraiser-verification', [
            'name' => 'Nama Lengkap',
            'nik' => '3271234567890123',
            'phone' => '08123456789',
            'address' => 'Alamat lengkap',
            'identity_card_url' => 'https://example.com/ktp.jpg',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', 'menunggu_verifikasi');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Nama Lengkap',
            'fundraiser_status' => 'menunggu_verifikasi',
        ]);
    }

    public function test_unapproved_user_cannot_create_campaign(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/my-campaigns', [])->assertForbidden();
    }

    public function test_admin_can_return_campaign_for_revision_and_user_edit_returns_it_to_draft(): void
    {
        $admin = User::factory()->admin()->create();
        $campaign = Campaign::factory()->create();
        Sanctum::actingAs($admin);

        $this->postJson("/api/admin/campaigns/{$campaign->id}/revision", [
            'admin_notes' => 'Lengkapi deskripsi.',
        ])->assertOk()
            ->assertJsonPath('data.status', 'perlu_perbaikan');

        Sanctum::actingAs($campaign->user);

        $this->putJson("/api/my-campaigns/{$campaign->id}", [
            'title' => 'Judul diperbaiki',
        ])->assertOk()
            ->assertJsonPath('data.status', 'draft');

        $this->assertDatabaseHas('campaigns', [
            'id' => $campaign->id,
            'status' => 'draft',
        ]);
    }
}
