<?php

namespace Tests\Feature;

use App\Enums\FundraiserStatus;
use App\Models\FundraiserApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FundraiserVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_submits_fundraiser_verification_and_ocr_endpoints_are_removed(): void
    {
        Storage::fake('local');

        $user = User::factory()->create([
            'name' => 'Nama Awal',
            'phone' => null,
            'address' => null,
            'fundraiser_status' => FundraiserStatus::NONE,
        ]);

        $ktpPath = 'kyc/ktp/'.$user->id.'/ktp-valid.jpg';
        Storage::disk('local')->put($ktpPath, 'ktp-binary');

        Sanctum::actingAs($user);

        // Removed OCR and face verification endpoints return 404
        $this->postJson('/api/fundraiser-verification/ocr', ['ktp_image_url' => $ktpPath])
            ->assertNotFound();
        $this->postJson('/api/fundraiser-verification/face', ['selfie_image_path' => 'kyc/selfie/'.$user->id.'/s.jpg'])
            ->assertNotFound();
        $this->postJson('/api/uploads', [
            'type' => 'selfie',
            'file' => UploadedFile::fake()->image('selfie.jpg'),
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['type'], 'meta.errors');

        $response = $this->postJson('/api/fundraiser-verification', [
            'name' => 'Budi Santoso',
            'phone' => '+6281234567890',
            'address' => 'Jl. Merdeka No. 10, Jakarta',
            'ktp_number' => '3171234567890123',
            'ktp_image_url' => $ktpPath,
            'bank_name' => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_name' => 'Budi Santoso',
            'agreed_terms' => true,
        ])->assertCreated()
            ->assertJsonPath('meta.code', 201)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.status', FundraiserStatus::PENDING_VERIFICATION->value)
            ->assertJsonPath('data.ktp_number', '************0123')
            ->assertJsonPath('data.bank_account_number', '******7890')
            ->assertJsonPath('data.has_ktp_document', true);

        $data = $response->json('data');
        $this->assertArrayNotHasKey('identity_data', $data);
        $this->assertArrayNotHasKey('ocr_status', $data);
        $this->assertArrayNotHasKey('verification_stage', $data);
        $this->assertArrayNotHasKey('face_status', $data);

        $this->assertDatabaseHas('fundraiser_applications', [
            'user_id' => $user->id,
            'ktp_number' => '3171234567890123',
            'ktp_image_url' => $ktpPath,
            'bank_name' => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_name' => 'Budi Santoso',
            'agreed_terms' => true,
            'status' => FundraiserStatus::PENDING_VERIFICATION->value,
        ]);

        $user->refresh();
        $this->assertSame('Budi Santoso', $user->name);
        $this->assertSame('+6281234567890', $user->phone);
        $this->assertSame('Jl. Merdeka No. 10, Jakarta', $user->address);
        $this->assertSame(FundraiserStatus::PENDING_VERIFICATION, $user->fundraiser_status);

        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $adminQueue = $this->getJson('/api/admin/fundraiser-verifications')
            ->assertOk()
            ->assertJsonPath('meta.pagination.total', 1);

        $adminItem = $adminQueue->json('data.0');
        $this->assertArrayNotHasKey('identity_data', $adminItem);
        $this->assertArrayNotHasKey('ocr_status', $adminItem);
        $this->assertArrayNotHasKey('verification_stage', $adminItem);
        $this->assertArrayNotHasKey('has_selfie_document', $adminItem);

        $this->get('/api/admin/fundraiser-verifications/'.$data['id'].'/selfie')
            ->assertNotFound();
    }

    public function test_resubmission_updates_existing_revision_needed_application_with_field_aliases(): void
    {
        Storage::fake('local');

        $user = User::factory()->create([
            'fundraiser_status' => FundraiserStatus::REVISION_NEEDED,
        ]);
        $newKtpPath = 'kyc/ktp/'.$user->id.'/ktp-revisi.jpg';
        Storage::disk('local')->put($newKtpPath, 'ktp-revised');

        $existing = FundraiserApplication::factory()->revisionNeeded()->create([
            'user_id' => $user->id,
            'ktp_number' => '3171000000000001',
            'admin_notes' => 'Foto KTP buram.',
        ]);

        Sanctum::actingAs($user);

        $this->postJson('/api/fundraiser-verification', [
            'nik' => '3171999999999999',
            'identity_card_url' => $newKtpPath,
            'agreed_terms' => true,
        ])->assertCreated()
            ->assertJsonPath('data.id', $existing->id)
            ->assertJsonPath('data.status', FundraiserStatus::PENDING_VERIFICATION->value)
            ->assertJsonPath('data.admin_notes', null);

        $this->assertDatabaseCount('fundraiser_applications', 1);
        $existing->refresh();
        $this->assertSame('3171999999999999', $existing->ktp_number);
        $this->assertSame($newKtpPath, $existing->ktp_image_url);
        $this->assertNull($existing->admin_notes);
        $this->assertNull($existing->reviewed_at);
        $this->assertSame(FundraiserStatus::PENDING_VERIFICATION, $user->fresh()->fundraiser_status);
    }

    public function test_submission_rejects_unauthenticated_invalid_payload_unowned_ktp_duplicate_and_admin_401_422(): void
    {
        Storage::fake('local');

        // 401 when unauthenticated
        $this->postJson('/api/fundraiser-verification', [])
            ->assertUnauthorized()
            ->assertJsonPath('meta.code', 401);

        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $otherKtpPath = 'kyc/ktp/'.$otherUser->id.'/other-ktp.jpg';
        $ownKtpPath = 'kyc/ktp/'.$user->id.'/own-ktp.jpg';
        Storage::disk('local')->put($otherKtpPath, 'other');
        Storage::disk('local')->put($ownKtpPath, 'own');

        Sanctum::actingAs($user);

        // 422 on missing required fields
        $this->postJson('/api/fundraiser-verification', [])
            ->assertUnprocessable()
            ->assertJsonPath('meta.errors.ktp_number.0', trans('fundraiser.ktp_number_required'))
            ->assertJsonPath('meta.errors.ktp_image_url.0', trans('fundraiser.ktp_image_required'))
            ->assertJsonPath('meta.errors.agreed_terms.0', trans('fundraiser.terms_required'));

        // 422 when using another user's private KTP upload path
        $this->postJson('/api/fundraiser-verification', [
            'ktp_number' => '3171234567890123',
            'ktp_image_url' => $otherKtpPath,
            'agreed_terms' => true,
        ])->assertUnprocessable()
            ->assertJsonPath('meta.errors.ktp_image_url.0', trans('upload.path_invalid'));

        // 422 when already pending verification
        $user->update(['fundraiser_status' => FundraiserStatus::PENDING_VERIFICATION]);
        $this->postJson('/api/fundraiser-verification', [
            'ktp_number' => '3171234567890123',
            'ktp_image_url' => $ownKtpPath,
            'agreed_terms' => true,
        ])->assertUnprocessable()
            ->assertJsonPath('meta.errors.fundraiser.0', trans('fundraiser.already_submitted'));

        // 422 when admin attempts to submit fundraiser verification
        $admin = User::factory()->admin()->create();
        $adminKtpPath = 'kyc/ktp/'.$admin->id.'/admin-ktp.jpg';
        Storage::disk('local')->put($adminKtpPath, 'admin-ktp');
        Sanctum::actingAs($admin);

        $this->postJson('/api/fundraiser-verification', [
            'ktp_number' => '3171234567890123',
            'ktp_image_url' => $adminKtpPath,
            'agreed_terms' => true,
        ])->assertUnprocessable()
            ->assertJsonPath('meta.errors.fundraiser.0', trans('fundraiser.admin_cannot_submit'));
    }
}
