<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProfilePasswordTest extends TestCase
{
    use DatabaseTransactions;

    public function test_authenticated_user_can_update_password_and_old_tokens_are_revoked(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('OldPassword123!'),
        ]);

        $user->createToken('existing-session');
        Sanctum::actingAs($user);

        $this->putJson('/api/profile/password', [
            'current_password' => 'OldPassword123!',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $user->refresh();
        $this->assertTrue(Hash::check('NewPassword123!', $user->password));
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_update_password_fails_when_current_password_is_wrong(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('OldPassword123!'),
        ]);

        Sanctum::actingAs($user);

        $this->putJson('/api/profile/password', [
            'current_password' => 'SalahBanget!',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['current_password'], 'meta.errors');
    }

    public function test_update_password_fails_when_new_password_same_or_unconfirmed(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('OldPassword123!'),
        ]);

        Sanctum::actingAs($user);

        // Sama dengan password lama
        $this->putJson('/api/profile/password', [
            'current_password' => 'OldPassword123!',
            'password' => 'OldPassword123!',
            'password_confirmation' => 'OldPassword123!',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['password'], 'meta.errors');

        // Konfirmasi tidak cocok
        $this->putJson('/api/profile/password', [
            'current_password' => 'OldPassword123!',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'BedaKonfirmasi!',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['password'], 'meta.errors');
    }

    public function test_guest_cannot_update_password(): void
    {
        $this->putJson('/api/profile/password', [
            'current_password' => 'OldPassword123!',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])->assertStatus(401);
    }
}
