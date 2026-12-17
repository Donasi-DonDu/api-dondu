<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProfileSessionsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_user_can_list_active_sessions_without_exposing_tokens(): void
    {
        $user = User::factory()->create();
        $sessionId = (string) Str::uuid();
        $accessToken = $user->createToken('Chrome on macOS', ['access']);
        $refreshToken = $user->createToken('Chrome on macOS', ['refresh']);
        $accessToken->accessToken->forceFill(['session_id' => $sessionId])->save();
        $refreshToken->accessToken->forceFill(['session_id' => $sessionId])->save();

        $this->withToken($accessToken->plainTextToken)
            ->getJson('/api/profile/sessions')
            ->assertOk()
            ->assertJsonPath('data.0.id', $accessToken->accessToken->id)
            ->assertJsonPath('data.0.device_name', 'Chrome on macOS')
            ->assertJsonPath('data.0.is_current', true)
            ->assertJsonMissingPath('data.0.token');
    }

    public function test_user_can_revoke_a_session_and_its_refresh_token(): void
    {
        $user = User::factory()->create();
        $currentSessionId = (string) Str::uuid();
        $current = $user->createToken('Current device', ['access']);
        $currentRefresh = $user->createToken('Current device', ['refresh']);
        $current->accessToken->forceFill(['session_id' => $currentSessionId])->save();
        $currentRefresh->accessToken->forceFill(['session_id' => $currentSessionId])->save();

        $targetSessionId = (string) Str::uuid();
        $target = $user->createToken('Other device', ['access']);
        $targetRefresh = $user->createToken('Other device', ['refresh']);
        $target->accessToken->forceFill(['session_id' => $targetSessionId])->save();
        $targetRefresh->accessToken->forceFill(['session_id' => $targetSessionId])->save();

        $this->withToken($current->plainTextToken)
            ->deleteJson('/api/profile/sessions/'.$target->accessToken->id)
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('personal_access_tokens', ['session_id' => $targetSessionId]);
        $this->assertDatabaseHas('personal_access_tokens', ['session_id' => $currentSessionId]);
    }
}
