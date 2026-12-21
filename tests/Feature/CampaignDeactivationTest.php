<?php

namespace Tests\Feature;

use App\Enums\CampaignStatus;
use App\Models\Campaign;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CampaignDeactivationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $user;

    private Campaign $activeCampaign;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->user = User::factory()->create(['role' => 'user']);
        $this->activeCampaign = Campaign::factory()->create([
            'user_id' => $this->user->id,
            'status' => CampaignStatus::ACTIVE->value,
        ]);
    }

    public function test_admin_can_deactivate_active_campaign(): void
    {
        $response = $this->actingAs($this->admin)
            ->postJson("/api/admin/campaigns/{$this->activeCampaign->id}/deactivate", [
                'admin_notes' => 'Campaign ini dinonaktifkan karena melanggar aturan.',
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.status', 'deactivated')
            ->assertJsonPath('data.admin_notes', 'Campaign ini dinonaktifkan karena melanggar aturan.');

        $this->assertDatabaseHas('campaigns', [
            'id' => $this->activeCampaign->id,
            'status' => 'deactivated',
            'admin_notes' => 'Campaign ini dinonaktifkan karena melanggar aturan.',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $this->admin->id,
            'action' => 'deactivate',
            'auditable_type' => Campaign::class,
            'auditable_id' => $this->activeCampaign->id,
            'notes' => 'Campaign ini dinonaktifkan karena melanggar aturan.',
        ]);
    }

    public function test_admin_cannot_deactivate_non_active_campaign(): void
    {
        $draftCampaign = Campaign::factory()->create([
            'status' => CampaignStatus::DRAFT->value,
        ]);

        $response = $this->actingAs($this->admin)
            ->postJson("/api/admin/campaigns/{$draftCampaign->id}/deactivate", [
                'admin_notes' => 'Notes valid.',
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('meta.message', trans('campaign.not_active_deactivatable'));
    }

    public function test_admin_must_provide_valid_notes(): void
    {
        $response = $this->actingAs($this->admin)
            ->postJson("/api/admin/campaigns/{$this->activeCampaign->id}/deactivate", [
                'admin_notes' => 'No', // Too short
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['admin_notes'], 'meta.errors');
    }

    public function test_non_admin_cannot_deactivate_campaign(): void
    {
        $response = $this->actingAs($this->user)
            ->postJson("/api/admin/campaigns/{$this->activeCampaign->id}/deactivate", [
                'admin_notes' => 'Coba nonaktifkan.',
            ]);

        $response->assertStatus(403);
    }

    public function test_deactivated_campaign_is_not_visible_publicly(): void
    {
        $this->activeCampaign->update(['status' => 'deactivated']);

        // Test list
        $this->getJson('/api/campaigns')
            ->assertJsonMissing(['id' => $this->activeCampaign->id]);

        // Test detail
        $this->getJson("/api/campaigns/{$this->activeCampaign->id}")
            ->assertStatus(404);
    }

    public function test_deactivated_campaign_rejects_new_donations(): void
    {
        $this->activeCampaign->update(['status' => 'deactivated']);

        $response = $this->actingAs($this->user)
            ->postJson('/api/money-donations', [
                'campaign_id' => $this->activeCampaign->id,
                'amount' => 100000,
                'payment_method' => 'qris',
            ]);

        $response->assertStatus(422); // ValidationException thrown for non-active campaign
    }
}
