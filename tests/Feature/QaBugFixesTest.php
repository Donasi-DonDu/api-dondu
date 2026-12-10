<?php

namespace Tests\Feature;

use App\Enums\CampaignStatus;
use App\Enums\DonationType;
use App\Enums\FundraiserStatus;
use App\Enums\MoneyDonationStatus;
use App\Enums\WithdrawalStatus;
use App\Models\Campaign;
use App\Models\CampaignCategory;
use App\Models\FundraiserApplication;
use App\Models\FundraiserVerificationOtp;
use App\Models\MoneyDonation;
use App\Models\Otp;
use App\Models\User;
use App\Models\Withdrawal;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class QaBugFixesTest extends TestCase
{
    use DatabaseTransactions;

    public function test_forgot_password_otp_failed_attempts_persist_and_lock_out_after_five_failures(): void
    {
        $user = User::factory()->create([
            'google_id' => null,
        ]);

        $otpRecord = Otp::create([
            'email' => $user->email,
            'otp' => Hash::make('123456'),
            'attempts' => 0,
            'sent_at' => now(),
            'expires_at' => now()->addMinutes(5),
            'verified_at' => null,
        ]);

        for ($attempt = 1; $attempt <= 4; $attempt++) {
            $this->postJson('/api/forgot-password/verify-otp', [
                'email' => $user->email,
                'otp' => '000000',
            ])->assertStatus(422);

            $this->assertSame($attempt, $otpRecord->fresh()->attempts);
        }

        $this->postJson('/api/forgot-password/verify-otp', [
            'email' => $user->email,
            'otp' => '000000',
        ])->assertStatus(429);

        $this->assertSoftDeleted('otps', [
            'id' => $otpRecord->id,
        ]);
    }

    public function test_profile_password_change_revokes_existing_sanctum_tokens(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('OldPassword123!'),
        ]);

        $user->createToken('device-a');
        $user->createToken('device-b');

        $this->assertSame(2, $user->tokens()->count());

        Sanctum::actingAs($user);

        $this->putJson('/api/profile', [
            'current_password' => 'OldPassword123!',
            'new_password' => 'NewPassword123!',
            'new_password_confirmation' => 'NewPassword123!',
        ])->assertStatus(200);

        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_manual_fundraiser_verification_requires_verified_otp_and_clears_stale_rejection_fields_on_resubmit(): void
    {
        Storage::fake('private');

        $user = User::factory()->create([
            'fundraiser_status' => FundraiserStatus::REJECTED,
        ]);

        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $application = FundraiserApplication::factory()->create([
            'user_id' => $user->id,
            'status' => FundraiserStatus::REJECTED,
            'admin_notes' => 'Foto buram',
            'rejection_reason' => 'NIK tidak cocok',
            'reviewed_by' => $admin->id,
            'reviewed_at' => now()->subDay(),
        ]);

        $ktpPath = "kyc/ktp/{$user->id}/ktp.jpg";
        Storage::disk('private')->put($ktpPath, 'fake-ktp-content');

        Sanctum::actingAs($user);

        $payload = [
            'ktp_number' => '3578010101990001',
            'ktp_image_url' => $ktpPath,
            'agreed_terms' => true,
        ];

        $this->postJson('/api/fundraiser-verification', $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['otp'], 'meta.errors');

        FundraiserVerificationOtp::create([
            'user_id' => $user->id,
            'otp' => Hash::make('654321'),
            'attempts' => 0,
            'sent_at' => now(),
            'expires_at' => now()->addMinutes(5),
            'verified_at' => now(),
        ]);

        $this->postJson('/api/fundraiser-verification', $payload)
            ->assertStatus(201);

        $updated = $application->fresh();
        $this->assertSame(FundraiserStatus::PENDING_VERIFICATION, $updated->status);
        $this->assertNull($updated->admin_notes);
        $this->assertNull($updated->rejection_reason);
        $this->assertNull($updated->reviewed_by);
        $this->assertNull($updated->reviewed_at);
    }

    public function test_withdrawal_allows_exact_full_balance_without_float_precision_rejection(): void
    {
        $fundraiser = User::factory()->create([
            'fundraiser_status' => FundraiserStatus::APPROVED,
        ]);

        $campaign = Campaign::factory()->create([
            'user_id' => $fundraiser->id,
            'status' => CampaignStatus::ACTIVE,
            'donation_type' => DonationType::MONEY,
            'target_amount' => 200000,
        ]);

        MoneyDonation::factory()->create([
            'campaign_id' => $campaign->id,
            'amount' => 100000.30,
            'payment_status' => MoneyDonationStatus::Paid->value,
        ]);

        Withdrawal::factory()->create([
            'campaign_id' => $campaign->id,
            'user_id' => $fundraiser->id,
            'amount' => 50000.10,
            'status' => WithdrawalStatus::Disbursed,
        ]);

        Sanctum::actingAs($fundraiser);

        $this->postJson('/api/fundraiser/withdrawals', [
            'campaign_id' => $campaign->id,
            'amount' => 50000.20,
            'bank_name' => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_name' => 'Fundraiser DonDu',
            'purpose_note' => 'Penyaluran tahap akhir',
        ])->assertStatus(201);
    }

    public function test_my_campaigns_filters_by_category_id(): void
    {
        $fundraiser = User::factory()->create([
            'fundraiser_status' => FundraiserStatus::APPROVED,
        ]);

        $categoryA = CampaignCategory::factory()->create();
        $categoryB = CampaignCategory::factory()->create();

        $campaignA = Campaign::factory()->create([
            'user_id' => $fundraiser->id,
            'category_id' => $categoryA->id,
        ]);

        Campaign::factory()->create([
            'user_id' => $fundraiser->id,
            'category_id' => $categoryB->id,
        ]);

        Sanctum::actingAs($fundraiser);

        $response = $this->getJson("/api/my-campaigns?category_id={$categoryA->id}")
            ->assertStatus(200);

        $ids = collect($response->json('data'))->pluck('id')->all();
        $this->assertSame([$campaignA->id], $ids);
    }

    public function test_campaign_partial_update_validates_dates_and_reuses_existing_target_amount(): void
    {
        $fundraiser = User::factory()->create([
            'fundraiser_status' => FundraiserStatus::APPROVED,
        ]);

        $campaign = Campaign::factory()->create([
            'user_id' => $fundraiser->id,
            'status' => CampaignStatus::DRAFT,
            'donation_type' => DonationType::ITEM,
            'target_amount' => 5000000,
            'start_date' => '2026-12-10',
            'end_date' => '2026-12-20',
        ]);

        Sanctum::actingAs($fundraiser);

        $this->putJson("/api/my-campaigns/{$campaign->id}", [
            'end_date' => '2026-12-25',
        ])->assertStatus(200);

        $this->putJson("/api/my-campaigns/{$campaign->id}", [
            'start_date' => '2026-12-30',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['end_date'], 'meta.errors');

        $this->putJson("/api/my-campaigns/{$campaign->id}", [
            'donation_type' => DonationType::BOTH->value,
        ])->assertStatus(200);
    }

    public function test_notifications_index_validates_per_page_query_parameter(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $this->getJson('/api/notifications?per_page=999')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['per_page'], 'meta.errors');
    }
}
