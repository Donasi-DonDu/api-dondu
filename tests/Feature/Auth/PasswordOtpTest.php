<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\ResetPasswordOtpNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordOtpTest extends TestCase
{
    use RefreshDatabase;

    public function test_unknown_email_does_not_reveal_account_existence(): void
    {
        $response = $this->postJson('/api/forgot-password', [
            'email' => 'unknown@example.com',
        ]);

        $response->assertOk()
            ->assertJsonPath('data', null);
    }

    public function test_user_can_verify_otp_and_reset_password(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'username' => 'test-user',
            'email' => 'user@example.com',
            'password' => 'old-password',
            'account_status' => 'aktif',
        ]);

        $this->postJson('/api/forgot-password', [
            'email' => 'USER@EXAMPLE.COM',
        ])->assertOk()
            ->assertJsonPath('data', null);

        $otp = null;

        Notification::assertSentTo($user, ResetPasswordOtpNotification::class, function ($notification) use (&$otp): bool {
            $otp = $notification->otp;

            return true;
        });

        $verifyResponse = $this->postJson('/api/forgot-password/verify-otp', [
            'email' => 'USER@EXAMPLE.COM',
            'otp' => $otp,
        ])->assertOk();

        $resetToken = $verifyResponse->json('data.reset_token');

        $this->postJson('/api/reset-password', [
            'email' => 'USER@EXAMPLE.COM',
            'reset_token' => $resetToken,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertOk()
            ->assertJsonPath('data', null);

        $this->assertTrue(password_verify('new-password', $user->refresh()->password));
        $this->assertSoftDeleted('password_otps', ['email' => 'user@example.com']);
    }

    public function test_reset_password_revokes_tokens_and_database_sessions(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'username' => 'test-user',
            'email' => 'user@example.com',
            'password' => 'old-password',
            'account_status' => 'aktif',
        ]);

        $token = $user->createToken('old-token');
        $this->assertDatabaseHas('personal_access_tokens', ['id' => $token->accessToken->id]);
        DB::table('sessions')->insert([
            'id' => 'session-id',
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'phpunit',
            'payload' => 'payload',
            'last_activity' => now()->timestamp,
        ]);

        $this->postJson('/api/forgot-password', ['email' => $user->email]);

        $otp = null;
        Notification::assertSentTo($user, ResetPasswordOtpNotification::class, function ($notification) use (&$otp): bool {
            $otp = $notification->otp;

            return true;
        });

        $resetToken = $this->postJson('/api/forgot-password/verify-otp', [
            'email' => $user->email,
            'otp' => $otp,
        ])->json('data.reset_token');

        $this->postJson('/api/reset-password', [
            'email' => $user->email,
            'reset_token' => $resetToken,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertOk();

        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $token->accessToken->id]);
        $this->assertDatabaseMissing('sessions', ['id' => 'session-id']);
    }
}
