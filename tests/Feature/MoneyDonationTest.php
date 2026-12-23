<?php

namespace Tests\Feature;

use App\Enums\CampaignStatus;
use App\Enums\MoneyDonationStatus;
use App\Enums\PaymentMethod;
use App\Models\Campaign;
use App\Models\MoneyDonation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MoneyDonationTest extends TestCase
{
    use RefreshDatabase;

    private const CALLBACK_TOKEN = 'test-payment-callback-token';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.payment_gateway.driver' => 'simulated',
            'services.payment_gateway.callback_token' => self::CALLBACK_TOKEN,
        ]);
    }

    public function test_unauthenticated_user_cannot_access_money_donation_endpoints(): void
    {
        $this->postJson('/api/money-donations', [])
            ->assertUnauthorized()
            ->assertJsonPath('meta.status', 'error');

        $this->getJson('/api/money-donations/history')
            ->assertUnauthorized()
            ->assertJsonPath('meta.status', 'error');

        $this->getJson('/api/money-donations/1')
            ->assertUnauthorized()
            ->assertJsonPath('meta.status', 'error');

        $this->getJson('/api/donations/history')
            ->assertUnauthorized()
            ->assertJsonPath('meta.status', 'error');

        $this->getJson('/api/fundraiser/campaigns/1/donations')
            ->assertUnauthorized()
            ->assertJsonPath('meta.status', 'error');
    }

    public function test_donor_can_create_money_donation_with_simulated_driver(): void
    {
        $donor = User::factory()->create();
        $campaign = Campaign::factory()->create([
            'status' => CampaignStatus::ACTIVE->value,
        ]);

        Sanctum::actingAs($donor);

        $response = $this->postJson('/api/money-donations', [
            'campaign_id' => $campaign->id,
            'amount' => 50000,
            'payment_method' => PaymentMethod::Qris->value,
            'is_anonymous' => true,
            'message' => 'Semoga lekas pulih.',
        ]);

        $response->assertCreated()
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.campaign_id', $campaign->id)
            ->assertJsonPath('data.amount', 50000)
            ->assertJsonPath('data.payment_method', PaymentMethod::Qris->value)
            ->assertJsonPath('data.payment_status', MoneyDonationStatus::Pending->value)
            ->assertJsonPath('data.is_anonymous', true)
            ->assertJsonStructure([
                'meta' => ['code', 'status', 'message'],
                'data' => [
                    'id',
                    'transaction_code',
                    'campaign_id',
                    'amount',
                    'payment_method',
                    'payment_status',
                    'payment_code',
                    'payment_url',
                    'expired_at',
                ],
                'success',
            ]);

        $this->assertDatabaseHas('money_donations', [
            'user_id' => $donor->id,
            'campaign_id' => $campaign->id,
            'amount' => 50000,
            'payment_status' => MoneyDonationStatus::Pending->value,
            'payment_method' => PaymentMethod::Qris->value,
        ]);
    }

    public function test_create_money_donation_validates_required_fields_minimum_amount_and_eligible_campaign(): void
    {
        $donor = User::factory()->create();
        $draftCampaign = Campaign::factory()->create([
            'status' => CampaignStatus::DRAFT->value,
        ]);

        Sanctum::actingAs($donor);

        $this->postJson('/api/money-donations', [])
            ->assertUnprocessable()
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['campaign_id', 'amount', 'payment_method'], 'meta.errors');

        $this->postJson('/api/money-donations', [
            'campaign_id' => $draftCampaign->id,
            'amount' => 5000,
            'payment_method' => 'invalid-method',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['amount', 'payment_method'], 'meta.errors');

        $this->postJson('/api/money-donations', [
            'campaign_id' => $draftCampaign->id,
            'amount' => 25000,
            'payment_method' => PaymentMethod::Qris->value,
        ])
            ->assertUnprocessable()
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['campaign_id'], 'meta.errors');

        $activeCampaign = Campaign::factory()->create([
            'status' => CampaignStatus::ACTIVE->value,
        ]);

        $this->postJson('/api/money-donations', [
            'campaign_id' => $activeCampaign->id,
            'amount' => 25000,
            'payment_method' => PaymentMethod::CreditCard->value,
        ])
            ->assertUnprocessable()
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['card_token_id'], 'meta.errors');
    }

    public function test_create_money_donation_rejects_non_integer_and_too_small_amount(): void
    {
        $donor = User::factory()->create();
        $campaign = Campaign::factory()->create([
            'status' => CampaignStatus::ACTIVE->value,
        ]);

        Sanctum::actingAs($donor);

        $this->postJson('/api/money-donations', [
            'campaign_id' => $campaign->id,
            'amount' => 50000.5,
            'payment_method' => PaymentMethod::Qris->value,
        ])
            ->assertUnprocessable()
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['amount'], 'meta.errors');

        $this->postJson('/api/money-donations', [
            'campaign_id' => $campaign->id,
            'amount' => 5000,
            'payment_method' => PaymentMethod::Qris->value,
        ])
            ->assertUnprocessable()
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['amount'], 'meta.errors');

        $this->assertDatabaseCount('money_donations', 0);
    }

    public function test_midtrans_unsupported_payment_method_returns_422_without_calling_gateway(): void
    {
        config([
            'services.payment_gateway.driver' => 'midtrans',
            'services.midtrans.enabled_methods' => [PaymentMethod::Qris->value],
        ]);

        Http::fake();

        $donor = User::factory()->create();
        $campaign = Campaign::factory()->create([
            'status' => CampaignStatus::ACTIVE->value,
        ]);

        Sanctum::actingAs($donor);

        $this->postJson('/api/money-donations', [
            'campaign_id' => $campaign->id,
            'amount' => 50000,
            'payment_method' => PaymentMethod::Gopay->value,
        ])
            ->assertUnprocessable()
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['payment_method'], 'meta.errors');

        Http::assertNothingSent();
        $this->assertDatabaseCount('money_donations', 0);
    }

    public function test_midtrans_gateway_failure_returns_502_instead_of_500(): void
    {
        config([
            'services.payment_gateway.driver' => 'midtrans',
            'services.midtrans.enabled_methods' => [PaymentMethod::Qris->value],
            'services.midtrans.server_key' => 'test-server-key',
        ]);

        Http::fake([
            'https://api.sandbox.midtrans.com/*' => Http::response([
                'status_code' => '500',
                'status_message' => 'Gateway error',
            ], 500),
        ]);

        $donor = User::factory()->create();
        $campaign = Campaign::factory()->create([
            'status' => CampaignStatus::ACTIVE->value,
        ]);

        Sanctum::actingAs($donor);

        $this->postJson('/api/money-donations', [
            'campaign_id' => $campaign->id,
            'amount' => 50000,
            'payment_method' => PaymentMethod::Qris->value,
        ])
            ->assertStatus(502)
            ->assertJsonPath('meta.status', 'error');

        $this->assertDatabaseCount('money_donations', 0);
    }

    public function test_donor_can_view_own_money_donation_history_and_combined_history(): void
    {
        $donor = User::factory()->create();
        $otherDonor = User::factory()->create();
        $campaign = Campaign::factory()->create();

        $ownDonation = MoneyDonation::factory()->create([
            'user_id' => $donor->id,
            'campaign_id' => $campaign->id,
            'amount' => 75000,
        ]);

        MoneyDonation::factory()->create([
            'user_id' => $otherDonor->id,
            'campaign_id' => $campaign->id,
            'amount' => 90000,
        ]);

        Sanctum::actingAs($donor);

        $historyResponse = $this->getJson('/api/money-donations/history');

        $historyResponse->assertOk()
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('meta.pagination.total', 1)
            ->assertJsonPath('data.0.id', $ownDonation->id)
            ->assertJsonPath('data.0.amount', 75000);

        $combinedResponse = $this->getJson('/api/donations/history');

        $combinedResponse->assertOk()
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('meta.pagination.total', 1)
            ->assertJsonPath('data.0.id', $ownDonation->id)
            ->assertJsonPath('data.0.type', 'money');
    }

    public function test_money_donation_detail_enforces_owner_fundraiser_and_forbidden_boundaries(): void
    {
        $fundraiser = User::factory()->verified()->create();
        $donor = User::factory()->create();
        $stranger = User::factory()->create();
        $campaign = Campaign::factory()->create(['user_id' => $fundraiser->id]);

        $donation = MoneyDonation::factory()->create([
            'user_id' => $donor->id,
            'campaign_id' => $campaign->id,
        ]);

        Sanctum::actingAs($donor);
        $this->getJson("/api/money-donations/{$donation->id}")
            ->assertOk()
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.id', $donation->id);

        Sanctum::actingAs($fundraiser);
        $this->getJson("/api/money-donations/{$donation->id}")
            ->assertOk()
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.id', $donation->id);

        Sanctum::actingAs($stranger);
        $this->getJson("/api/money-donations/{$donation->id}")
            ->assertForbidden()
            ->assertJsonPath('meta.status', 'error');

        $this->getJson('/api/money-donations/999999')
            ->assertNotFound()
            ->assertJsonPath('meta.status', 'error');
    }

    public function test_fundraiser_campaign_donations_enforces_role_and_ownership_and_returns_summary(): void
    {
        $regularUser = User::factory()->create();
        $ownerFundraiser = User::factory()->verified()->create();
        $otherFundraiser = User::factory()->verified()->create();

        $campaign = Campaign::factory()->create([
            'user_id' => $ownerFundraiser->id,
            'target_amount' => 1000000,
            'collected_amount' => 150000,
            'donor_count' => 2,
        ]);

        MoneyDonation::factory()->count(2)->create([
            'campaign_id' => $campaign->id,
            'amount' => 75000,
            'payment_status' => MoneyDonationStatus::Paid->value,
        ]);

        Sanctum::actingAs($regularUser);
        $this->getJson("/api/fundraiser/campaigns/{$campaign->id}/donations")
            ->assertForbidden()
            ->assertJsonPath('meta.status', 'error');

        Sanctum::actingAs($otherFundraiser);
        $this->getJson("/api/fundraiser/campaigns/{$campaign->id}/donations")
            ->assertForbidden()
            ->assertJsonPath('meta.status', 'error');

        Sanctum::actingAs($ownerFundraiser);
        $this->getJson("/api/fundraiser/campaigns/{$campaign->id}/donations")
            ->assertOk()
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.money_summary.target_amount', 1000000)
            ->assertJsonPath('data.money_summary.collected_amount', 150000)
            ->assertJsonPath('data.money_summary.donor_count', 2)
            ->assertJsonPath('data.pagination.total', 2);
    }

    public function test_webhook_rejects_missing_or_invalid_callback_token(): void
    {
        $payload = [
            'transaction_code' => 'DONDU-20261215-000001',
            'gateway_reference' => 'GW-REF-001',
            'transaction_status' => 'settlement',
            'gross_amount' => 50000,
            'payment_type' => PaymentMethod::Qris->value,
        ];

        $this->postJson('/api/webhooks/payment-gateway', $payload)
            ->assertUnauthorized()
            ->assertJsonPath('meta.status', 'error');

        $this->withHeaders(['X-Callback-Token' => 'wrong-token'])
            ->postJson('/api/webhooks/payment-gateway', $payload)
            ->assertUnauthorized()
            ->assertJsonPath('meta.status', 'error');
    }

    public function test_webhook_validates_payload_fields(): void
    {
        $this->withHeaders(['X-Callback-Token' => self::CALLBACK_TOKEN])
            ->postJson('/api/webhooks/payment-gateway', [])
            ->assertUnprocessable()
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors([
                'transaction_code',
                'gateway_reference',
                'transaction_status',
                'gross_amount',
                'payment_type',
            ], 'meta.errors');
    }

    public function test_webhook_paid_atomically_updates_campaign_and_is_idempotent_on_replay(): void
    {
        $campaign = Campaign::factory()->create([
            'collected_amount' => 0,
            'donor_count' => 0,
        ]);

        $donation = MoneyDonation::factory()->create([
            'campaign_id' => $campaign->id,
            'transaction_code' => 'DONDU-20261215-100001',
            'amount' => 100000,
            'payment_status' => MoneyDonationStatus::Pending->value,
            'paid_at' => null,
        ]);

        $payload = [
            'transaction_code' => $donation->transaction_code,
            'gateway_reference' => 'GW-SETTLE-001',
            'transaction_status' => 'settlement',
            'gross_amount' => 100000,
            'payment_type' => PaymentMethod::Qris->value,
            'fraud_status' => 'accept',
            'settlement_time' => '2026-12-15 10:00:00',
        ];

        $firstResponse = $this->withHeaders(['X-Callback-Token' => self::CALLBACK_TOKEN])
            ->postJson('/api/webhooks/payment-gateway', $payload);

        $firstResponse->assertOk()
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.transaction_code', $donation->transaction_code)
            ->assertJsonPath('data.updated_payment_status', MoneyDonationStatus::Paid->value);

        $campaign->refresh();
        $donation->refresh();

        $this->assertSame(MoneyDonationStatus::Paid->value, $donation->payment_status);
        $this->assertNotNull($donation->paid_at);
        $this->assertEquals(100000.0, (float) $campaign->collected_amount);
        $this->assertSame(1, (int) $campaign->donor_count);

        $this->assertDatabaseHas('payment_logs', [
            'money_donation_id' => $donation->id,
            'external_reference' => 'GW-SETTLE-001',
            'webhook_status' => 'settlement',
        ]);

        $replayResponse = $this->withHeaders(['X-Callback-Token' => self::CALLBACK_TOKEN])
            ->postJson('/api/webhooks/payment-gateway', $payload);

        $replayResponse->assertOk()
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.updated_payment_status', MoneyDonationStatus::Paid->value);

        // M-3: Idempotency - replay should not create duplicate payment_log
        $campaign->refresh();

        $this->assertEquals(100000.0, (float) $campaign->collected_amount);
        $this->assertSame(1, (int) $campaign->donor_count);
        // M-3: Only 1 payment_log exists because webhook is idempotent
        $this->assertDatabaseCount('payment_logs', 1);
    }

    public function test_webhook_rejects_gross_amount_mismatch_without_updating_totals(): void
    {
        $campaign = Campaign::factory()->create([
            'collected_amount' => 0,
            'donor_count' => 0,
        ]);

        $donation = MoneyDonation::factory()->create([
            'campaign_id' => $campaign->id,
            'transaction_code' => 'DONDU-20261215-100002',
            'amount' => 100000,
            'payment_status' => MoneyDonationStatus::Pending->value,
            'paid_at' => null,
        ]);

        $response = $this->withHeaders(['X-Callback-Token' => self::CALLBACK_TOKEN])
            ->postJson('/api/webhooks/payment-gateway', [
                'transaction_code' => $donation->transaction_code,
                'gateway_reference' => 'GW-MISMATCH-001',
                'transaction_status' => 'settlement',
                'gross_amount' => 50000,
                'payment_type' => PaymentMethod::Qris->value,
            ]);

        $response->assertUnprocessable()
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['gross_amount'], 'meta.errors');

        $campaign->refresh();
        $donation->refresh();

        $this->assertSame(MoneyDonationStatus::Pending->value, $donation->payment_status);
        $this->assertEquals(0.0, (float) $campaign->collected_amount);
        $this->assertSame(0, (int) $campaign->donor_count);
    }

    public function test_webhook_cannot_settle_a_failed_or_expired_donation(): void
    {
        foreach ([MoneyDonationStatus::Failed, MoneyDonationStatus::Expired] as $status) {
            $campaign = Campaign::factory()->create([
                'collected_amount' => 0,
                'donor_count' => 0,
            ]);
            $donation = MoneyDonation::factory()->create([
                'campaign_id' => $campaign->id,
                'amount' => 100000,
                'payment_status' => $status->value,
            ]);

            $this->withHeaders(['X-Callback-Token' => self::CALLBACK_TOKEN])
                ->postJson('/api/webhooks/payment-gateway', [
                    'transaction_code' => $donation->transaction_code,
                    'gateway_reference' => 'GW-LATE-'.$status->value,
                    'transaction_status' => 'settlement',
                    'gross_amount' => 100000,
                    'payment_type' => PaymentMethod::Qris->value,
                    'fraud_status' => 'accept',
                ])
                ->assertOk()
                ->assertJsonPath('data.updated_payment_status', $status->value);

            $this->assertSame($status->value, $donation->fresh()->payment_status);
            $this->assertEquals(0, (float) $campaign->fresh()->collected_amount);
            $this->assertSame(0, (int) $campaign->fresh()->donor_count);
        }
    }

    public function test_donation_rejects_callback_url_outside_frontend_origin(): void
    {
        config(['services.frontend.url' => 'https://app.dondu.test']);

        $donor = User::factory()->create();
        $campaign = Campaign::factory()->create(['status' => CampaignStatus::ACTIVE->value]);
        Sanctum::actingAs($donor);

        $this->postJson('/api/money-donations', [
            'campaign_id' => $campaign->id,
            'amount' => 50000,
            'payment_method' => PaymentMethod::Qris->value,
            'callback_url' => 'https://attacker.example/return',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['callback_url'], 'meta.errors');
    }

    public function test_webhook_handles_expired_and_failed_statuses_without_incrementing_campaign(): void
    {
        $campaign = Campaign::factory()->create([
            'collected_amount' => 0,
            'donor_count' => 0,
        ]);

        $expiredDonation = MoneyDonation::factory()->create([
            'campaign_id' => $campaign->id,
            'transaction_code' => 'DONDU-20261215-100003',
            'amount' => 50000,
            'payment_status' => MoneyDonationStatus::Pending->value,
            'paid_at' => null,
        ]);

        $failedDonation = MoneyDonation::factory()->create([
            'campaign_id' => $campaign->id,
            'transaction_code' => 'DONDU-20261215-100004',
            'amount' => 50000,
            'payment_status' => MoneyDonationStatus::Pending->value,
            'paid_at' => null,
        ]);

        $this->withHeaders(['X-Callback-Token' => self::CALLBACK_TOKEN])
            ->postJson('/api/webhooks/payment-gateway', [
                'transaction_code' => $expiredDonation->transaction_code,
                'gateway_reference' => 'GW-EXP-001',
                'transaction_status' => 'expire',
                'gross_amount' => 50000,
                'payment_type' => PaymentMethod::Qris->value,
            ])
            ->assertOk()
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.updated_payment_status', MoneyDonationStatus::Expired->value);

        $this->withHeaders(['X-Callback-Token' => self::CALLBACK_TOKEN])
            ->postJson('/api/webhooks/payment-gateway', [
                'transaction_code' => $failedDonation->transaction_code,
                'gateway_reference' => 'GW-FAIL-001',
                'transaction_status' => 'deny',
                'gross_amount' => 50000,
                'payment_type' => PaymentMethod::Qris->value,
            ])
            ->assertOk()
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.updated_payment_status', MoneyDonationStatus::Failed->value);

        $campaign->refresh();
        $expiredDonation->refresh();
        $failedDonation->refresh();

        $this->assertSame(MoneyDonationStatus::Expired->value, $expiredDonation->payment_status);
        $this->assertSame(MoneyDonationStatus::Failed->value, $failedDonation->payment_status);
        $this->assertEquals(0.0, (float) $campaign->collected_amount);
        $this->assertSame(0, (int) $campaign->donor_count);
    }
}
