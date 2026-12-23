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

    private function verifyUserOtp(User $user): void
    {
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

        $this->assertNotNull($capturedOtp);

        $this->postJson('/api/fundraiser-verification/verify-otp', [
            'otp' => $capturedOtp,
        ])
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success');
    }

    private function validSubmitPayload(User $user): array
    {
        return [
            'full_name' => 'Budi Santoso',
            'nik' => '3201234567890001',
            'birth_place' => 'Jakarta',
            'birth_date' => '1995-05-15',
            'phone' => '081234567890',
            'ktp_address' => 'Jl. Merdeka No. 10, Jakarta Pusat',
            'gender' => 'male',
            'bank_name' => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_holder' => $user->name,
            'agreed_terms' => true,
        ];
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

        $this->postJson('/api/fundraiser-verification/kyc', [])
            ->assertStatus(401)
            ->assertJsonPath('meta.status', 'error');

        $this->postJson('/api/fundraiser-verification/submit', [])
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
            ->assertJsonPath('data.status', null)
            ->assertJsonPath('data.application', null)
            ->assertJsonPath('data.checklist.email_verified', false)
            ->assertJsonPath('data.checklist.ktp_verified', false)
            ->assertJsonPath('data.checklist.face_verified', false)
            ->assertJsonPath('data.checklist.personal_data_completed', false)
            ->assertJsonPath('data.checklist.bank_account_completed', false);
    }

    public function test_user_can_send_resend_and_verify_fundraiser_otp(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/fundraiser-verification/send-otp')
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.email', strtolower(trim($user->email)));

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

        $this->postJson('/api/fundraiser-verification/verify-otp', [
            'otp' => $capturedOtp === '000000' ? '999999' : '000000',
        ])
            ->assertStatus(422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['otp'], 'meta.errors');

        $this->postJson('/api/fundraiser-verification/verify-otp', [
            'otp' => $capturedOtp,
        ])
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success');

        $this->getJson('/api/fundraiser-verification/status')
            ->assertStatus(200)
            ->assertJsonPath('data.checklist.email_verified', true);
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

    public function test_kyc_requires_verified_otp_before_uploading_ktp_and_selfie(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        Http::fake();

        $this->postJson('/api/fundraiser-verification/kyc', [
            'ktp_image' => UploadedFile::fake()->image('ktp.jpg'),
            'selfie_image' => UploadedFile::fake()->image('selfie.jpg'),
        ])
            ->assertStatus(422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['otp'], 'meta.errors');

        Http::assertNothingSent();
    }

    public function test_submit_requires_completed_kyc_before_final_submission(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->verifyUserOtp($user);

        $this->postJson('/api/fundraiser-verification/submit', $this->validSubmitPayload($user))
            ->assertStatus(422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['kyc'], 'meta.errors');
    }

    public function test_full_wizard_flow_from_otp_kyc_draft_submit_to_admin_approve_and_reject(): void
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

        $this->verifyUserOtp($user);

        $this->postJson('/api/fundraiser-verification/kyc', [
            'ktp_image' => UploadedFile::fake()->image('ktp.jpg'),
            'selfie_image' => UploadedFile::fake()->image('selfie.jpg'),
        ])
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.status', FundraiserStatus::DRAFT->value)
            ->assertJsonPath('data.extracted_nik', '3201234567890001')
            ->assertJsonPath('data.face_detected_in_ktp', true)
            ->assertJsonPath('data.face_detected_in_selfie', true)
            ->assertJsonPath('data.face_matched', true);

        Http::assertSent(fn ($request): bool => $request->url() === 'https://kyc.dondu.co-id.id/verify-kyc');

        $this->postJson('/api/fundraiser-verification/kyc', [
            'ktp_image' => UploadedFile::fake()->image('ktp2.jpg'),
            'selfie_image' => UploadedFile::fake()->image('selfie2.jpg'),
        ])
            ->assertStatus(200)
            ->assertJsonPath('data.status', FundraiserStatus::DRAFT->value);

        $this->assertSame(1, FundraiserApplication::where('user_id', $user->id)->count());

        $submitResponse = $this->postJson('/api/fundraiser-verification/submit', $this->validSubmitPayload($user))
            ->assertStatus(201)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.full_name', 'Budi Santoso')
            ->assertJsonPath('data.nik', '3201234567890001')
            ->assertJsonPath('data.status', FundraiserStatus::PENDING_VERIFICATION->value);

        $applicationId = $submitResponse->json('data.id');
        $expectedAppNumber = 'PG-'.str_pad((string) $applicationId, 6, '0', STR_PAD_LEFT);
        $submitResponse->assertJsonPath('data.application_number', $expectedAppNumber);

        $this->assertDatabaseHas('fundraiser_applications', [
            'id' => $applicationId,
            'user_id' => $user->id,
            'application_number' => $expectedAppNumber,
            'status' => FundraiserStatus::PENDING_VERIFICATION->value,
            'bank_account_holder' => $user->name,
        ]);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'fundraiser_status' => FundraiserStatus::PENDING_VERIFICATION->value,
        ]);

        $this->postJson('/api/fundraiser-verification/submit', $this->validSubmitPayload($user))
            ->assertStatus(409)
            ->assertJsonPath('meta.status', 'error');

        $this->getJson('/api/fundraiser-verification/status')
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.application_number', $expectedAppNumber)
            ->assertJsonPath('data.status', FundraiserStatus::PENDING_VERIFICATION->value)
            ->assertJsonPath('data.kyc.extracted_nik', '3201********0001')
            ->assertJsonPath('data.application.nik', '3201********0001')
            ->assertJsonPath('data.checklist.email_verified', true)
            ->assertJsonPath('data.checklist.ktp_verified', true)
            ->assertJsonPath('data.checklist.face_verified', true)
            ->assertJsonPath('data.checklist.personal_data_completed', true)
            ->assertJsonPath('data.checklist.bank_account_completed', true);

        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $this->postJson("/api/admin/fundraiser-verifications/{$applicationId}/approve")
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.status', FundraiserStatus::APPROVED->value);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'fundraiser_status' => FundraiserStatus::APPROVED->value,
        ]);

        $secondUser = User::factory()->create();
        Sanctum::actingAs($secondUser);
        $this->verifyUserOtp($secondUser);
        $this->postJson('/api/fundraiser-verification/kyc', [
            'ktp_image' => UploadedFile::fake()->image('ktp.jpg'),
            'selfie_image' => UploadedFile::fake()->image('selfie.jpg'),
        ])->assertStatus(200);

        $secondSubmit = $this->postJson('/api/fundraiser-verification/submit', $this->validSubmitPayload($secondUser))
            ->assertStatus(201);
        $secondAppId = $secondSubmit->json('data.id');

        Sanctum::actingAs($admin);
        $this->postJson("/api/admin/fundraiser-verifications/{$secondAppId}/reject", [
            'rejection_reason' => 'Data rekening tidak sesuai dengan identitas KTP.',
        ])
            ->assertStatus(200)
            ->assertJsonPath('data.status', FundraiserStatus::REJECTED->value);

        Sanctum::actingAs($secondUser);
        $this->getJson('/api/fundraiser-verification/status')
            ->assertStatus(200)
            ->assertJsonPath('data.status', FundraiserStatus::REJECTED->value)
            ->assertJsonPath('data.rejection_reason', 'Data rekening tidak sesuai dengan identitas KTP.');
    }

    public function test_submit_rejects_nik_that_does_not_match_kyc_extracted_nik(): void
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

        $this->verifyUserOtp($user);

        $this->postJson('/api/fundraiser-verification/kyc', [
            'ktp_image' => UploadedFile::fake()->image('ktp.jpg'),
            'selfie_image' => UploadedFile::fake()->image('selfie.jpg'),
        ])->assertStatus(200);

        $payload = $this->validSubmitPayload($user);
        $payload['nik'] = '3201234567890002';

        $this->postJson('/api/fundraiser-verification/submit', $payload)
            ->assertStatus(422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['nik'], 'meta.errors');

        $application = FundraiserApplication::where('user_id', $user->id)->firstOrFail();
        $this->assertSame(FundraiserStatus::DRAFT, $application->status);
        $this->assertNull($application->nik);
        $this->assertSame('3201234567890001', $application->extracted_nik);
        $this->assertSame('3201234567890001', $application->ktp_number);
    }

    public function test_admin_cannot_submit_kyc_or_application(): void
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        Http::fake();

        $this->postJson('/api/fundraiser-verification/kyc', [
            'ktp_image' => UploadedFile::fake()->image('ktp.jpg'),
            'selfie_image' => UploadedFile::fake()->image('selfie.jpg'),
        ])
            ->assertStatus(403)
            ->assertJsonPath('meta.status', 'error');

        $this->postJson('/api/fundraiser-verification/submit', $this->validSubmitPayload($admin))
            ->assertStatus(403)
            ->assertJsonPath('meta.status', 'error');

        Http::assertNothingSent();
    }

    public function test_kyc_and_submit_validate_required_fields(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        Http::fake();

        $this->postJson('/api/fundraiser-verification/kyc', [])
            ->assertStatus(422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['ktp_image', 'selfie_image'], 'meta.errors');

        $this->postJson('/api/fundraiser-verification/submit', [])
            ->assertStatus(422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors([
                'full_name',
                'nik',
                'birth_place',
                'birth_date',
                'phone',
                'ktp_address',
                'gender',
                'bank_name',
                'bank_account_number',
                'bank_account_holder',
                'agreed_terms',
            ], 'meta.errors');

        Http::assertNothingSent();
    }

    public function test_kyc_rejects_face_mismatch_and_undetected_face(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->verifyUserOtp($user);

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

        $this->postJson('/api/fundraiser-verification/kyc', [
            'ktp_image' => UploadedFile::fake()->image('ktp.jpg'),
            'selfie_image' => UploadedFile::fake()->image('selfie.jpg'),
        ])
            ->assertStatus(422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['ktp_image'], 'meta.errors');

        $this->postJson('/api/fundraiser-verification/kyc', [
            'ktp_image' => UploadedFile::fake()->image('ktp.jpg'),
            'selfie_image' => UploadedFile::fake()->image('selfie.jpg'),
        ])
            ->assertStatus(422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['selfie_image'], 'meta.errors');

        $this->assertSame(0, FundraiserApplication::where('user_id', $user->id)->count());
    }

    public function test_kyc_handles_upstream_http_error_and_timeout(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->verifyUserOtp($user);

        Http::fake([
            'https://kyc.dondu.co-id.id/*' => Http::response(['success' => false, 'message' => 'Internal server error'], 500),
        ]);

        $this->postJson('/api/fundraiser-verification/kyc', [
            'ktp_image' => UploadedFile::fake()->image('ktp.jpg'),
            'selfie_image' => UploadedFile::fake()->image('selfie.jpg'),
        ])
            ->assertStatus(422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['kyc'], 'meta.errors');

        Http::fake([
            'https://kyc.dondu.co-id.id/*' => fn () => throw new ConnectionException('Connection timed out'),
        ]);

        $this->postJson('/api/fundraiser-verification/kyc', [
            'ktp_image' => UploadedFile::fake()->image('ktp.jpg'),
            'selfie_image' => UploadedFile::fake()->image('selfie.jpg'),
        ])
            ->assertStatus(422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['kyc'], 'meta.errors');
    }
}
