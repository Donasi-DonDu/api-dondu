<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_non_admin_cannot_access_admin_notification_endpoints(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/admin/notifications')->assertStatus(403);
        $this->postJson('/api/admin/notifications', [
            'target_role' => 'all',
            'title' => 'Tidak Diizinkan',
            'message' => 'User biasa tidak boleh broadcast.',
        ])->assertStatus(403);
    }

    public function test_admin_can_send_broadcast_and_personal_notifications_and_user_can_mark_read(): void
    {
        $admin = User::factory()->admin()->create();
        $donor = User::factory()->create();
        $otherUser = User::factory()->create();

        Sanctum::actingAs($admin);

        // Admin sends broadcast notification
        $broadcastResponse = $this->postJson('/api/admin/notifications', [
            'target_role' => 'all',
            'title' => 'Pemeliharaan Sistem',
            'message' => 'Layanan DonDu akan maintenance pukul 01:00 WIB.',
        ]);

        $broadcastResponse->assertStatus(201)
            ->assertJsonPath('data.target_role', 'all')
            ->assertJsonPath('data.title', 'Pemeliharaan Sistem');

        // Admin sends personal notification to $donor
        $personalResponse = $this->postJson('/api/admin/notifications', [
            'user_id' => $donor->id,
            'title' => 'Pesan Khusus',
            'message' => 'Terima kasih atas donasi Anda.',
        ]);

        $personalResponse->assertStatus(201)
            ->assertJsonPath('data.user_id', $donor->id);

        $personalId = (int) $personalResponse->json('data.id');

        // Admin can list all notifications
        $this->getJson('/api/admin/notifications')
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success');

        // $donor sees both notifications and unread_count >= 2
        Sanctum::actingAs($donor);
        $userList = $this->getJson('/api/notifications')->assertStatus(200);
        $initialUnread = (int) $userList->json('data.unread_count');
        $this->assertGreaterThanOrEqual(2, $initialUnread);
        $this->assertContains($personalId, collect($userList->json('data.notifications'))->pluck('id')->all());

        // $donor marks personal notification as read -> unread_count decreases by 1
        $this->putJson("/api/notifications/{$personalId}/read")
            ->assertStatus(200)
            ->assertJsonPath('data.id', $personalId)
            ->assertJsonPath('data.is_read', true);

        $afterRead = $this->getJson('/api/notifications')->assertStatus(200);
        $this->assertSame($initialUnread - 1, (int) $afterRead->json('data.unread_count'));

        // Other user cannot mark $donor's personal notification as read
        Sanctum::actingAs($otherUser);
        $this->putJson("/api/notifications/{$personalId}/read")
            ->assertStatus(403);
    }
}
