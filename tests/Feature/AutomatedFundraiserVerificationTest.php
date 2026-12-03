<?php

namespace Tests\Feature;

use App\Enums\FundraiserStatus;
use App\Models\FundraiserApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AutomatedFundraiserVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_rejected_application_can_resubmit_and_kyc_result_is_returned(): void
    {
        Storage::fake('local');
        Http::fake([
            'https://dondu-kyc-api.onrender.com/verify-kyc' => Http::response([
                'success' => true,
                'data' => [
                    'extracted_nik' => '3171234567890123',
                    'face_detected_in_ktp' => true,
                    'face_detected_in_selfie' => true,
                    'similarity_score' => 0.5877,
                    'is_matched' => true,
                ],
            ]),
        ]);

        $user = User::factory()->create(['fundraiser_status' => FundraiserStatus::NONE]);
        FundraiserApplication::factory()->rejected()->create(['user_id' => $user->id]);
        Sanctum::actingAs($user);

        $response = $this->post('/api/fundraiser-verifications', [
            'full_name' => 'Budi Santoso',
            'nik' => '3171234567890123',
            'ktp_image' => UploadedFile::fake()->image('ktp.jpg'),
            'selfie_image' => UploadedFile::fake()->image('selfie.jpg'),
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.extracted_nik', '3171234567890123')
            ->assertJsonPath('data.face_similarity_score', '0.5877')
            ->assertJsonPath('data.face_matched', true);

        Http::assertSent(fn ($request): bool => $request->url() === 'https://dondu-kyc-api.onrender.com/verify-kyc'
            && $request->hasHeader('X-API-Key'));

        $application = FundraiserApplication::query()->latest('id')->firstOrFail();
        Storage::disk('local')->assertExists($application->ktp_image_path);
        Storage::disk('local')->assertExists($application->selfie_image_path);
    }

    public function test_pending_application_blocks_duplicate_submission_but_rejected_does_not(): void
    {
        $user = User::factory()->create(['fundraiser_status' => FundraiserStatus::NONE]);
        FundraiserApplication::factory()->create([
            'user_id' => $user->id,
            'status' => FundraiserStatus::Pending,
        ]);
        Sanctum::actingAs($user);

        $this->post('/api/fundraiser-verifications', [
            'full_name' => 'Budi Santoso',
            'nik' => '3171234567890123',
            'ktp_image' => UploadedFile::fake()->image('ktp.jpg'),
            'selfie_image' => UploadedFile::fake()->image('selfie.jpg'),
        ])->assertUnprocessable()
            ->assertJsonPath('meta.errors.fundraiser.0', trans('fundraiser.already_submitted'));
    }

    public function test_legacy_pending_verification_does_not_block_automated_submission(): void
    {
        Storage::fake('local');
        Http::fake([
            '*' => Http::response([
                'success' => true,
                'data' => [
                    'face_detected_in_ktp' => true,
                    'face_detected_in_selfie' => true,
                    'is_matched' => true,
                ],
            ]),
        ]);

        $user = User::factory()->create(['fundraiser_status' => FundraiserStatus::NONE]);
        FundraiserApplication::factory()->create([
            'user_id' => $user->id,
            'status' => FundraiserStatus::PENDING_VERIFICATION,
        ]);
        Sanctum::actingAs($user);

        $this->post('/api/fundraiser-verifications', [
            'full_name' => 'Budi Santoso',
            'nik' => '3171234567890123',
            'ktp_image' => UploadedFile::fake()->image('ktp.jpg'),
            'selfie_image' => UploadedFile::fake()->image('selfie.jpg'),
        ])->assertCreated();
    }

    public function test_failed_face_detection_returns_422_without_creating_application(): void
    {
        Storage::fake('local');
        Http::fake([
            '*' => Http::response([
                'success' => true,
                'data' => [
                    'face_detected_in_ktp' => false,
                    'face_detected_in_selfie' => true,
                    'is_matched' => false,
                ],
            ]),
        ]);

        $user = User::factory()->create(['fundraiser_status' => FundraiserStatus::NONE]);
        Sanctum::actingAs($user);

        $this->post('/api/fundraiser-verifications', [
            'full_name' => 'Budi Santoso',
            'nik' => '3171234567890123',
            'ktp_image' => UploadedFile::fake()->image('ktp.jpg'),
            'selfie_image' => UploadedFile::fake()->image('selfie.jpg'),
        ])->assertUnprocessable()
            ->assertJsonPath('meta.errors.ktp_image.0', trans('fundraiser.ktp_face_not_detected'));

        $this->assertDatabaseMissing('fundraiser_applications', ['user_id' => $user->id]);
        Storage::disk('local')->assertDirectoryEmpty('fundraiser/ktp/'.$user->id);
        Storage::disk('local')->assertDirectoryEmpty('fundraiser/selfie/'.$user->id);
    }
}
