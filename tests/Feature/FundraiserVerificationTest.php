<?php

namespace Tests\Feature;

use App\Enums\FundraiserStatus;
use App\Models\FundraiserApplication;
use App\Models\User;
use App\Notifications\FundraiserVerificationOtpNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FundraiserVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Notification::fake();
    }

    public function test_unauthenticated_user_cannot_access_fundraiser_verification_endpoints(): void
    {
        $this->getJson('/api/fundraiser-verification/status')
            ->assertStatus(401)
            ->assertJsonPath('meta.status', 'error');

        $this->postJson('/api/fundraiser-verification/send-otp')
            ->assertStatus(401)
            ->assertJsonPath('meta.status', 'error');

        $this->postJson('/api/fundraiser-verification/resend-otp')
            ->assertStatus(401)
            ->assertJsonPath('meta.status', 'error');

        $this->postJson('/api/fundraiser-verification/verify-otp', ['otp' => '123456'])
            ->assertStatus(401)
            ->assertJsonPath('meta.status', 'error');

        $this->postJson('/api/fundraiser-verification', [])
            ->assertStatus(401)
            ->assertJsonPath('meta.status', 'error');

        $this->postJson('/api/fundraiser-verifications', [])
            ->assertStatus(401)
            ->assertJsonPath('meta.status', 'error');

        $this->getJson('/api/fundraiser-verifications/me')
            ->assertStatus(401)
            ->assertJsonPath('meta.status', 'error');
    }

    public function test_user_can_check_initial_fundraiser_verification_status(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/fundraiser-verification/status')
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.fundraiser_status', FundraiserStatus::NONE->value)
            ->assertJsonPath('data.application', null);
    }

    public function test_user_can_send_resend_and_verify_fundraiser_otp(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/fundraiser-verification/send-otp')
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.email', strtolower(trim($user->email)));

        // Immediate resend triggers 60-second cooldown.
        $this->postJson('/api/fundraiser-verification/resend-otp')
            ->assertStatus(429)
            ->assertJsonPath('meta.status', 'error');

        $this->travel(61)->seconds();

        $this->postJson('/api/fundraiser-verification/resend-otp')
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success');

        $capturedOtp = null;
        Notification::assertSentOnDemand(
            FundraiserVerificationOtpNotification::class,
            function (FundraiserVerificationOtpNotification $notification) use (&$capturedOtp): bool {
                $capturedOtp = $notification->otp;

                return true;
            }
        );

        $this->assertNotNull($capturedOtp);

        // Wrong OTP returns 422.
        $this->postJson('/api/fundraiser-verification/verify-otp', [
            'otp' => $capturedOtp === '000000' ? '999999' : '000000',
        ])
            ->assertStatus(422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['otp'], 'meta.errors');

        // Correct OTP succeeds.
        $this->postJson('/api/fundraiser-verification/verify-otp', [
            'otp' => $capturedOtp,
        ])
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success');
    }

    public function test_verify_otp_validates_format(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/fundraiser-verification/verify-otp', [])
            ->assertStatus(422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['otp'], 'meta.errors');

        $this->postJson('/api/fundraiser-verification/verify-otp', ['otp' => '123'])
            ->assertStatus(422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['otp'], 'meta.errors');
    }

    public function test_manual_fundraiser_verification_requires_valid_payload_and_verified_otp(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        // Missing required fields.
        $this->postJson('/api/fundraiser-verification', [])
            ->assertStatus(422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['ktp_number', 'ktp_image_url', 'agreed_terms'], 'meta.errors');

        // Valid payload without verified OTP.
        $ktpPath = "kyc/ktp/{$user->id}/ktp.jpg";
        Storage::disk('local')->put($ktpPath, 'fake-ktp-content');

        $this->postJson('/api/fundraiser-verification', [
            'ktp_number' => '3201234567890001',
            'ktp_image_url' => $ktpPath,
            'agreed_terms' => true,
        ])
            ->assertStatus(422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['otp'], 'meta.errors');
    }

    public function test_user_can_submit_manual_fundraiser_verification_after_otp_verification(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/fundraiser-verification/send-otp')
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success');

        $capturedOtp = null;
        Notification::assertSentOnDemand(
            FundraiserVerificationOtpNotification::class,
            function (FundraiserVerificationOtpNotification $notification) use (&$capturedOtp): bool {
                $capturedOtp = $notification->otp;

                return true;
            }
        );

        $this->postJson('/api/fundraiser-verification/verify-otp', [
            'otp' => $capturedOtp,
        ])
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success');

        $ktpPath = "kyc/ktp/{$user->id}/ktp.jpg";
        Storage::disk('local')->put($ktpPath, 'fake-ktp-content');

        $this->postJson('/api/fundraiser-verification', [
            'ktp_number' => '3201234567890001',
            'ktp_image_url' => $ktpPath,
            'bank_name' => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_name' => $user->name,
            'agreed_terms' => true,
        ])
            ->assertStatus(201)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.ktp_number', '3201234567890001')
            ->assertJsonPath('data.has_ktp_document', true)
            ->assertJsonPath('data.status', FundraiserStatus::PENDING_VERIFICATION->value);

        $this->assertDatabaseHas('fundraiser_applications', [
            'user_id' => $user->id,
            'ktp_number' => '3201234567890001',
            'status' => FundraiserStatus::PENDING_VERIFICATION->value,
        ]);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'fundraiser_status' => FundraiserStatus::PENDING_VERIFICATION->value,
        ]);
    }

    public function test_admin_cannot_submit_manual_or_automated_fundraiser_verification(): void
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $ktpPath = "kyc/ktp/{$admin->id}/ktp.jpg";
        Storage::disk('local')->put($ktpPath, 'fake-ktp-content');

        $this->postJson('/api/fundraiser-verification', [
            'ktp_number' => '3201234567890001',
            'ktp_image_url' => $ktpPath,
            'agreed_terms' => true,
        ])
            ->assertStatus(422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['fundraiser'], 'meta.errors');

        Http::fake();

        $this->postJson('/api/fundraiser-verifications', [
            'full_name' => $admin->name,
            'ktp_image' => UploadedFile::fake()->image('ktp.jpg'),
            'selfie_image' => UploadedFile::fake()->image('selfie.jpg'),
        ])
            ->assertStatus(403)
            ->assertJsonPath('meta.status', 'error');

        Http::assertNothingSent();
    }

    public function test_automated_kyc_verification_succeeds_and_can_be_fetched_via_me(): void
    {
        Http::fake([
            'https://kyc.dondu.co-id.id/*' => Http::response([
                'success' => true,
                'data' => [
                    'extracted_nik' => '3201234567890001',
                    'face_detected_in_ktp' => true,
                    'face_detected_in_selfie' => true,
                    'similarity_score' => 0.95,
                    'is_matched' => true,
                ],
            ], 200),
        ]);

        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/fundraiser-verifications/me')
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data', null);

        $this->postJson('/api/fundraiser-verifications', [
            'full_name' => 'Budi Santoso',
            'ktp_image' => UploadedFile::fake()->image('ktp.jpg'),
            'selfie_image' => UploadedFile::fake()->image('selfie.jpg'),
        ])
            ->assertStatus(201)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.full_name', 'Budi Santoso')
            ->assertJsonPath('data.extracted_nik', '3201234567890001')
            ->assertJsonPath('data.face_detected_in_ktp', true)
            ->assertJsonPath('data.face_detected_in_selfie', true)
            ->assertJsonPath('data.face_matched', true)
            ->assertJsonPath('data.status', 'pending');

        Http::assertSent(fn ($request): bool => $request->url() === 'https://kyc.dondu.co-id.id/verify-kyc');

        $this->assertDatabaseHas('fundraiser_applications', [
            'user_id' => $user->id,
            'full_name' => 'Budi Santoso',
            'extracted_nik' => '3201234567890001',
            'face_matched' => true,
        ]);

        $this->getJson('/api/fundraiser-verifications/me')
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.full_name', 'Budi Santoso')
            ->assertJsonPath('data.extracted_nik', '3201234567890001')
            ->assertJsonPath('data.status', 'pending');

        // Duplicate automated submission is rejected with 409 Conflict.
        $this->postJson('/api/fundraiser-verifications', [
            'full_name' => 'Budi Santoso',
            'ktp_image' => UploadedFile::fake()->image('ktp.jpg'),
            'selfie_image' => UploadedFile::fake()->image('selfie.jpg'),
        ])
            ->assertStatus(409)
            ->assertJsonPath('meta.status', 'error');
    }

    public function test_automated_kyc_validates_required_fields(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        Http::fake();

        $this->postJson('/api/fundraiser-verifications', [])
            ->assertStatus(422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['full_name', 'ktp_image', 'selfie_image'], 'meta.errors');

        Http::assertNothingSent();
    }

    public function test_automated_kyc_rejects_face_mismatch_and_undetected_face(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        Http::fake([
            'https://kyc.dondu.co-id.id/*' => Http::sequence()
                ->push([
                    'success' => true,
                    'data' => [
                        'extracted_nik' => '3201234567890001',
                        'face_detected_in_ktp' => false,
                        'face_detected_in_selfie' => true,
                        'similarity_score' => 0.0,
                        'is_matched' => false,
                    ],
                ], 200)
                ->push([
                    'success' => true,
                    'data' => [
                        'extracted_nik' => '3201234567890001',
                        'face_detected_in_ktp' => true,
                        'face_detected_in_selfie' => true,
                        'similarity_score' => 0.25,
                        'is_matched' => false,
                    ],
                ], 200),
        ]);

        // KTP face not detected.
        $this->postJson('/api/fundraiser-verifications', [
            'full_name' => 'Budi Santoso',
            'ktp_image' => UploadedFile::fake()->image('ktp.jpg'),
            'selfie_image' => UploadedFile::fake()->image('selfie.jpg'),
        ])
            ->assertStatus(422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['ktp_image'], 'meta.errors');

        // Face mismatch.
        $this->postJson('/api/fundraiser-verifications', [
            'full_name' => 'Budi Santoso',
            'ktp_image' => UploadedFile::fake()->image('ktp.jpg'),
            'selfie_image' => UploadedFile::fake()->image('selfie.jpg'),
        ])
            ->assertStatus(422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['selfie_image'], 'meta.errors');

        $this->assertSame(0, FundraiserApplication::where('user_id', $user->id)->count());
    }

    public function test_automated_kyc_handles_upstream_http_error_and_timeout(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        Http::fake([
            'https://kyc.dondu.co-id.id/*' => Http::response(['success' => false, 'message' => 'Internal server error'], 500),
        ]);

        // Upstream HTTP 500.
        $this->postJson('/api/fundraiser-verifications', [
            'full_name' => 'Budi Santoso',
            'ktp_image' => UploadedFile::fake()->image('ktp.jpg'),
            'selfie_image' => UploadedFile::fake()->image('selfie.jpg'),
        ])
            ->assertStatus(422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['kyc'], 'meta.errors');

        // Upstream timeout / connection exception.
        Http::fake([
            'https://kyc.dondu.co-id.id/*' => fn () => throw new ConnectionException('Connection timed out'),
        ]);

        $this->postJson('/api/fundraiser-verifications', [
            'full_name' => 'Budi Santoso',
            'ktp_image' => UploadedFile::fake()->image('ktp.jpg'),
            'selfie_image' => UploadedFile::fake()->image('selfie.jpg'),
        ])
            ->assertStatus(422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['kyc'], 'meta.errors');
    }
}
