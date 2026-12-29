<?php

namespace Tests\Feature;

use App\Enums\CampaignStatus;
use App\Enums\ItemDonationStatus;
use App\Enums\WithdrawalStatus;
use App\Models\Campaign;
use App\Models\FundraiserApplication;
use App\Models\ItemDonation;
use App\Models\User;
use App\Models\Withdrawal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_without_approved_fundraiser_hides_verified_identity_and_bank_account(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user, ['access']);

        $this->getJson('/api/profile')
            ->assertStatus(200)
            ->assertJsonPath('data.is_google_account', false)
            ->assertJsonPath('data.verified_identity', null)
            ->assertJsonPath('data.bank_account', null);
    }

    public function test_profile_with_approved_fundraiser_returns_masked_identity_and_bank_account(): void
    {
        $user = User::factory()->verified()->create([
            'google_id' => 'google-123456',
        ]);

        $application = $this->createApprovedApplication($user);

        Sanctum::actingAs($user, ['access']);

        $this->getJson('/api/profile')
            ->assertStatus(200)
            ->assertJsonPath('data.is_google_account', true)
            ->assertJsonPath('data.verified_identity.full_name', 'Budi Santoso')
            ->assertJsonPath('data.verified_identity.nik_masked', '3171********0123')
            ->assertJsonPath('data.verified_identity.birth_place', 'Jakarta')
            ->assertJsonPath('data.verified_identity.birth_date', '1995-05-15')
            ->assertJsonPath('data.verified_identity.registration_number', $application->application_number)
            ->assertJsonPath('data.bank_account.bank_name', 'BCA')
            ->assertJsonPath('data.bank_account.bank_account_holder', 'Budi Santoso')
            ->assertJsonPath('data.bank_account.account_number_masked', '**** **** 7890');
    }

    public function test_fundraiser_can_update_bank_account_when_no_pending_withdrawal(): void
    {
        $user = User::factory()->verified()->create();
        $this->createApprovedApplication($user);

        Sanctum::actingAs($user, ['access']);

        $this->putJson('/api/profile/bank-account', [
            'bank_name' => 'Mandiri',
            'bank_account_number' => '9988776654321',
            'bank_account_holder' => 'Budi Santoso Baru',
        ])
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.bank_account.bank_name', 'Mandiri')
            ->assertJsonPath('data.bank_account.bank_account_holder', 'Budi Santoso Baru')
            ->assertJsonPath('data.bank_account.account_number_masked', '**** **** 4321');

        $this->assertDatabaseHas('fundraiser_applications', [
            'user_id' => $user->id,
            'bank_name' => 'Mandiri',
            'bank_account_number' => '9988776654321',
            'bank_account_holder' => 'Budi Santoso Baru',
            'bank_account_name' => 'Budi Santoso Baru',
        ]);
    }

    public function test_update_bank_account_forbidden_for_non_approved_fundraiser(): void
    {
        $regularUser = User::factory()->create();
        Sanctum::actingAs($regularUser, ['access']);

        $this->putJson('/api/profile/bank-account', [
            'bank_name' => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_holder' => 'Bukan Fundraiser',
        ])
            ->assertStatus(403)
            ->assertJsonPath('meta.status', 'error');

        $pendingUser = User::factory()->pendingVerification()->create();
        FundraiserApplication::create([
            ...$this->applicationAttributes($pendingUser),
            'status' => 'pending',
        ]);

        Sanctum::actingAs($pendingUser, ['access']);

        $this->putJson('/api/profile/bank-account', [
            'bank_name' => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_holder' => 'Menunggu Verifikasi',
        ])
            ->assertStatus(403)
            ->assertJsonPath('meta.status', 'error');
    }

    public function test_update_bank_account_rejected_when_pending_withdrawal_exists(): void
    {
        $user = User::factory()->verified()->create();
        $this->createApprovedApplication($user);

        $campaign = Campaign::factory()->create([
            'user_id' => $user->id,
            'status' => CampaignStatus::COMPLETED->value,
        ]);

        Withdrawal::create([
            'campaign_id' => $campaign->id,
            'user_id' => $user->id,
            'amount' => 100000,
            'bank_name' => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_name' => 'Budi Santoso',
            'purpose_note' => 'Pencairan yang masih menunggu verifikasi.',
            'status' => WithdrawalStatus::Pending->value,
        ]);

        Sanctum::actingAs($user, ['access']);

        $this->putJson('/api/profile/bank-account', [
            'bank_name' => 'BRI',
            'bank_account_number' => '111122223333',
            'bank_account_holder' => 'Budi Santoso',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['bank_account'], 'meta.errors');

        $this->assertDatabaseHas('fundraiser_applications', [
            'user_id' => $user->id,
            'bank_name' => 'BCA',
        ]);
    }

    public function test_manual_user_can_delete_account_with_password_and_revokes_tokens_and_items(): void
    {
        $user = User::factory()->verified()->create([
            'password' => Hash::make('Password123!'),
        ]);

        $token = $user->createToken('test', ['access'])->plainTextToken;

        $availableItem = ItemDonation::factory()->create([
            'user_id' => $user->id,
            'status' => ItemDonationStatus::Available->value,
        ]);

        $unavailableItem = ItemDonation::factory()->unavailable()->create([
            'user_id' => $user->id,
        ]);

        $this->withToken($token)
            ->deleteJson('/api/profile', ['password' => 'WrongPassword!'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['password'], 'meta.errors');

        $this->withToken($token)
            ->deleteJson('/api/profile', ['password' => 'Password123!'])
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success');

        $this->assertSoftDeleted('users', ['id' => $user->id]);
        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_id' => $user->id,
        ]);
        $this->assertDatabaseHas('item_donations', [
            'id' => $availableItem->id,
            'status' => ItemDonationStatus::Unavailable->value,
        ]);
        $this->assertDatabaseHas('item_donations', [
            'id' => $unavailableItem->id,
            'status' => ItemDonationStatus::Unavailable->value,
        ]);

        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/profile')
            ->assertStatus(401);
    }

    public function test_google_user_can_delete_account_with_confirmation_text(): void
    {
        $user = User::factory()->create([
            'google_id' => 'google-delete-1',
        ]);

        $token = $user->createToken('test', ['access'])->plainTextToken;

        $this->withToken($token)
            ->deleteJson('/api/profile', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['confirmation'], 'meta.errors');

        $this->withToken($token)
            ->deleteJson('/api/profile', ['confirmation' => 'HAPUS'])
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success');

        $this->assertSoftDeleted('users', ['id' => $user->id]);
        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_id' => $user->id,
        ]);
    }

    public function test_delete_account_rejected_when_open_campaign_or_pending_withdrawal_exists(): void
    {
        $password = 'Password123!';
        $user = User::factory()->verified()->create([
            'password' => Hash::make($password),
        ]);

        Sanctum::actingAs($user, ['access']);

        Campaign::factory()->create([
            'user_id' => $user->id,
            'status' => CampaignStatus::ACTIVE->value,
        ]);

        $this->deleteJson('/api/profile', ['password' => $password])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['account'], 'meta.errors');

        $userWithDraft = User::factory()->verified()->create([
            'password' => Hash::make($password),
        ]);
        Sanctum::actingAs($userWithDraft, ['access']);

        Campaign::factory()->create([
            'user_id' => $userWithDraft->id,
            'status' => CampaignStatus::DRAFT->value,
        ]);

        $this->deleteJson('/api/profile', ['password' => $password])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['account'], 'meta.errors');

        $userWithPendingWithdrawal = User::factory()->verified()->create([
            'password' => Hash::make($password),
        ]);
        Sanctum::actingAs($userWithPendingWithdrawal, ['access']);

        $completedCampaign = Campaign::factory()->create([
            'user_id' => $userWithPendingWithdrawal->id,
            'status' => CampaignStatus::COMPLETED->value,
        ]);

        Withdrawal::create([
            'campaign_id' => $completedCampaign->id,
            'user_id' => $userWithPendingWithdrawal->id,
            'amount' => 150000,
            'bank_name' => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_name' => 'Budi Santoso',
            'purpose_note' => 'Pencairan yang masih menunggu verifikasi.',
            'status' => WithdrawalStatus::Pending->value,
        ]);

        $this->deleteJson('/api/profile', ['password' => $password])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['account'], 'meta.errors');

        $this->assertDatabaseHas('users', [
            'id' => $userWithPendingWithdrawal->id,
            'deleted_at' => null,
        ]);
    }

    public function test_profile_normalizes_google_local_and_empty_avatars(): void
    {
        Storage::fake('public');

        $googleAvatar = 'https://lh3.googleusercontent.com/a/profile-avatar';
        $googleUser = User::factory()->create(['avatar' => $googleAvatar]);
        Sanctum::actingAs($googleUser, ['access']);

        $this->getJson('/api/profile')
            ->assertStatus(200)
            ->assertJsonPath('data.avatar', $googleAvatar);

        $localPath = 'avatars/'.$googleUser->id.'/custom.jpg';
        Storage::disk('public')->put($localPath, 'fake-image');

        $this->putJson('/api/profile', ['avatar' => $localPath])
            ->assertStatus(200)
            ->assertJsonPath('data.avatar', Storage::disk('public')->url($localPath));

        $this->getJson('/api/profile')
            ->assertStatus(200)
            ->assertJsonPath('data.avatar', Storage::disk('public')->url($localPath));

        $this->putJson('/api/profile', ['avatar' => null])
            ->assertStatus(200)
            ->assertJsonPath('data.avatar', null);

        $emptyAvatarUser = User::factory()->create(['avatar' => '']);
        Sanctum::actingAs($emptyAvatarUser, ['access']);

        $this->getJson('/api/profile')
            ->assertStatus(200)
            ->assertJsonPath('data.avatar', null);
    }

    private function createApprovedApplication(User $user, array $overrides = []): FundraiserApplication
    {
        return FundraiserApplication::create([
            ...$this->applicationAttributes($user),
            'status' => 'approved',
            ...$overrides,
        ]);
    }

    private function applicationAttributes(User $user): array
    {
        return [
            'user_id' => $user->id,
            'application_number' => 'PG-'.str_pad((string) $user->id, 6, '0', STR_PAD_LEFT),
            'full_name' => 'Budi Santoso',
            'nik' => '3171234567890123',
            'ktp_number' => '3171234567890123',
            'birth_place' => 'Jakarta',
            'birth_date' => '1995-05-15',
            'ktp_image_url' => 'fundraiser/ktp/'.$user->id.'/ktp.jpg',
            'bank_name' => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_name' => 'Budi Santoso',
            'bank_account_holder' => 'Budi Santoso',
            'agreed_terms' => true,
        ];
    }
}
