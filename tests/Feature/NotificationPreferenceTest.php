<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NotificationPreferenceTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, bool> */
    private function defaultPreferences(): array
    {
        return [
            'fundraiser_status_changes' => true,
            'fundraiser_revision_requests' => true,
            'fundraiser_reminders' => true,
            'money_donation_status' => true,
            'item_donation_status' => true,
            'campaign_updates' => true,
            'saved_campaign_reminders' => true,
            'login_activity' => true,
            'account_data_changes' => true,
            'bank_account_changes' => true,
        ];
    }

    public function test_get_notification_preferences_unauthenticated_returns_401(): void
    {
        $this->getJson('/api/profile/notification-preferences')
            ->assertUnauthorized();
    }

    public function test_get_notification_preferences_inactive_account_returns_403(): void
    {
        $user = User::factory()->inactive()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/profile/notification-preferences')
            ->assertForbidden();
    }

    public function test_get_notification_preferences_new_user_returns_all_true(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/profile/notification-preferences')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data', $this->defaultPreferences());
    }

    public function test_update_notification_preferences_partial_updates_and_returns_all_keys(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->putJson('/api/profile/notification-preferences', [
            'login_activity' => false,
            'campaign_updates' => false,
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.login_activity', false)
            ->assertJsonPath('data.campaign_updates', false)
            ->assertJsonPath('data.fundraiser_status_changes', true)
            ->assertJsonPath('data.fundraiser_revision_requests', true)
            ->assertJsonPath('data.fundraiser_reminders', true)
            ->assertJsonPath('data.money_donation_status', true)
            ->assertJsonPath('data.item_donation_status', true)
            ->assertJsonPath('data.saved_campaign_reminders', true)
            ->assertJsonPath('data.account_data_changes', true)
            ->assertJsonPath('data.bank_account_changes', true);

        // Verify persisted in database
        $user->refresh();
        $this->assertFalse($user->notification_preferences['login_activity']);
        $this->assertFalse($user->notification_preferences['campaign_updates']);
        $this->assertTrue($user->notification_preferences['fundraiser_status_changes']);
    }

    public function test_update_notification_preferences_empty_payload_returns_422(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->putJson('/api/profile/notification-preferences', [])
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['meta' => ['errors' => ['preferences']]]);
    }

    public function test_update_notification_preferences_non_boolean_value_returns_422(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->putJson('/api/profile/notification-preferences', [
            'login_activity' => 'not_a_boolean',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['meta' => ['errors' => ['login_activity']]]);
    }

    public function test_update_notification_preferences_unknown_key_returns_422(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->putJson('/api/profile/notification-preferences', [
            'unknown_key' => true,
        ])
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['meta' => ['errors' => ['preferences']]]);
    }

    public function test_update_notification_preferences_all_keys_can_be_set_to_false(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $payload = array_fill_keys(array_keys($this->defaultPreferences()), false);

        $this->putJson('/api/profile/notification-preferences', $payload)
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data', $payload);

        $user->refresh();
        $this->assertEquals($payload, $user->notification_preferences);
    }
}
