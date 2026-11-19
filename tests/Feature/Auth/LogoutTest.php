<?php

namespace Tests\Feature\Auth;

use App\Helpers\LogoutMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LogoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_logout_successfully(): void
    {
        $user = User::factory()->create([
            'username' => 'testuser',
            'role' => 'user',
            'account_status' => 'aktif',
        ]);

        Sanctum::actingAs($user, ['*']);

        $response = $this->postJson('/api/logout');

        $response->assertOk()
            ->assertJson([
                'message' => LogoutMessage::SUCCESS,
            ]);
    }

    public function test_unauthenticated_user_cannot_access_logout(): void
    {
        $response = $this->postJson('/api/logout');

        $response->assertUnauthorized();
    }
}
