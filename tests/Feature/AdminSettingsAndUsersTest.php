<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminSettingsAndUsersTest extends TestCase
{
    use DatabaseTransactions;

    public function test_non_admin_cannot_access_settings_or_user_management(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/admin/settings')->assertStatus(403);
        $this->putJson('/api/admin/settings', [
            'settings' => ['support_email' => 'hack@dondu.id'],
        ])->assertStatus(403);
        $this->getJson('/api/admin/users')->assertStatus(403);
        $this->putJson("/api/admin/users/{$user->id}/status", [
            'account_status' => AccountStatus::INACTIVE->value,
        ])->assertStatus(403);
    }

    public function test_admin_can_view_and_update_allowed_settings_only(): void
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $this->getJson('/api/admin/settings')
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        // Reject unknown setting key
        $this->putJson('/api/admin/settings', [
            'settings' => [
                'unknown_key' => 'not-allowed',
            ],
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['settings'], 'meta.errors');

        // Update valid settings
        $this->putJson('/api/admin/settings', [
            'settings' => [
                'support_email' => 'cs@dondu.id',
                'maintenance_mode' => 'false',
            ],
        ])
            ->assertStatus(200)
            ->assertJsonPath('data.support_email', 'cs@dondu.id')
            ->assertJsonPath('data.maintenance_mode', 'false');
    }

    public function test_admin_can_list_inspect_and_toggle_user_status_but_cannot_suspend_self(): void
    {
        $admin = User::factory()->admin()->create();
        $suffix = fake()->unique()->lexify('????????');
        $targetUser = User::factory()->create([
            'name' => 'Target User '.$suffix,
            'account_status' => AccountStatus::ACTIVE->value,
        ]);
        $targetUser->createToken('active-session');

        Sanctum::actingAs($admin);

        // Search users
        $this->getJson("/api/admin/users?search={$suffix}")
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $targetUser->id);

        // View user detail
        $this->getJson("/api/admin/users/{$targetUser->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.id', $targetUser->id);

        // Suspend target user -> revokes tokens
        $this->putJson("/api/admin/users/{$targetUser->id}/status", [
            'account_status' => AccountStatus::INACTIVE->value,
        ])
            ->assertStatus(200)
            ->assertJsonPath('data.account_status', AccountStatus::INACTIVE->value);

        $this->assertSame(0, $targetUser->tokens()->count());

        // Cannot suspend own admin account
        $this->putJson("/api/admin/users/{$admin->id}/status", [
            'account_status' => AccountStatus::INACTIVE->value,
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['account_status'], 'meta.errors');
    }
}
