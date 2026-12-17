<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MarkAllNotificationsReadTest extends TestCase
{
    use DatabaseTransactions;

    public function test_user_can_mark_all_accessible_notifications_as_read(): void
    {
        $user = User::factory()->create();
        $personal = Notification::factory()->create(['user_id' => $user->id]);
        $roleNotification = Notification::factory()->create(['target_role' => 'user']);
        $allNotification = Notification::factory()->create(['target_role' => 'all']);
        $adminNotification = Notification::factory()->create(['target_role' => 'admin']);
        Sanctum::actingAs($user);

        $this->putJson('/api/notifications/read-all')
            ->assertOk()
            ->assertJsonPath('data.marked_count', 3);

        $this->assertNotNull($personal->fresh()->read_at);
        $this->assertDatabaseHas('notification_reads', [
            'notification_id' => $roleNotification->id,
            'user_id' => $user->id,
        ]);
        $this->assertDatabaseHas('notification_reads', [
            'notification_id' => $allNotification->id,
            'user_id' => $user->id,
        ]);
        $this->assertDatabaseMissing('notification_reads', [
            'notification_id' => $adminNotification->id,
            'user_id' => $user->id,
        ]);
    }
}
