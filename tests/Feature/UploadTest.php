<?php

namespace Tests\Feature;

use App\Enums\FundraiserStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UploadTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guest_cannot_upload_file(): void
    {
        $this->postJson('/api/uploads', [
            'type' => 'avatar',
        ])->assertStatus(401);
    }

    public function test_active_user_can_upload_valid_image_and_respects_role_restrictions(): void
    {
        Storage::fake('public');

        $user = User::factory()->create([
            'fundraiser_status' => FundraiserStatus::NONE,
        ]);

        Sanctum::actingAs($user);

        $response = $this->post('/api/uploads', [
            'type' => 'item_image',
            'file' => UploadedFile::fake()->image('meja.jpg', 400, 400),
        ], ['Accept' => 'application/json']);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.type', 'item_image')
            ->assertJsonPath('data.visibility', 'public')
            ->assertJsonStructure([
                'data' => ['type', 'path', 'url', 'visibility'],
            ]);

        $storedPath = (string) $response->json('data.path');
        Storage::disk('public')->assertExists($storedPath);

        // Regular user cannot upload admin-only transfer_proof or fundraiser-only poster
        $this->post('/api/uploads', [
            'type' => 'transfer_proof',
            'file' => UploadedFile::fake()->image('bukti.jpg'),
        ], ['Accept' => 'application/json'])->assertStatus(403);

        $this->post('/api/uploads', [
            'type' => 'poster',
            'file' => UploadedFile::fake()->image('poster.jpg'),
        ], ['Accept' => 'application/json'])->assertStatus(403);
    }

    public function test_upload_validates_type_and_file_mime(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        Sanctum::actingAs($user);

        // Invalid upload type
        $this->post('/api/uploads', [
            'type' => 'unknown_type',
            'file' => UploadedFile::fake()->image('foto.jpg'),
        ], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['type'], 'meta.errors');

        // Invalid file extension (.txt for avatar)
        $this->post('/api/uploads', [
            'type' => 'avatar',
            'file' => UploadedFile::fake()->create('malware.txt', 10, 'text/plain'),
        ], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['file'], 'meta.errors');
    }
}
