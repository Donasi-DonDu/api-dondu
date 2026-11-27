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

    public function test_active_user_uploads_private_kyc_document_to_local_disk(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/uploads', [
            'type' => 'kyc_ktp',
            'file' => UploadedFile::fake()->image('ktp.jpg'),
        ]);

        $response->assertCreated()
            ->assertJsonPath('meta.code', 201)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.type', 'kyc_ktp');
        $path = $response->json('data.path');

        $this->assertStringStartsWith('kyc/ktp/'.$user->id.'/', $path);
        Storage::disk('local')->assertExists($path);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_approved_fundraiser_uploads_campaign_poster_to_public_disk(): void
    {
        Storage::fake('public');
        $user = User::factory()->fundraiser()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/uploads', [
            'type' => 'campaign_poster',
            'file' => UploadedFile::fake()->image('poster.png'),
        ]);

        $response->assertCreated()
            ->assertJsonPath('meta.code', 201)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('success', true);
        Storage::disk('public')->assertExists($response->json('data.path'));
    }

    public function test_campaign_poster_requires_an_approved_fundraiser(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/uploads', [
            'type' => 'campaign_poster',
            'file' => UploadedFile::fake()->image('poster.png'),
        ])->assertForbidden()
            ->assertJsonPath('meta.code', 403)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonPath('data', null)
            ->assertJsonPath('success', false)
            ->assertJsonMissingPath('meta.errors');
    }

    public function test_upload_rejects_invalid_type_and_disallowed_file(): void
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

        $this->postJson('/api/uploads', [
            'type' => 'kyc_ktp',
            'file' => UploadedFile::fake()->create('file.pdf', 10, 'application/pdf'),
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
            'type' => 'kyc_ktp',
            'file' => UploadedFile::fake()->image('ktp.jpg'),
        ])->assertUnauthorized()
            ->assertJsonPath('meta.code', 401)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonPath('data', null)
            ->assertJsonPath('success', false)
            ->assertJsonMissingPath('meta.errors');
    }
}
