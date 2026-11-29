<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NotificationAndSettingTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_send_notifications_and_user_can_read_and_mark_as_read(): void
    {
        $admin = User::factory()->admin()->create();
        $donor = User::factory()->create();
        $fundraiser = User::factory()->fundraiser()->create();

        Sanctum::actingAs($admin);

        // Broadcast to all users
        $broadcast = $this->postJson('/api/admin/notifications', [
            'target_role' => 'all',
            'title' => 'Pemeliharaan Sistem',
            'message' => 'Sistem akan diperbarui pukul 23:00 WIB.',
        ])->assertCreated();

        // Targeted to fundraiser only
        $fundraiserNotif = $this->postJson('/api/admin/notifications', [
            'target_role' => 'fundraiser',
            'title' => 'Info Pencairan',
            'message' => 'Jadwal pencairan dana minggu ini.',
        ])->assertCreated();

        $this->getJson('/api/admin/notifications')
            ->assertOk()
            ->assertJsonPath('meta.pagination.total', 2);

        // Donor only sees 'all' (1 unread)
        Sanctum::actingAs($donor);
        $this->getJson('/api/notifications')
            ->assertOk()
            ->assertJsonPath('data.unread_count', 1)
            ->assertJsonCount(1, 'data.notifications');

        // Donor cannot mark fundraiser-only notification as read (403)
        $this->putJson("/api/notifications/{$fundraiserNotif->json('data.id')}/read")
            ->assertForbidden();

        // Donor marks broadcast as read
        $this->putJson("/api/notifications/{$broadcast->json('data.id')}/read")
            ->assertOk()
            ->assertJsonPath('data.is_read', true);

        $this->getJson('/api/notifications')
            ->assertOk()
            ->assertJsonPath('data.unread_count', 0);

        // Fundraiser sees both
        Sanctum::actingAs($fundraiser);
        $this->getJson('/api/notifications')
            ->assertOk()
            ->assertJsonCount(2, 'data.notifications');
    }

    public function test_admin_can_get_and_update_platform_settings_with_audit_log(): void
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        Setting::create(['key' => 'support_email', 'value' => 'old@dondu.id']);

        $this->getJson('/api/admin/settings')
            ->assertOk()
            ->assertJsonPath('data.support_email', 'old@dondu.id');

        // Unknown setting key rejected (422)
        $this->putJson('/api/admin/settings', [
            'settings' => [
                'unknown_key' => 'value',
            ],
        ])->assertUnprocessable()
            ->assertJsonStructure(['meta' => ['errors' => ['settings']]]);

        // Valid update
        $this->putJson('/api/admin/settings', [
            'settings' => [
                'support_email' => 'support@dondu.id',
                'support_phone' => '021-5551234',
                'maintenance_mode' => 'false',
            ],
        ])->assertOk()
            ->assertJsonPath('data.support_email', 'support@dondu.id')
            ->assertJsonPath('data.support_phone', '021-5551234')
            ->assertJsonPath('data.maintenance_mode', 'false');

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'update_settings',
            'auditable_type' => Setting::class,
        ]);
    }
}
