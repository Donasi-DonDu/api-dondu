<?php

namespace Tests\Feature;

use App\Enums\DonationType;
use App\Enums\MoneyDonationStatus;
use App\Models\Campaign;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MoneyDonationTest extends TestCase
{
    use RefreshDatabase;

    private const CALLBACK_TOKEN = 'test-secret-callback-token';

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('services.payment_gateway.callback_token', self::CALLBACK_TOKEN);
        Config::set('services.payment_gateway.driver', 'simulated');
    }

    public function test_donor_can_create_money_donation_and_rejects_ineligible_campaigns_or_low_amount(): void
    {
        $fundraiser = User::factory()->fundraiser()->create();
        $donor = User::factory()->create(['name' => 'Siti Aminah']);
        $activeCampaign = Campaign::factory()->active()->create([
            'user_id' => $fundraiser->id,
            'donation_type' => DonationType::MONEY,
            'target_amount' => 5000000,
        ]);
        $draftCampaign = Campaign::factory()->create([
            'user_id' => $fundraiser->id,
            'donation_type' => DonationType::MONEY,
        ]);
        $itemOnlyCampaign = Campaign::factory()->active()->create([
            'user_id' => $fundraiser->id,
            'donation_type' => DonationType::ITEM,
        ]);

        Sanctum::actingAs($donor);

        // Draft campaign rejected (422)
        $this->postJson('/api/money-donations', [
            'campaign_id' => $draftCampaign->id,
            'amount' => 50000,
            'payment_method' => 'qris',
        ])->assertUnprocessable()
            ->assertJsonStructure(['meta' => ['errors' => ['campaign_id']]]);

        // Item-only campaign rejected (422)
        $this->postJson('/api/money-donations', [
            'campaign_id' => $itemOnlyCampaign->id,
            'amount' => 50000,
            'payment_method' => 'qris',
        ])->assertUnprocessable()
            ->assertJsonStructure(['meta' => ['errors' => ['campaign_id']]]);

        // Amount < 10000 rejected (422)
        $this->postJson('/api/money-donations', [
            'campaign_id' => $activeCampaign->id,
            'amount' => 9999,
            'payment_method' => 'qris',
        ])->assertUnprocessable()
            ->assertJsonStructure(['meta' => ['errors' => ['amount']]]);

        // Valid creation normalizes "QRIS" -> "qris"
        $response = $this->postJson('/api/money-donations', [
            'campaign_id' => $activeCampaign->id,
            'amount' => 150000,
            'payment_method' => 'QRIS',
            'is_anonymous' => false,
            'message' => 'Semoga cepat pulih',
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.campaign_id', $activeCampaign->id)
            ->assertJsonPath('data.amount', 150000)
            ->assertJsonPath('data.service_fee', 0)
            ->assertJsonPath('data.total_amount', 150000)
            ->assertJsonPath('data.payment_method', 'qris')
            ->assertJsonPath('data.payment_status', MoneyDonationStatus::Pending->value)
            ->assertJsonPath('data.is_anonymous', false)
            ->assertJsonPath('data.message', 'Semoga cepat pulih');

        $transactionCode = $response->json('data.transaction_code');
        $this->assertMatchesRegularExpression('/^DONDU-\d{8}-\d{6}$/', $transactionCode);
        $this->assertNotEmpty($response->json('data.payment_code'));
        $this->assertNotEmpty($response->json('data.payment_url'));
        $this->assertNotEmpty($response->json('data.expired_at'));
    }

    public function test_donor_history_and_detail_authorization(): void
    {
        $fundraiser = User::factory()->fundraiser()->create();
        $donor = User::factory()->create();
        $otherUser = User::factory()->create();
        $campaign = Campaign::factory()->active()->create([
            'user_id' => $fundraiser->id,
            'donation_type' => DonationType::BOTH,
        ]);

        Sanctum::actingAs($donor);
        $created = $this->postJson('/api/money-donations', [
            'campaign_id' => $campaign->id,
            'amount' => 100000,
            'payment_method' => 'bcava',
        ])->assertCreated()
            ->assertJsonPath('data.payment_method', 'bcava');

        $donationId = $created->json('data.id');
        $this->assertStringStartsWith('8808', $created->json('data.payment_code'));

        // History
        $this->getJson('/api/money-donations/history')
            ->assertOk()
            ->assertJsonPath('meta.pagination.total', 1)
            ->assertJsonPath('data.0.id', $donationId)
            ->assertJsonPath('data.0.campaign.id', $campaign->id);

        // Detail allowed for owner & campaign fundraiser, 403 for other user
        $this->getJson("/api/money-donations/{$donationId}")->assertOk();

        Sanctum::actingAs($fundraiser);
        $this->getJson("/api/money-donations/{$donationId}")->assertOk();

        Sanctum::actingAs($otherUser);
        $this->getJson("/api/money-donations/{$donationId}")->assertForbidden();
    }

    public function test_webhook_security_validation_idempotency_and_status_transitions(): void
    {
        $fundraiser = User::factory()->fundraiser()->create();
        $donor = User::factory()->create(['name' => 'Ahmad Donor']);
        $campaign = Campaign::factory()->active()->create([
            'user_id' => $fundraiser->id,
            'donation_type' => DonationType::MONEY,
            'target_amount' => 1000000,
            'collected_amount' => 0,
            'donor_count' => 0,
        ]);

        Sanctum::actingAs($donor);
        $donationOne = $this->postJson('/api/money-donations', [
            'campaign_id' => $campaign->id,
            'amount' => 150000,
            'payment_method' => 'qris',
            'is_anonymous' => true,
            'message' => 'Hamba Allah ikut membantu',
        ])->assertCreated()->json('data');

        $donationTwo = $this->postJson('/api/money-donations', [
            'campaign_id' => $campaign->id,
            'amount' => 50000,
            'payment_method' => 'gopay',
        ])->assertCreated()->json('data');

        $donationThree = $this->postJson('/api/money-donations', [
            'campaign_id' => $campaign->id,
            'amount' => 75000,
            'payment_method' => 'gopay',
        ])->assertCreated()->json('data');

        // Missing or wrong token -> 401
        $this->postJson('/api/webhooks/payment-gateway', [
            'transaction_code' => $donationOne['transaction_code'],
            'gateway_reference' => 'SIM-1',
            'transaction_status' => 'settlement',
            'gross_amount' => 150000,
            'payment_type' => 'qris',
        ])->assertUnauthorized()
            ->assertJsonPath('success', false)
            ->assertJsonPath('meta.code', 401);

        $this->withHeader('X-Callback-Token', 'wrong-token')
            ->postJson('/api/webhooks/payment-gateway', [
                'transaction_code' => $donationOne['transaction_code'],
                'gateway_reference' => 'SIM-1',
                'transaction_status' => 'settlement',
                'gross_amount' => 150000,
                'payment_type' => 'qris',
            ])->assertUnauthorized();

        // Unknown transaction -> 404
        $this->withHeader('X-Callback-Token', self::CALLBACK_TOKEN)
            ->postJson('/api/webhooks/payment-gateway', [
                'transaction_code' => 'DONDU-99999999-000000',
                'gateway_reference' => 'SIM-404',
                'transaction_status' => 'settlement',
                'gross_amount' => 150000,
                'payment_type' => 'qris',
            ])->assertNotFound();

        // Gross amount mismatch -> 422
        $this->withHeader('X-Callback-Token', self::CALLBACK_TOKEN)
            ->postJson('/api/webhooks/payment-gateway', [
                'transaction_code' => $donationOne['transaction_code'],
                'gateway_reference' => 'SIM-MISMATCH',
                'transaction_status' => 'settlement',
                'gross_amount' => 100000,
                'payment_type' => 'qris',
            ])->assertUnprocessable()
            ->assertJsonStructure(['meta' => ['errors' => ['gross_amount']]]);

        // Valid settlement -> updates paid, collected_amount, donor_count, and logs payment_logs
        $this->withHeader('X-Callback-Token', self::CALLBACK_TOKEN)
            ->postJson('/api/webhooks/payment-gateway', [
                'transaction_code' => $donationOne['transaction_code'],
                'gateway_reference' => 'SIM-1001',
                'transaction_status' => 'settlement',
                'gross_amount' => 150000,
                'payment_type' => 'qris',
                'settlement_time' => now()->toISOString(),
            ])->assertOk()
            ->assertJsonPath('data.transaction_code', $donationOne['transaction_code'])
            ->assertJsonPath('data.updated_payment_status', MoneyDonationStatus::Paid->value);

        $campaign->refresh();
        $this->assertEquals(150000.0, (float) $campaign->collected_amount);
        $this->assertSame(1, $campaign->donor_count);
        $this->assertDatabaseHas('payment_logs', [
            'money_donation_id' => $donationOne['id'],
            'external_reference' => 'SIM-1001',
            'webhook_status' => 'settlement',
        ]);

        // Duplicate settlement -> idempotent, no double increment
        $this->withHeader('X-Callback-Token', self::CALLBACK_TOKEN)
            ->postJson('/api/webhooks/payment-gateway', [
                'transaction_code' => $donationOne['transaction_code'],
                'gateway_reference' => 'SIM-1001-DUP',
                'transaction_status' => 'settlement',
                'gross_amount' => 150000,
                'payment_type' => 'qris',
            ])->assertOk()
            ->assertJsonPath('data.updated_payment_status', MoneyDonationStatus::Paid->value);

        $campaign->refresh();
        $this->assertEquals(150000.0, (float) $campaign->collected_amount);
        $this->assertSame(1, $campaign->donor_count);

        // Expired & failed do not increment collected_amount or donor_count
        $this->withHeader('X-Callback-Token', self::CALLBACK_TOKEN)
            ->postJson('/api/webhooks/payment-gateway', [
                'transaction_code' => $donationTwo['transaction_code'],
                'gateway_reference' => 'SIM-EXP',
                'transaction_status' => 'expired',
                'gross_amount' => 50000,
                'payment_type' => 'gopay',
            ])->assertOk()
            ->assertJsonPath('data.updated_payment_status', MoneyDonationStatus::Expired->value);

        $this->withHeader('X-Callback-Token', self::CALLBACK_TOKEN)
            ->postJson('/api/webhooks/payment-gateway', [
                'transaction_code' => $donationThree['transaction_code'],
                'gateway_reference' => 'SIM-FAIL',
                'transaction_status' => 'failed',
                'gross_amount' => 75000,
                'payment_type' => 'gopay',
            ])->assertOk()
            ->assertJsonPath('data.updated_payment_status', MoneyDonationStatus::Failed->value);

        $campaign->refresh();
        $this->assertEquals(150000.0, (float) $campaign->collected_amount);
        $this->assertSame(1, $campaign->donor_count);

        // Anonymous donor masked as "Hamba Allah" in public campaign detail & fundraiser monitoring
        $this->getJson("/api/campaigns/{$campaign->id}")
            ->assertOk()
            ->assertJsonPath('data.recent_donations.0.type', 'money')
            ->assertJsonPath('data.recent_donations.0.donor_name', 'Hamba Allah')
            ->assertJsonPath('data.recent_donations.0.amount', 150000);

        Sanctum::actingAs($fundraiser);
        $this->getJson("/api/fundraiser/campaigns/{$campaign->id}/donations")
            ->assertOk()
            ->assertJsonPath('data.money_summary.target_amount', 1000000)
            ->assertJsonPath('data.money_summary.collected_amount', 150000)
            ->assertJsonPath('data.money_donations.2.donor_name', 'Hamba Allah');
    }
}
