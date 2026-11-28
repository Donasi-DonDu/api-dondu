<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UploadTest extends TestCase
{
    use DatabaseTransactions;

    public function test_active_user_uploads_private_ktp_image_and_pdf_to_local_disk_with_null_url(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $imageResponse = $this->postJson('/api/uploads', [
            'type' => 'ktp',
            'file' => UploadedFile::fake()->image('../../secret-ktp.webp'),
        ]);

        $imageResponse->assertCreated()
            ->assertJsonPath('meta.code', 201)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.type', 'ktp')
            ->assertJsonPath('data.url', null)
            ->assertJsonPath('data.visibility', 'private');

        $imagePath = $imageResponse->json('data.path');
        $this->assertStringStartsWith('kyc/ktp/'.$user->id.'/', $imagePath);
        $this->assertStringNotContainsString('secret-ktp', $imagePath);
        Storage::disk('local')->assertExists($imagePath);
        Storage::disk('public')->assertMissing($imagePath);

        $pdfResponse = $this->postJson('/api/uploads', [
            'type' => 'ktp',
            'file' => UploadedFile::fake()->create('ktp.pdf', 512, 'application/pdf'),
        ]);

        $pdfResponse->assertCreated()
            ->assertJsonPath('data.type', 'ktp')
            ->assertJsonPath('data.url', null)
            ->assertJsonPath('data.visibility', 'private');
        Storage::disk('local')->assertExists($pdfResponse->json('data.path'));
    }

    public function test_public_upload_types_store_to_public_disk_and_return_path_and_url(): void
    {
        Storage::fake('public');

        $regularUser = User::factory()->create();
        Sanctum::actingAs($regularUser);

        foreach (['avatar', 'item_image'] as $type) {
            $response = $this->postJson('/api/uploads', [
                'type' => $type,
                'file' => UploadedFile::fake()->image("{$type}.jpg"),
            ]);

            $response->assertCreated()
                ->assertJsonPath('data.type', $type)
                ->assertJsonPath('data.visibility', 'public');
            $this->assertNotNull($response->json('data.url'));
            Storage::disk('public')->assertExists($response->json('data.path'));
        }

        $fundraiser = User::factory()->fundraiser()->create();
        Sanctum::actingAs($fundraiser);

        $posterResponse = $this->postJson('/api/uploads', [
            'type' => 'poster',
            'file' => UploadedFile::fake()->image('poster.png'),
        ]);
        $posterResponse->assertCreated()
            ->assertJsonPath('data.type', 'poster')
            ->assertJsonPath('data.visibility', 'public');
        $this->assertNotNull($posterResponse->json('data.url'));
        Storage::disk('public')->assertExists($posterResponse->json('data.path'));

        $reportResponse = $this->postJson('/api/uploads', [
            'type' => 'usage_report',
            'file' => UploadedFile::fake()->create('report.pdf', 1024, 'application/pdf'),
        ]);
        $reportResponse->assertCreated()
            ->assertJsonPath('data.type', 'usage_report')
            ->assertJsonPath('data.visibility', 'public');
        $this->assertNotNull($reportResponse->json('data.url'));
        Storage::disk('public')->assertExists($reportResponse->json('data.path'));

        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $proofResponse = $this->postJson('/api/uploads', [
            'type' => 'transfer_proof',
            'file' => UploadedFile::fake()->create('proof.pdf', 1024, 'application/pdf'),
        ]);
        $proofResponse->assertCreated()
            ->assertJsonPath('data.type', 'transfer_proof')
            ->assertJsonPath('data.visibility', 'public');
        $this->assertNotNull($proofResponse->json('data.url'));
        Storage::disk('public')->assertExists($proofResponse->json('data.path'));
    }

    public function test_upload_role_restrictions_return_403_with_standard_envelope(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        foreach (['poster', 'usage_report', 'transfer_proof'] as $restrictedType) {
            $this->postJson('/api/uploads', [
                'type' => $restrictedType,
                'file' => UploadedFile::fake()->image('file.png'),
            ])->assertForbidden()
                ->assertJsonPath('meta.code', 403)
                ->assertJsonPath('meta.status', 'error')
                ->assertJsonPath('data', null)
                ->assertJsonPath('success', false)
                ->assertJsonMissingPath('meta.errors');
        }
    }

    public function test_upload_rejects_invalid_type_mime_and_oversized_file_with_meta_errors(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/uploads', [
            'type' => 'unknown',
            'file' => UploadedFile::fake()->image('file.svg'),
        ])->assertUnprocessable()
            ->assertJsonPath('meta.code', 422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonPath('data', null)
            ->assertJsonPath('success', false)
            ->assertJsonValidationErrors(['type'], 'meta.errors');

        // avatar only allows jpg, jpeg, png, webp (not pdf)
        $this->postJson('/api/uploads', [
            'type' => 'avatar',
            'file' => UploadedFile::fake()->create('avatar.pdf', 100, 'application/pdf'),
        ])->assertUnprocessable()
            ->assertJsonPath('meta.code', 422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonPath('data', null)
            ->assertJsonPath('success', false)
            ->assertJsonValidationErrors(['file'], 'meta.errors');

        // ktp max size is 2048 KB
        $this->postJson('/api/uploads', [
            'type' => 'ktp',
            'file' => UploadedFile::fake()->create('ktp.pdf', 3000, 'application/pdf'),
        ])->assertUnprocessable()
            ->assertJsonPath('meta.code', 422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonPath('data', null)
            ->assertJsonPath('success', false)
            ->assertJsonValidationErrors(['file'], 'meta.errors');
    }

    public function test_upload_requires_authentication(): void
    {
        $this->postJson('/api/uploads', [
            'type' => 'ktp',
            'file' => UploadedFile::fake()->image('ktp.jpg'),
        ])->assertUnauthorized()
            ->assertJsonPath('meta.code', 401)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonPath('data', null)
            ->assertJsonPath('success', false)
            ->assertJsonMissingPath('meta.errors');
    }
}
