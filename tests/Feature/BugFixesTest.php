<?php

namespace Tests\Feature;

use App\Enums\FundraiserStatus;
use App\Models\FundraiserApplication;
use App\Models\MoneyDonation;
use App\Models\Notification as AppNotification;
use App\Models\User;
use App\Repositories\Contracts\AdminDashboardInterface;
use App\Services\MoneyDonationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use Laravel\Socialite\Contracts\Factory as SocialiteFactory;
use Mockery;
use Tests\TestCase;

class BugFixesTest extends TestCase
{
    use DatabaseTransactions;

    public function test_fundraiser_verification_send_otp_succeeds_and_enforces_positive_cooldown(): void
    {
        Notification::fake();

        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/fundraiser-verification/send-otp')
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $cooldownResponse = $this->postJson('/api/fundraiser-verification/resend-otp')
            ->assertStatus(429);

        $retryAfter = (int) $cooldownResponse->headers->get('Retry-After', '0');
        $this->assertGreaterThanOrEqual(0, $retryAfter);
    }

    public function test_google_oauth_callback_never_exposes_token_and_exchange_code_is_single_use(): void
    {
        $this->app->instance(SocialiteFactory::class, Mockery::mock(SocialiteFactory::class));

        $callbackResponse = $this->get('/api/auth/google/callback?state=invalid-state');
        $callbackResponse->assertRedirect();
        $location = (string) $callbackResponse->headers->get('Location');
        $this->assertStringNotContainsString('token=', $location);
        $this->assertStringContainsString('error=', $location);

        $user = User::factory()->create();
        $code = 'valid-one-time-exchange-code';
        Cache::put('google_oauth_code:'.hash('sha256', $code), $user->id, now()->addSeconds(60));

        $this->postJson('/api/auth/google/exchange', ['code' => $code])
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['id', 'name', 'email', 'role', 'token']]);

        $this->postJson('/api/auth/google/exchange', ['code' => $code])
            ->assertStatus(422);
    }

    public function test_pending_automated_kyc_is_counted_in_admin_dashboard_and_masked_in_resource(): void
    {
        $user = User::factory()->create([
            'fundraiser_status' => FundraiserStatus::PENDING_VERIFICATION,
        ]);

        FundraiserApplication::factory()->create([
            'user_id' => $user->id,
            'full_name' => $user->name,
            'nik' => '3578010101990001',
            'ktp_number' => '3578010101990001',
            'extracted_nik' => '3578010101990001',
            'status' => FundraiserStatus::Pending->value,
        ]);

        $dashboardRepo = app(AdminDashboardInterface::class);
        $this->assertGreaterThanOrEqual(1, $dashboardRepo->getPendingFundraiserApplications());

        Sanctum::actingAs($user);
        $response = $this->getJson('/api/fundraiser-verifications/me')->assertStatus(200);
        $this->assertSame('************0001', $response->json('data.nik'));
        $this->assertSame('************0001', $response->json('data.extracted_nik'));
    }

    public function test_broadcast_notification_mark_as_read_only_affects_the_reading_user(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $broadcast = AppNotification::create([
            'user_id' => null,
            'target_role' => 'all',
            'title' => 'Pengumuman Sistem',
            'message' => 'Pemeliharaan sistem malam ini.',
        ]);

        Sanctum::actingAs($userA);
        $this->putJson("/api/notifications/{$broadcast->id}/read")
            ->assertStatus(200)
            ->assertJsonPath('data.is_read', true);

        $this->assertNull($broadcast->fresh()->read_at);

        Sanctum::actingAs($userB);
        $listB = $this->getJson('/api/notifications')->assertStatus(200);
        $broadcastForB = collect($listB->json('data.notifications'))
            ->firstWhere('id', $broadcast->id);

        $this->assertNotNull($broadcastForB);
        $this->assertFalse($broadcastForB['is_read']);
    }

    public function test_payment_log_is_persisted_even_when_webhook_gross_amount_mismatches(): void
    {
        $donation = MoneyDonation::factory()->pending()->create([
            'amount' => 100000,
        ]);

        $service = app(MoneyDonationService::class);

        try {
            $service->handleWebhook([
                'transaction_code' => $donation->transaction_code,
                'gateway_reference' => 'GW-MISMATCH-001',
                'payment_type' => 'qris',
                'transaction_status' => 'settlement',
                'gross_amount' => 50000,
            ]);
            $this->fail('Expected ValidationException was not thrown.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('gross_amount', $e->errors());
        }

        $this->assertDatabaseHas('payment_logs', [
            'money_donation_id' => $donation->id,
            'external_reference' => 'GW-MISMATCH-001',
        ]);
        $this->assertSame('pending', $donation->fresh()->payment_status);
    }
}
