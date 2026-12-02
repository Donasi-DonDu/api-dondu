<?php

namespace Tests\Feature;

use App\Enums\FundraiserStatus;
use App\Models\FundraiserApplication;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FundraiserIdentityVerificationTest extends TestCase
{
    public function test_ocr_result_is_read_only_and_draft_is_not_visible_to_admin(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $ktpPath = 'kyc/ktp/'.$user->id.'/ktp.jpg';
        Storage::disk('local')->put($ktpPath, 'ktp');

        Sanctum::actingAs($user);
        $this->postJson('/api/fundraiser-verification/ocr', [
            'ktp_image_url' => $ktpPath,
            'ktp_number' => '3171230501990001',
            'name' => 'Nama Dari KTP',
        ])->assertOk()
            ->assertJsonPath('data.verification_stage', 'ocr_completed')
            ->assertJsonPath('data.identity_data.name', 'Nama Dari KTP');

        $this->assertDatabaseHas('fundraiser_applications', [
            'user_id' => $user->id,
            'ktp_number' => '3171230501990001',
            'status' => FundraiserStatus::DRAFT->value,
            'verification_stage' => 'ocr_completed',
        ]);

        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);
        $this->getJson('/api/admin/fundraiser-verifications')
            ->assertOk()
            ->assertJsonPath('meta.pagination.total', 0);
    }

    public function test_local_nik_validation_rejects_an_invalid_nik(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $ktpPath = 'kyc/ktp/'.$user->id.'/ktp.jpg';
        Storage::disk('local')->put($ktpPath, 'ktp');

        Sanctum::actingAs($user);
        $this->postJson('/api/fundraiser-verification/ocr', [
            'ktp_image_url' => $ktpPath,
            'ktp_number' => '3171234567890123',
        ])->assertUnprocessable()
            ->assertJsonPath('meta.errors.ktp_number.0', trans('fundraiser.ktp_number_invalid'));
    }

    public function test_face_verification_is_required_before_submission_and_identity_payload_is_ignored(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $ktpPath = 'kyc/ktp/'.$user->id.'/ktp.jpg';
        $selfiePath = 'kyc/selfie/'.$user->id.'/selfie.jpg';
        Storage::disk('local')->put($ktpPath, 'ktp');
        Storage::disk('local')->put($selfiePath, 'selfie');

        $application = FundraiserApplication::factory()->create([
            'user_id' => $user->id,
            'status' => FundraiserStatus::DRAFT,
            'verification_stage' => 'ocr_completed',
            'ktp_number' => '3171230501990001',
            'ktp_image_url' => $ktpPath,
            'ocr_data' => [
                'nik' => '3171230501990001',
                'name' => 'Nama Dari KTP',
                'address' => 'Alamat Dari KTP',
            ],
        ]);

        Sanctum::actingAs($user);
        $this->postJson('/api/fundraiser-verification/face', [
            'selfie_image_path' => $selfiePath,
        ])->assertOk()
            ->assertJsonPath('data.verification_stage', 'face_verified');

        Storage::disk('local')->assertExists($ktpPath);
        Storage::disk('local')->assertExists($selfiePath);
        $this->assertDatabaseHas('fundraiser_applications', [
            'id' => $application->id,
            'face_status' => 'manual_review',
            'selfie_image_path' => $selfiePath,
        ]);

        $this->postJson('/api/fundraiser-verification', [
            'ktp_number' => '0000000000000000',
            'phone' => '+62811111111',
            'bank_name' => 'Bank DonDu',
            'bank_account_number' => '1234567890',
            'bank_account_name' => 'Nama Dari KTP',
            'agreed_terms' => true,
        ])->assertCreated()
            ->assertJsonPath('data.status', 'pending_verification');

        $this->assertSame('3171230501990001', $application->fresh()->ktp_number);
        $this->assertSame('Nama Dari KTP', $user->fresh()->name);
        $this->assertSame(FundraiserStatus::PENDING_VERIFICATION, $user->fresh()->fundraiser_status);

        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);
        $this->get("/api/admin/fundraiser-verifications/{$application->id}/selfie")
            ->assertOk();
    }
}
