<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Models\User;
use App\Notifications\PasswordChangedNotification;
use App\Notifications\RegisterOtpNotification;
use App\Notifications\ResetPasswordOtpNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_complete_otp_registration_and_role_is_hardcoded_to_user(): void
    {
        Notification::fake();

        $email = fake()->unique()->safeEmail();

        $sendOtpResponse = $this->postJson('/api/auth/register/send-otp', [
            'email' => strtoupper($email),
        ]);

        $sendOtpResponse->assertStatus(200)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.email', strtolower($email))
            ->assertJsonStructure([
                'data' => ['email', 'otp_expires_at'],
            ]);

        $capturedOtp = null;

        Notification::assertSentOnDemand(
            RegisterOtpNotification::class,
            function (RegisterOtpNotification $notification, array $channels, AnonymousNotifiable $notifiable) use ($email, &$capturedOtp): bool {
                $capturedOtp = $notification->otp;

                return $notifiable->routes['mail'] === strtolower($email);
            }
        );

        $this->assertNotNull($capturedOtp);

        $verifyOtpResponse = $this->postJson('/api/auth/register/verify-otp', [
            'email' => $email,
            'otp' => $capturedOtp,
        ]);

        $verifyOtpResponse->assertStatus(200)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.email', strtolower($email))
            ->assertJsonStructure([
                'data' => ['email', 'registration_token', 'expires_at'],
            ]);

        $registrationToken = (string) $verifyOtpResponse->json('data.registration_token');

        $this->assertDatabaseHas('registration_tokens', [
            'email' => strtolower($email),
            'token' => hash('sha256', $registrationToken),
        ]);

        $registerResponse = $this->postJson('/api/auth/register', [
            'registration_token' => $registrationToken,
            'email' => $email,
            'name' => 'DonDu Test Donor',
            'phone' => '081234567890',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'terms' => true,
            'role' => 'admin',
        ]);

        $registerResponse->assertStatus(201)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.email', strtolower($email))
            ->assertJsonPath('data.role', 'user');

        $this->assertDatabaseHas('users', [
            'email' => strtolower($email),
            'role' => 'user',
            'avatar' => null,
        ]);
    }

    public function test_registration_endpoints_return_422_for_invalid_inputs(): void
    {
        $existingUser = User::factory()->create();

        $this->postJson('/api/auth/register/send-otp', [
            'email' => 'not-an-email',
        ])
            ->assertStatus(422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['email'], 'meta.errors');

        Notification::fake();

        $this->postJson('/api/auth/register/send-otp', [
            'email' => $existingUser->email,
        ])
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success');

        Notification::assertNothingSent();

        $this->postJson('/api/auth/register/verify-otp', [
            'email' => fake()->unique()->safeEmail(),
            'otp' => '000000',
        ])
            ->assertStatus(422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['otp'], 'meta.errors');

        $this->postJson('/api/auth/register', [
            'registration_token' => 'invalid-token',
            'name' => '',
            'phone' => 'invalid-phone!',
            'password' => 'short',
            'password_confirmation' => 'mismatch',
            'terms' => false,
        ])
            ->assertStatus(422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['name', 'phone', 'password', 'terms'], 'meta.errors');
    }

    public function test_user_can_login_and_refresh_token_with_rotation(): void
    {
        $password = 'Password123!';
        $user = User::factory()->create([
            'password' => Hash::make($password),
        ]);

        $loginResponse = $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => $password,
        ]);

        $loginResponse->assertStatus(200)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.email', $user->email)
            ->assertJsonPath('data.role', 'user')
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonStructure([
                'data' => ['id', 'name', 'email', 'role', 'token', 'token_type', 'expires_at', 'refresh_token', 'refresh_expires_at'],
            ]);

        $accessToken = (string) $loginResponse->json('data.token');
        $refreshToken = (string) $loginResponse->json('data.refresh_token');

        $this->withToken($refreshToken)
            ->getJson('/api/profile')
            ->assertStatus(403)
            ->assertJsonPath('meta.status', 'error');

        $this->postJson('/api/auth/refresh', [
            'refresh_token' => $accessToken,
        ])
            ->assertStatus(401)
            ->assertJsonPath('meta.status', 'error');

        $refreshResponse = $this->postJson('/api/auth/refresh', [
            'refresh_token' => $refreshToken,
        ]);

        $refreshResponse->assertStatus(200)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonStructure([
                'data' => ['token', 'token_type', 'expires_at', 'refresh_token', 'refresh_expires_at'],
            ]);

        $newRefreshToken = (string) $refreshResponse->json('data.refresh_token');
        $this->assertNotSame($refreshToken, $newRefreshToken);

        $this->postJson('/api/auth/refresh', [
            'refresh_token' => $refreshToken,
        ])
            ->assertStatus(401)
            ->assertJsonPath('meta.status', 'error');
    }

    public function test_login_and_refresh_validation_and_auth_boundaries(): void
    {
        $this->postJson('/api/auth/login', [])
            ->assertStatus(422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['email', 'password'], 'meta.errors');

        $this->postJson('/api/auth/refresh', [])
            ->assertStatus(422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['refresh_token'], 'meta.errors');

        $activeUser = User::factory()->create([
            'password' => Hash::make('Password123!'),
        ]);

        $this->postJson('/api/auth/login', [
            'email' => $activeUser->email,
            'password' => 'WrongPassword123!',
        ])
            ->assertStatus(401)
            ->assertJsonPath('meta.status', 'error');

        $inactiveUser = User::factory()->create([
            'password' => Hash::make('Password123!'),
            'account_status' => AccountStatus::INACTIVE,
        ]);

        $this->postJson('/api/auth/login', [
            'email' => $inactiveUser->email,
            'password' => 'Password123!',
        ])
            ->assertStatus(403)
            ->assertJsonPath('meta.status', 'error');
    }

    public function test_authenticated_user_can_logout_and_revokes_refresh_token(): void
    {
        $this->postJson('/api/auth/logout')
            ->assertStatus(401)
            ->assertJsonPath('meta.status', 'error');

        $password = 'Password123!';
        $user = User::factory()->create([
            'password' => Hash::make($password),
        ]);

        $loginResponse = $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => $password,
        ]);

        $accessToken = (string) $loginResponse->json('data.token');
        $refreshToken = (string) $loginResponse->json('data.refresh_token');

        $this->withToken($accessToken)
            ->postJson('/api/auth/logout', [
                'refresh_token' => $refreshToken,
            ])
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success');

        $this->postJson('/api/auth/refresh', [
            'refresh_token' => $refreshToken,
        ])
            ->assertStatus(401)
            ->assertJsonPath('meta.status', 'error');
    }

    public function test_user_can_complete_forgot_and_reset_password_flow(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'password' => Hash::make('OldPassword123!'),
        ]);

        $this->postJson('/api/auth/forgot-password', [
            'email' => $user->email,
        ])
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success');

        $capturedOtp = null;

        Notification::assertSentTo(
            $user,
            ResetPasswordOtpNotification::class,
            function (ResetPasswordOtpNotification $notification) use (&$capturedOtp): bool {
                $capturedOtp = $notification->otp;

                return true;
            }
        );

        $this->assertNotNull($capturedOtp);

        $verifyResponse = $this->postJson('/api/auth/forgot-password/verify-otp', [
            'email' => $user->email,
            'otp' => $capturedOtp,
        ]);

        $verifyResponse->assertStatus(200)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.email', $user->email)
            ->assertJsonStructure([
                'data' => ['email', 'reset_token', 'expires_at'],
            ]);

        $resetToken = (string) $verifyResponse->json('data.reset_token');

        $this->postJson('/api/auth/reset-password', [
            'email' => $user->email,
            'reset_token' => $resetToken,
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success');

        Notification::assertSentTo($user, PasswordChangedNotification::class);

        $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'NewPassword123!',
        ])
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success');
    }

    public function test_forgot_and_reset_password_validation_boundaries(): void
    {
        $this->postJson('/api/auth/forgot-password', [
            'email' => 'not-an-email',
        ])
            ->assertStatus(422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['email'], 'meta.errors');

        $this->postJson('/api/auth/forgot-password/verify-otp', [
            'email' => 'missing-user@example.com',
            'otp' => '123',
        ])
            ->assertStatus(422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['otp'], 'meta.errors');

        $this->postJson('/api/auth/reset-password', [
            'email' => 'missing-user@example.com',
            'reset_token' => '',
            'password' => 'short',
            'password_confirmation' => 'different',
        ])
            ->assertStatus(422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['reset_token', 'password'], 'meta.errors');
    }

    public function test_forgot_password_does_not_disclose_unknown_or_google_only_accounts(): void
    {
        Notification::fake();

        $googleUser = User::factory()->create(['google_id' => 'google-'.fake()->uuid()]);
        $unknownResponse = $this->postJson('/api/auth/forgot-password', [
            'email' => fake()->unique()->safeEmail(),
        ]);
        $googleResponse = $this->postJson('/api/auth/forgot-password', [
            'email' => $googleUser->email,
        ]);

        $unknownResponse->assertOk()->assertJsonPath('data', null);
        $googleResponse->assertOk()->assertJsonPath('data', null);
        $this->assertSame($unknownResponse->json('meta'), $googleResponse->json('meta'));
        Notification::assertNothingSent();
    }

    public function test_fifth_failed_otp_attempt_returns_429(): void
    {
        Notification::fake();

        $email = fake()->unique()->safeEmail();
        $this->postJson('/api/auth/register/send-otp', ['email' => $email])
            ->assertOk()
            ->assertJsonPath('meta.status', 'success');

        $capturedOtp = null;
        Notification::assertSentOnDemand(
            RegisterOtpNotification::class,
            function (RegisterOtpNotification $notification) use (&$capturedOtp): bool {
                $capturedOtp = $notification->otp;

                return true;
            }
        );
        $this->assertNotNull($capturedOtp);

        $wrongOtp = $capturedOtp === '000000' ? '999999' : '000000';

        for ($attempt = 0; $attempt < 4; $attempt++) {
            $this->postJson('/api/auth/register/verify-otp', [
                'email' => $email,
                'otp' => $wrongOtp,
            ])->assertUnprocessable();
        }

        $this->postJson('/api/auth/register/verify-otp', [
            'email' => $email,
            'otp' => $wrongOtp,
        ])
            ->assertStatus(429)
            ->assertJsonPath('meta.status', 'error');

        $user = User::factory()->create();
        $this->postJson('/api/auth/forgot-password', ['email' => $user->email])
            ->assertOk()
            ->assertJsonPath('meta.status', 'success');

        $resetOtp = null;
        Notification::assertSentTo(
            $user,
            ResetPasswordOtpNotification::class,
            function (ResetPasswordOtpNotification $notification) use (&$resetOtp): bool {
                $resetOtp = $notification->otp;

                return true;
            }
        );
        $this->assertNotNull($resetOtp);

        $wrongResetOtp = $resetOtp === '000000' ? '999999' : '000000';

        for ($attempt = 0; $attempt < 4; $attempt++) {
            $this->postJson('/api/auth/forgot-password/verify-otp', [
                'email' => $user->email,
                'otp' => $wrongResetOtp,
            ])->assertUnprocessable();
        }

        $this->postJson('/api/auth/forgot-password/verify-otp', [
            'email' => $user->email,
            'otp' => $wrongResetOtp,
        ])
            ->assertStatus(429)
            ->assertJsonPath('meta.status', 'error');
    }

    public function test_authenticated_user_can_view_and_update_profile(): void
    {
        $this->getJson('/api/profile')
            ->assertStatus(401)
            ->assertJsonPath('meta.status', 'error');

        $this->putJson('/api/profile', ['name' => 'No Auth'])
            ->assertStatus(401)
            ->assertJsonPath('meta.status', 'error');

        $user = User::factory()->create();
        Sanctum::actingAs($user, ['access']);

        $this->getJson('/api/profile')
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.email', $user->email);

        $this->putJson('/api/profile', [
            'name' => 'Updated Donor Name',
            'phone' => '089876543210',
            'address' => 'Jl. Kebajikan No. 10',
        ])
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.name', 'Updated Donor Name')
            ->assertJsonPath('data.phone', '089876543210')
            ->assertJsonPath('data.address', 'Jl. Kebajikan No. 10');

        $this->putJson('/api/profile', [
            'email' => 'blocked-change@example.com',
        ])
            ->assertStatus(422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['email'], 'meta.errors');

        $inactiveUser = User::factory()->create([
            'account_status' => AccountStatus::INACTIVE,
        ]);
        Sanctum::actingAs($inactiveUser, ['access']);

        $this->getJson('/api/profile')
            ->assertStatus(403)
            ->assertJsonPath('meta.status', 'error');
    }
}
