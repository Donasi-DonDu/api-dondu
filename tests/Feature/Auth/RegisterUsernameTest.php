<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegisterUsernameTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_complete_fails_when_username_is_missing(): void
    {
        $response = $this->postJson('/api/register/complete', [
            'email' => 'user@example.com',
            'registration_token' => str_repeat('a', 64),
            'name' => 'Test User',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'terms' => true,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['username']);
    }

    public function test_register_complete_fails_when_username_is_already_taken(): void
    {
        User::factory()->create([
            'username' => 'existinguser',
            'email' => 'other@example.com',
            'role' => 'user',
            'account_status' => 'aktif',
        ]);

        $response = $this->postJson('/api/register/complete', [
            'email' => 'newuser@example.com',
            'registration_token' => str_repeat('a', 64),
            'username' => 'existinguser',
            'name' => 'New User',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'terms' => true,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['username']);
    }
}
