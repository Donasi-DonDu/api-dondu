<?php

namespace Tests\Feature;

use App\Mail\RegisterOtpMail;
use App\Models\Otp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RegisterOtpTest extends TestCase
{
    use RefreshDatabase;

    public function test_send_otp_fails_if_email_is_invalid(): void
    {
        $response = $this->postJson('/api/register/send-otp', [
            'email' => 'invalid-email-format',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_send_otp_fails_if_email_already_registered(): void
    {
        User::create([
            'name' => 'Existing User',
            'email' => 'existing@dondu.id',
            'phone' => '08123456789',
            'password' => Hash::make('password123'),
            'role' => 'user',
        ]);

        $response = $this->postJson('/api/register/send-otp', [
            'email' => 'existing@dondu.id',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_send_otp_succeeds_and_sends_mail(): void
    {
        Mail::fake();

        $response = $this->postJson('/api/register/send-otp', [
            'email' => 'newuser@dondu.id',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.email', 'newuser@dondu.id');

        $this->assertDatabaseHas('otps', [
            'email' => 'newuser@dondu.id',
            'attempts' => 0,
            'verified_at' => null,
        ]);

        Mail::assertSent(RegisterOtpMail::class, function ($mail) {
            return $mail->email === 'newuser@dondu.id' && strlen($mail->otp) === 6;
        });
    }

    public function test_send_otp_rate_limits_if_requested_within_cooldown(): void
    {
        Mail::fake();

        Otp::create([
            'email' => 'cooldown@dondu.id',
            'otp' => Hash::make('123456'),
            'attempts' => 0,
            'sent_at' => now(),
            'expires_at' => now()->addMinutes(5),
        ]);

        $response = $this->postJson('/api/register/send-otp', [
            'email' => 'cooldown@dondu.id',
        ]);

        $response->assertStatus(429)
            ->assertJsonPath('success', false)
            ->assertJsonPath('meta.message', trans('auth.resend_too_soon'));
    }

    public function test_verify_otp_fails_if_otp_is_incorrect_and_increments_attempts(): void
    {
        Otp::create([
            'email' => 'verify@dondu.id',
            'otp' => Hash::make('123456'),
            'attempts' => 0,
            'sent_at' => now()->subMinute(),
            'expires_at' => now()->addMinutes(4),
        ]);

        $response = $this->postJson('/api/register/verify-otp', [
            'email' => 'verify@dondu.id',
            'otp' => '999999',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('meta.message', trans('auth.otp_invalid'));

        $this->assertDatabaseHas('otps', [
            'email' => 'verify@dondu.id',
            'attempts' => 1,
        ]);
    }

    public function test_verify_otp_exhausts_attempts_after_5_failed_tries_and_resets(): void
    {
        Otp::create([
            'email' => 'exhaust@dondu.id',
            'otp' => Hash::make('123456'),
            'attempts' => 4,
            'sent_at' => now()->subMinute(),
            'expires_at' => now()->addMinutes(4),
        ]);

        $response = $this->postJson('/api/register/verify-otp', [
            'email' => 'exhaust@dondu.id',
            'otp' => '000000',
        ]);

        $response->assertStatus(429)
            ->assertJsonPath('success', false)
            ->assertJsonPath('meta.message', trans('auth.otp_attempts_exhausted'));

        $this->assertDatabaseMissing('otps', [
            'email' => 'exhaust@dondu.id',
            'deleted_at' => null,
        ]);
    }

    public function test_verify_otp_succeeds_and_returns_registration_token(): void
    {
        Otp::create([
            'email' => 'success@dondu.id',
            'otp' => Hash::make('654321'),
            'attempts' => 0,
            'sent_at' => now()->subMinute(),
            'expires_at' => now()->addMinutes(4),
        ]);

        $response = $this->postJson('/api/register/verify-otp', [
            'email' => 'success@dondu.id',
            'otp' => '654321',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.email', 'success@dondu.id');

        $token = $response->json('data.registration_token');
        $this->assertNotEmpty($token);

        $this->assertDatabaseHas('registration_tokens', [
            'email' => 'success@dondu.id',
            'token' => $token,
        ]);
    }

    public function test_register_fails_with_invalid_registration_token(): void
    {
        $response = $this->postJson('/api/register', [
            'registration_token' => 'invalid-nonexistent-token',
            'name' => 'John Doe',
            'phone' => '081234567890',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'terms' => true,
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('meta.message', trans('auth.invalid_registration_token'));
    }

    public function test_register_fails_if_password_confirmation_does_not_match(): void
    {
        DB::table('registration_tokens')->insert([
            'email' => 'reguser@dondu.id',
            'token' => 'valid-test-token-123',
            'created_at' => now(),
        ]);

        $response = $this->postJson('/api/register', [
            'registration_token' => 'valid-test-token-123',
            'name' => 'John Doe',
            'phone' => '081234567890',
            'password' => 'Password123!',
            'password_confirmation' => 'DifferentPassword!',
            'terms' => true,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['password']);
    }

    public function test_register_succeeds_and_creates_verified_user_with_role_user(): void
    {
        DB::table('registration_tokens')->insert([
            'email' => 'completereg@dondu.id',
            'token' => 'token-ready-for-registration',
            'created_at' => now(),
        ]);

        Otp::create([
            'email' => 'completereg@dondu.id',
            'otp' => Hash::make('123456'),
            'attempts' => 0,
            'sent_at' => now()->subMinute(),
            'expires_at' => now()->addMinutes(4),
            'verified_at' => now(),
        ]);

        $response = $this->postJson('/api/register', [
            'registration_token' => 'token-ready-for-registration',
            'name' => 'John Doe',
            'phone' => '081234567890',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'terms' => true,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'John Doe')
            ->assertJsonPath('data.email', 'completereg@dondu.id')
            ->assertJsonPath('data.role', 'user');

        $user = User::where('email', 'completereg@dondu.id')->first();
        $this->assertNotNull($user);
        $this->assertEquals('user', $user->role);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue(Hash::check('Password123!', $user->password));

        // Ensure token and otp are cleaned up
        $this->assertDatabaseMissing('registration_tokens', [
            'email' => 'completereg@dondu.id',
        ]);
    }
}
