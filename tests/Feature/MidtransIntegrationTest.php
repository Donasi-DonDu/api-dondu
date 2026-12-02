<?php

namespace Tests\Feature;

use App\Contracts\PaymentGatewayInterface;
use App\Enums\DonationType;
use App\Enums\MoneyDonationStatus;
use App\Models\Campaign;
use App\Models\User;
use App\Support\MidtransPaymentGateway;
use App\Support\SimulatedPaymentGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MidtransIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private const MIDTRANS_SERVER_KEY = 'SB-Mid-server-test-key';

    private const MIDTRANS_CLIENT_KEY = 'SB-Mid-client-test-key';

    private const MIDTRANS_SIGNATURE_KEY = 'SB-Mid-signature-secret-test-key';

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('services.payment_gateway.driver', 'midtrans');
        Config::set('services.midtrans.server_key', self::MIDTRANS_SERVER_KEY);
        Config::set('services.midtrans.client_key', self::MIDTRANS_CLIENT_KEY);
        Config::set('services.midtrans.signature_key', null);
        Config::set('services.midtrans.is_production', false);
        Config::set('services.midtrans.api_url', 'https://api.sandbox.midtrans.com');
    }

    protected function tearDown(): void
    {
        Config::set('services.payment_gateway.driver', 'simulated');
        parent::tearDown();
    }

    /**
     * Create test data: fundraiser, donor, and active campaign
     */
    private function createTestData(): array
    {
        $fundraiser = User::factory()->fundraiser()->create();
        $donor = User::factory()->create(['name' => 'Ahmad Donor', 'email' => 'ahmad@example.com']);
        $campaign = Campaign::factory()->active()->create([
            'user_id' => $fundraiser->id,
            'donation_type' => DonationType::MONEY,
            'target_amount' => 1000000,
            'collected_amount' => 0,
            'donor_count' => 0,
        ]);

        return [$fundraiser, $donor, $campaign];
    }

    /**
     * Create a donation and return the donation data
     */
    private function createDonation(User $donor, Campaign $campaign, float $amount = 150000, string $paymentMethod = 'qris'): array
    {
        Sanctum::actingAs($donor);

        // Mock Midtrans API call for donation creation
        Http::fake([
            'api.sandbox.midtrans.com/v2/charge' => Http::response($this->getMockMidtransResponse($paymentMethod), 201),
        ]);

        $response = $this->postJson('/api/money-donations', [
            'campaign_id' => $campaign->id,
            'amount' => $amount,
            'payment_method' => $paymentMethod,
        ])->assertCreated();

        return $response->json('data');
    }

    /**
     * Get mock Midtrans response for different payment methods
     */
    private function getMockMidtransResponse(string $paymentMethod): array
    {
        $base = [
            'status_code' => '201',
            'status_message' => 'Success',
            'transaction_id' => 'trx-'.strtolower($paymentMethod).'-123',
            'order_id' => 'DONDU-20240101-000001',
            'gross_amount' => '150000.00',
        ];

        return match (strtolower($paymentMethod)) {
            'qris' => array_merge($base, [
                'payment_type' => 'qris',
                'qr_string' => '00020101021226680016ID.CO.GOPAY.WWW01189360091800215849500210G4896885920303UMI',
                'actions' => [
                    ['name' => 'generate-qr-code', 'method' => 'GET', 'url' => 'https://api.sandbox.midtrans.com/v2/qris/trx-123/qr-code'],
                ],
                'expiry_time' => '2024-01-02 12:00:00 +0700',
            ]),
            'briva', 'va_bri' => array_merge($base, [
                'payment_type' => 'bank_transfer',
                'va_numbers' => [['bank' => 'bri', 'va_number' => '8808123456789012']],
                'expiry_time' => '2024-01-02 12:00:00 +0700',
            ]),
            'bcava', 'va_bca' => array_merge($base, [
                'payment_type' => 'bank_transfer',
                'va_numbers' => [['bank' => 'bca', 'va_number' => '8808123456789013']],
                'expiry_time' => '2024-01-02 12:00:00 +0700',
            ]),
            'bniva', 'va_bni' => array_merge($base, [
                'payment_type' => 'bank_transfer',
                'va_numbers' => [['bank' => 'bni', 'va_number' => '8808123456789014']],
                'expiry_time' => '2024-01-02 12:00:00 +0700',
            ]),
            'mandiriva', 'va_mandiri' => array_merge($base, [
                'payment_type' => 'echannel',
                'biller_code' => '70012',
                'bill_key' => '990012345678',
                'expiry_time' => '2024-01-02 12:00:00 +0700',
            ]),
            'permatava', 'va_permata' => array_merge($base, [
                'payment_type' => 'bank_transfer',
                'permata_va_number' => '8572123456789015',
                'expiry_time' => '2024-01-02 12:00:00 +0700',
            ]),
            'gopay' => array_merge($base, [
                'payment_type' => 'gopay',
                'actions' => [
                    ['name' => 'generate-qr-code', 'url' => 'https://app.sandbox.midtrans.com/gopay/qr/trx-gopay'],
                    ['name' => 'deeplink-redirect', 'url' => 'https://app.sandbox.midtrans.com/gopay/deeplink/trx-gopay'],
                ],
                'expiry_time' => '2024-01-02 12:00:00 +0700',
            ]),
            default => $base,
        };
    }

    /**
     * Build Midtrans signature for test payload: SHA512(order_id + status_code + gross_amount + SecretKey)
     */
    private function buildSignature(
        string $orderId,
        string $statusCode,
        string $grossAmount,
        string $secretKey = self::MIDTRANS_SERVER_KEY,
    ): string {
        return hash('sha512', $orderId.$statusCode.$grossAmount.$secretKey);
    }

    // =============================================================================
    // Container & MidtransPaymentGateway Tests
    // =============================================================================

    public function test_container_resolves_gateway_according_to_configured_driver(): void
    {
        Config::set('services.payment_gateway.driver', 'midtrans');
        $this->assertInstanceOf(MidtransPaymentGateway::class, app(PaymentGatewayInterface::class));

        Config::set('services.payment_gateway.driver', 'simulated');
        $this->assertInstanceOf(SimulatedPaymentGateway::class, app(PaymentGatewayInterface::class));
    }

    public function test_midtrans_payment_gateway_qris_returns_payment_url_and_qr_string(): void
    {
        Http::fake([
            'api.sandbox.midtrans.com/v2/charge' => Http::response([
                'status_code' => '201',
                'status_message' => 'Success, QRIS transaction is created',
                'transaction_id' => 'trx-123',
                'order_id' => 'DONDU-20240101-000001',
                'gross_amount' => '150000.00',
                'payment_type' => 'qris',
                'qr_string' => 'qr_string_123',
                'actions' => [
                    ['name' => 'generate-qr-code', 'method' => 'GET', 'url' => 'https://api.sandbox.midtrans.com/v2/qris/trx-123/qr-code'],
                ],
                'expiry_time' => '2024-01-02 12:00:00 +0700',
            ], 201),
        ]);

        $gateway = app(MidtransPaymentGateway::class);
        $result = $gateway->createTransaction('DONDU-20240101-000001', 150000, 'qris');

        $this->assertSame('qr_string_123', $result['payment_code']);
        $this->assertSame('https://api.sandbox.midtrans.com/v2/qris/trx-123/qr-code', $result['payment_url']);
        $this->assertNotNull($result['expired_at']);

        Http::assertSent(fn (HttpClientRequest $request): bool => $request['payment_type'] === 'qris'
            && ($request['qris']['acquirer'] ?? null) === 'gopay'
            && ! isset($request['customer_details']));
    }

    public function test_midtrans_payment_gateway_briva_sends_bank_code_and_returns_va_number(): void
    {
        Http::fake([
            'api.sandbox.midtrans.com/v2/charge' => Http::response([
                'status_code' => '201',
                'status_message' => 'Success, Bank Transfer transaction is created',
                'transaction_id' => 'trx-456',
                'order_id' => 'DONDU-20240101-000002',
                'gross_amount' => '150000.00',
                'payment_type' => 'bank_transfer',
                'va_numbers' => [
                    ['bank' => 'bri', 'va_number' => '8808123456789012'],
                ],
                'expiry_time' => '2024-01-02 12:00:00 +0700',
            ], 201),
        ]);

        $gateway = app(MidtransPaymentGateway::class);
        $result = $gateway->createTransaction('DONDU-20240101-000002', 150000, 'briva');

        $this->assertSame('8808123456789012', $result['payment_code']);
        $this->assertSame('', $result['payment_url']);

        Http::assertSent(fn (HttpClientRequest $request): bool => $request['payment_type'] === 'bank_transfer'
            && ($request['bank_transfer']['bank'] ?? null) === 'bri');
    }

    public function test_midtrans_payment_gateway_bcava_sends_bank_code_and_returns_va_number(): void
    {
        Http::fake([
            'api.sandbox.midtrans.com/v2/charge' => Http::response([
                'status_code' => '201',
                'status_message' => 'Success, Bank Transfer transaction is created',
                'transaction_id' => 'trx-789',
                'order_id' => 'DONDU-20240101-000003',
                'gross_amount' => '150000.00',
                'payment_type' => 'bank_transfer',
                'va_numbers' => [
                    ['bank' => 'bca', 'va_number' => '8808123456789013'],
                ],
                'expiry_time' => '2024-01-02 12:00:00 +0700',
            ], 201),
        ]);

        $gateway = app(MidtransPaymentGateway::class);
        $result = $gateway->createTransaction('DONDU-20240101-000003', 150000, 'bcava');

        $this->assertSame('8808123456789013', $result['payment_code']);

        Http::assertSent(fn (HttpClientRequest $request): bool => $request['payment_type'] === 'bank_transfer'
            && ($request['bank_transfer']['bank'] ?? null) === 'bca');
    }

    public function test_midtrans_payment_gateway_bniva_sends_bank_code_and_returns_va_number(): void
    {
        Http::fake([
            'api.sandbox.midtrans.com/v2/charge' => Http::response([
                'status_code' => '201',
                'status_message' => 'Success, Bank Transfer transaction is created',
                'transaction_id' => 'trx-bni',
                'order_id' => 'DONDU-20240101-000004',
                'gross_amount' => '150000.00',
                'payment_type' => 'bank_transfer',
                'va_numbers' => [
                    ['bank' => 'bni', 'va_number' => '8808123456789014'],
                ],
                'expiry_time' => '2024-01-02 12:00:00 +0700',
            ], 201),
        ]);

        $gateway = app(MidtransPaymentGateway::class);
        $result = $gateway->createTransaction('DONDU-20240101-000004', 150000, 'bniva');

        $this->assertSame('8808123456789014', $result['payment_code']);

        Http::assertSent(fn (HttpClientRequest $request): bool => $request['payment_type'] === 'bank_transfer'
            && ($request['bank_transfer']['bank'] ?? null) === 'bni');
    }

    public function test_midtrans_payment_gateway_permatava_returns_permata_va_number(): void
    {
        Http::fake([
            'api.sandbox.midtrans.com/v2/charge' => Http::response([
                'status_code' => '201',
                'status_message' => 'Success, PERMATA VA transaction is successful',
                'transaction_id' => 'trx-permata',
                'order_id' => 'DONDU-20240101-000009',
                'gross_amount' => '150000.00',
                'payment_type' => 'bank_transfer',
                'permata_va_number' => '8572123456789015',
                'expiry_time' => '2024-01-02 12:00:00 +0700',
            ], 201),
        ]);

        $gateway = app(MidtransPaymentGateway::class);
        $result = $gateway->createTransaction('DONDU-20240101-000009', 150000, 'permatava');

        $this->assertSame('8572123456789015', $result['payment_code']);
        $this->assertSame('', $result['payment_url']);

        Http::assertSent(fn (HttpClientRequest $request): bool => $request['payment_type'] === 'bank_transfer'
            && ($request['bank_transfer']['bank'] ?? null) === 'permata');
    }

    public function test_midtrans_payment_gateway_mandiriva_sends_echannel_and_returns_biller_and_billkey(): void
    {
        Http::fake([
            'api.sandbox.midtrans.com/v2/charge' => Http::response([
                'status_code' => '201',
                'status_message' => 'Success, Mandiri Bill transaction is created',
                'transaction_id' => 'trx-mandiri',
                'order_id' => 'DONDU-20240101-000005',
                'gross_amount' => '150000.00',
                'payment_type' => 'echannel',
                'biller_code' => '70012',
                'bill_key' => '990012345678',
                'expiry_time' => '2024-01-02 12:00:00 +0700',
            ], 201),
        ]);

        $gateway = app(MidtransPaymentGateway::class);
        $result = $gateway->createTransaction('DONDU-20240101-000005', 150000, 'mandiriva');

        $this->assertSame('70012 990012345678', $result['payment_code']);

        Http::assertSent(fn (HttpClientRequest $request): bool => $request['payment_type'] === 'echannel'
            && ($request['echannel']['bill_info1'] ?? null) === 'Donasi'
            && ($request['echannel']['bill_info2'] ?? null) === 'DONDU-20240101-000005');
    }

    public function test_midtrans_payment_gateway_gopay_returns_qr_and_deeplink(): void
    {
        Http::fake([
            'api.sandbox.midtrans.com/v2/charge' => Http::response([
                'status_code' => '201',
                'status_message' => 'Success, GoPay transaction is created',
                'transaction_id' => 'trx-gopay',
                'order_id' => 'DONDU-20240101-000006',
                'gross_amount' => '150000.00',
                'payment_type' => 'gopay',
                'actions' => [
                    ['name' => 'generate-qr-code', 'url' => 'https://app.sandbox.midtrans.com/gopay/qr/trx-gopay'],
                    ['name' => 'deeplink-redirect', 'url' => 'https://app.sandbox.midtrans.com/gopay/deeplink/trx-gopay'],
                ],
                'expiry_time' => '2024-01-02 12:00:00 +0700',
            ], 201),
        ]);

        $gateway = app(MidtransPaymentGateway::class);
        $result = $gateway->createTransaction('DONDU-20240101-000006', 150000, 'gopay');

        $this->assertSame('https://app.sandbox.midtrans.com/gopay/qr/trx-gopay', $result['payment_code']);
        $this->assertSame('https://app.sandbox.midtrans.com/gopay/deeplink/trx-gopay', $result['payment_url']);
    }

    public function test_midtrans_payment_gateway_rejects_unsupported_methods_and_endpoint_returns_422(): void
    {
        $gateway = app(MidtransPaymentGateway::class);

        foreach (['ovo', 'dana', 'credit_card', 'shopeepay'] as $method) {
            try {
                $gateway->createTransaction('DONDU-20240101-000007', 150000, $method);
                $this->fail("Expected ValidationException for unsupported method: {$method}");
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('payment_method', $e->errors());
            }
        }

        [$fundraiser, $donor, $campaign] = $this->createTestData();
        Sanctum::actingAs($donor);

        $this->postJson('/api/money-donations', [
            'campaign_id' => $campaign->id,
            'amount' => 150000,
            'payment_method' => 'ovo',
        ])->assertUnprocessable()
            ->assertJsonStructure(['meta' => ['errors' => ['payment_method']]]);
    }

    public function test_money_donation_endpoint_normalizes_legacy_va_aliases_to_familiar_codes(): void
    {
        [$fundraiser, $donor, $campaign] = $this->createTestData();
        Sanctum::actingAs($donor);

        Http::fake([
            'api.sandbox.midtrans.com/v2/charge' => Http::response($this->getMockMidtransResponse('briva'), 201),
        ]);

        $this->postJson('/api/money-donations', [
            'campaign_id' => $campaign->id,
            'amount' => 100000,
            'payment_method' => 'va_bri',
        ])->assertCreated()
            ->assertJsonPath('data.payment_method', 'briva')
            ->assertJsonPath('data.payment_code', '8808123456789012');
    }

    public function test_midtrans_payment_gateway_handles_http_and_payload_status_code_errors(): void
    {
        Http::fake([
            'api.sandbox.midtrans.com/v2/charge' => Http::sequence()
                ->push([
                    'status_code' => '400',
                    'status_message' => 'Invalid server key',
                ], 400)
                ->push([
                    'status_code' => '401',
                    'status_message' => 'Access denied due to unauthorized transaction, please check client or server key',
                ], 200),
        ]);

        $gateway = app(MidtransPaymentGateway::class);

        try {
            $gateway->createTransaction('DONDU-20240101-000007', 150000, 'qris');
            $this->fail('Expected exception on HTTP 400');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('Invalid server key', $e->getMessage());
        }

        $this->expectException(\RuntimeException::class);
        $gateway->createTransaction('DONDU-20240101-000008', 150000, 'briva');
    }

    // =============================================================================
    // Webhook Tests
    // =============================================================================

    public function test_webhook_midtrans_invalid_signature_returns_401(): void
    {
        [$fundraiser, $donor, $campaign] = $this->createTestData();
        $donation = $this->createDonation($donor, $campaign);

        $payload = [
            'order_id' => $donation['transaction_code'],
            'transaction_id' => 'MID-123',
            'status_code' => '200',
            'transaction_status' => 'settlement',
            'gross_amount' => '150000.00',
            'payment_type' => 'qris',
            'signature_key' => 'invalid_signature',
        ];

        $this->postJson('/api/webhooks/payment-gateway', $payload)
            ->assertUnauthorized()
            ->assertJsonPath('success', false)
            ->assertJsonPath('meta.code', 401);

        // Signature built from transaction_status instead of status_code must also be rejected
        $payload['signature_key'] = $this->buildSignature($donation['transaction_code'], 'settlement', '150000.00');

        $this->postJson('/api/webhooks/payment-gateway', $payload)
            ->assertUnauthorized()
            ->assertJsonPath('success', false)
            ->assertJsonPath('meta.code', 401);
    }

    public function test_webhook_midtrans_rejects_conflicting_transaction_code_and_malformed_fields(): void
    {
        [$fundraiser, $donor, $campaign] = $this->createTestData();
        $donationA = $this->createDonation($donor, $campaign, 150000, 'qris');
        $donationB = $this->createDonation($donor, $campaign, 150000, 'gopay');

        // Attacker signs order_id of donation A, but injects transaction_code of donation B -> 401
        $this->postJson('/api/webhooks/payment-gateway', [
            'order_id' => $donationA['transaction_code'],
            'transaction_code' => $donationB['transaction_code'],
            'transaction_id' => 'MID-BYPASS-ATTEMPT',
            'status_code' => '200',
            'transaction_status' => 'settlement',
            'gross_amount' => '150000.00',
            'payment_type' => 'qris',
            'signature_key' => $this->buildSignature($donationA['transaction_code'], '200', '150000.00'),
        ])->assertUnauthorized();

        $this->assertDatabaseHas('money_donations', [
            'id' => $donationB['id'],
            'payment_status' => MoneyDonationStatus::Pending->value,
        ]);

        // Non-string fields (e.g. array injection or numeric status_code) -> 401
        $this->postJson('/api/webhooks/payment-gateway', [
            'order_id' => [$donationA['transaction_code']],
            'status_code' => '200',
            'gross_amount' => '150000.00',
            'signature_key' => 'any',
        ])->assertUnauthorized();

        // Empty configured secrets -> 401
        Config::set('services.midtrans.server_key', '');
        Config::set('services.midtrans.signature_key', '');

        $this->postJson('/api/webhooks/payment-gateway', [
            'order_id' => $donationA['transaction_code'],
            'status_code' => '200',
            'gross_amount' => '150000.00',
            'signature_key' => $this->buildSignature($donationA['transaction_code'], '200', '150000.00'),
        ])->assertUnauthorized();
    }

    public function test_webhook_midtrans_test_notification_returns_200_ok(): void
    {
        $orderId = 'payment_notif_test_G489688592_62666927-fd7f-456d-b4c1-f02ebce397dc';
        $payload = [
            'transaction_time' => '2026-12-01 08:18:00',
            'transaction_status' => 'capture',
            'transaction_id' => '513f1f01-c9da-474c-9fc9-d5c64364b709',
            'status_message' => 'midtrans payment notification',
            'status_code' => '200',
            'payment_type' => 'credit_card',
            'order_id' => $orderId,
            'merchant_id' => 'G489688592',
            'gross_amount' => '105000.00',
            'fraud_status' => 'accept',
            'currency' => 'IDR',
            'signature_key' => $this->buildSignature($orderId, '200', '105000.00'),
        ];

        $this->postJson('/api/webhooks/payment-gateway', $payload)
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('meta.code', 200);

        $this->assertDatabaseCount('payment_logs', 0);

        // Invalid signature on payment_notif_test_ must still return 401
        $payload['signature_key'] = 'forged_signature';
        $this->postJson('/api/webhooks/payment-gateway', $payload)
            ->assertUnauthorized();
    }

    public function test_webhook_midtrans_supports_dedicated_signature_secret_key(): void
    {
        Config::set('services.midtrans.signature_key', self::MIDTRANS_SIGNATURE_KEY);

        [$fundraiser, $donor, $campaign] = $this->createTestData();
        $donation = $this->createDonation($donor, $campaign, 150000, 'briva');

        // When MIDTRANS_SIGNATURE_KEY differs from MIDTRANS_SERVER_KEY, signing with MIDTRANS_SERVER_KEY is rejected
        $this->postJson('/api/webhooks/payment-gateway', [
            'order_id' => $donation['transaction_code'],
            'transaction_id' => 'MID-BRI-WRONG-KEY',
            'status_code' => '200',
            'transaction_status' => 'settlement',
            'gross_amount' => '150000.00',
            'payment_type' => 'bank_transfer',
            'va_numbers' => [['bank' => 'bri', 'va_number' => '8808123456789012']],
            'signature_key' => $this->buildSignature($donation['transaction_code'], '200', '150000.00', self::MIDTRANS_SERVER_KEY),
        ])->assertUnauthorized();

        $testOrderId = 'payment_notif_test_G489688592_signature_secret';
        $this->postJson('/api/webhooks/payment-gateway', [
            'order_id' => $testOrderId,
            'transaction_id' => 'MID-TEST-SIG-1',
            'status_code' => '200',
            'transaction_status' => 'capture',
            'gross_amount' => '105000.00',
            'payment_type' => 'credit_card',
            'signature_key' => $this->buildSignature($testOrderId, '200', '105000.00', self::MIDTRANS_SIGNATURE_KEY),
        ])->assertOk();

        $this->postJson('/api/webhooks/payment-gateway', [
            'order_id' => $donation['transaction_code'],
            'transaction_id' => 'MID-BRI-SETTLEMENT-1',
            'status_code' => '200',
            'transaction_status' => 'settlement',
            'gross_amount' => '150000.00',
            'payment_type' => 'bank_transfer',
            'va_numbers' => [['bank' => 'bri', 'va_number' => '8808123456789012']],
            'settlement_time' => '2024-01-01 12:00:00',
            'signature_key' => $this->buildSignature($donation['transaction_code'], '200', '150000.00', self::MIDTRANS_SIGNATURE_KEY),
        ])->assertOk()
            ->assertJsonPath('data.transaction_code', $donation['transaction_code'])
            ->assertJsonPath('data.updated_payment_status', MoneyDonationStatus::Paid->value);

        $this->assertDatabaseHas('payment_logs', [
            'money_donation_id' => $donation['id'],
            'external_reference' => 'MID-BRI-SETTLEMENT-1',
            'payment_channel' => 'briva',
            'webhook_status' => 'settlement',
        ]);
    }

    public function test_webhook_midtrans_valid_settlement_updates_donation_and_campaign(): void
    {
        [$fundraiser, $donor, $campaign] = $this->createTestData();
        $donation = $this->createDonation($donor, $campaign, 150000, 'qris');

        $payload = [
            'order_id' => $donation['transaction_code'],
            'transaction_id' => 'MID-SETTLEMENT-123',
            'status_code' => '200',
            'transaction_status' => 'settlement',
            'gross_amount' => '150000.00',
            'payment_type' => 'qris',
            'settlement_time' => '2024-01-01 12:00:00',
            'signature_key' => $this->buildSignature($donation['transaction_code'], '200', '150000.00'),
        ];

        $this->postJson('/api/webhooks/payment-gateway', $payload)
            ->assertOk()
            ->assertJsonPath('data.transaction_code', $donation['transaction_code'])
            ->assertJsonPath('data.updated_payment_status', MoneyDonationStatus::Paid->value);

        $campaign->refresh();
        $this->assertEquals(150000.0, (float) $campaign->collected_amount);
        $this->assertSame(1, $campaign->donor_count);

        $this->assertDatabaseHas('payment_logs', [
            'money_donation_id' => $donation['id'],
            'external_reference' => 'MID-SETTLEMENT-123',
            'webhook_status' => 'settlement',
        ]);
    }

    public function test_webhook_midtrans_duplicate_settlement_is_idempotent(): void
    {
        [$fundraiser, $donor, $campaign] = $this->createTestData();
        $donation = $this->createDonation($donor, $campaign, 150000, 'qris');

        $payload = [
            'order_id' => $donation['transaction_code'],
            'transaction_id' => 'MID-SETTLEMENT-123',
            'status_code' => '200',
            'transaction_status' => 'settlement',
            'gross_amount' => '150000.00',
            'payment_type' => 'qris',
            'settlement_time' => '2024-01-01 12:00:00',
            'signature_key' => $this->buildSignature($donation['transaction_code'], '200', '150000.00'),
        ];

        // First settlement
        $this->postJson('/api/webhooks/payment-gateway', $payload)->assertOk();

        // Duplicate settlement
        $payload['transaction_id'] = 'MID-SETTLEMENT-123-DUP';
        $this->postJson('/api/webhooks/payment-gateway', $payload)->assertOk();

        $campaign->refresh();
        $this->assertEquals(150000.0, (float) $campaign->collected_amount);
        $this->assertSame(1, $campaign->donor_count);

        $this->assertDatabaseCount('payment_logs', 2); // both logged but only one increments
    }

    public function test_webhook_midtrans_gross_amount_mismatch_returns_422(): void
    {
        [$fundraiser, $donor, $campaign] = $this->createTestData();
        $donation = $this->createDonation($donor, $campaign, 150000, 'qris');

        $payload = [
            'order_id' => $donation['transaction_code'],
            'transaction_id' => 'MID-MISMATCH-123',
            'status_code' => '200',
            'transaction_status' => 'settlement',
            'gross_amount' => '100000.00', // mismatch
            'payment_type' => 'qris',
            'signature_key' => $this->buildSignature($donation['transaction_code'], '200', '100000.00'),
        ];

        $this->postJson('/api/webhooks/payment-gateway', $payload)
            ->assertUnprocessable()
            ->assertJsonStructure(['meta' => ['errors' => ['gross_amount']]]);

        // Sub-Rupiah decimal mismatch (150000.49 vs 150000.00) must also fail validation (422)
        $payload['gross_amount'] = '150000.49';
        $payload['signature_key'] = $this->buildSignature($donation['transaction_code'], '200', '150000.49');

        $this->postJson('/api/webhooks/payment-gateway', $payload)
            ->assertUnprocessable()
            ->assertJsonStructure(['meta' => ['errors' => ['gross_amount']]]);

        // Malformed non-scalar va_numbers.0.bank must not trigger HTTP 500
        $this->postJson('/api/webhooks/payment-gateway', [
            'order_id' => $donation['transaction_code'],
            'transaction_id' => 'MID-MALFORMED-BANK',
            'status_code' => '200',
            'transaction_status' => 'pending',
            'gross_amount' => '150000.00',
            'payment_type' => 'bank_transfer',
            'va_numbers' => [['bank' => ['nested_array']]],
            'signature_key' => $this->buildSignature($donation['transaction_code'], '200', '150000.00'),
        ])->assertOk();
    }

    public function test_webhook_midtrans_capture_with_accept_fraud_status_marks_paid(): void
    {
        [$fundraiser, $donor, $campaign] = $this->createTestData();
        $donation = $this->createDonation($donor, $campaign, 150000, 'qris');

        $payload = [
            'order_id' => $donation['transaction_code'],
            'transaction_id' => 'MID-CAPTURE-123',
            'status_code' => '200',
            'transaction_status' => 'capture',
            'gross_amount' => '150000.00',
            'payment_type' => 'bank_transfer',
            'va_numbers' => [['bank' => 'bca', 'va_number' => '8808123456789013']],
            'fraud_status' => 'accept',
            'settlement_time' => '2024-01-01 12:00:00',
            'signature_key' => $this->buildSignature($donation['transaction_code'], '200', '150000.00'),
        ];

        $this->postJson('/api/webhooks/payment-gateway', $payload)
            ->assertOk()
            ->assertJsonPath('data.updated_payment_status', MoneyDonationStatus::Paid->value);

        $campaign->refresh();
        $this->assertEquals(150000.0, (float) $campaign->collected_amount);
        $this->assertSame(1, $campaign->donor_count);
    }

    public function test_webhook_midtrans_capture_with_deny_fraud_status_does_not_mark_paid(): void
    {
        [$fundraiser, $donor, $campaign] = $this->createTestData();
        $donation = $this->createDonation($donor, $campaign, 150000, 'qris');

        $payload = [
            'order_id' => $donation['transaction_code'],
            'transaction_id' => 'MID-CAPTURE-DENY',
            'status_code' => '202',
            'transaction_status' => 'capture',
            'gross_amount' => '150000.00',
            'payment_type' => 'bank_transfer',
            'fraud_status' => 'deny',
            'signature_key' => $this->buildSignature($donation['transaction_code'], '202', '150000.00'),
        ];

        $this->postJson('/api/webhooks/payment-gateway', $payload)
            ->assertOk()
            ->assertJsonPath('data.updated_payment_status', MoneyDonationStatus::Pending->value);

        $campaign->refresh();
        $this->assertEquals(0.0, (float) $campaign->collected_amount);
        $this->assertSame(0, $campaign->donor_count);
    }

    public function test_webhook_midtrans_expire_marks_expired(): void
    {
        [$fundraiser, $donor, $campaign] = $this->createTestData();
        $donation = $this->createDonation($donor, $campaign, 50000, 'gopay');

        $payload = [
            'order_id' => $donation['transaction_code'],
            'transaction_id' => 'MID-EXPIRE-123',
            'status_code' => '202',
            'transaction_status' => 'expire',
            'gross_amount' => '50000.00',
            'payment_type' => 'gopay',
            'signature_key' => $this->buildSignature($donation['transaction_code'], '202', '50000.00'),
        ];

        $this->postJson('/api/webhooks/payment-gateway', $payload)
            ->assertOk()
            ->assertJsonPath('data.updated_payment_status', MoneyDonationStatus::Expired->value);

        $campaign->refresh();
        $this->assertEquals(0.0, (float) $campaign->collected_amount);
        $this->assertSame(0, $campaign->donor_count);
    }

    public function test_webhook_midtrans_cancel_marks_failed(): void
    {
        [$fundraiser, $donor, $campaign] = $this->createTestData();
        $donation = $this->createDonation($donor, $campaign, 75000, 'bniva');

        $payload = [
            'order_id' => $donation['transaction_code'],
            'transaction_id' => 'MID-CANCEL-123',
            'status_code' => '202',
            'transaction_status' => 'cancel',
            'gross_amount' => '75000.00',
            'payment_type' => 'bank_transfer',
            'signature_key' => $this->buildSignature($donation['transaction_code'], '202', '75000.00'),
        ];

        $this->postJson('/api/webhooks/payment-gateway', $payload)
            ->assertOk()
            ->assertJsonPath('data.updated_payment_status', MoneyDonationStatus::Failed->value);

        $campaign->refresh();
        $this->assertEquals(0.0, (float) $campaign->collected_amount);
        $this->assertSame(0, $campaign->donor_count);
    }

    public function test_webhook_midtrans_deny_marks_failed(): void
    {
        [$fundraiser, $donor, $campaign] = $this->createTestData();
        $donation = $this->createDonation($donor, $campaign, 75000, 'mandiriva');

        $payload = [
            'order_id' => $donation['transaction_code'],
            'transaction_id' => 'MID-DENY-123',
            'status_code' => '202',
            'transaction_status' => 'deny',
            'gross_amount' => '75000.00',
            'payment_type' => 'echannel',
            'signature_key' => $this->buildSignature($donation['transaction_code'], '202', '75000.00'),
        ];

        $this->postJson('/api/webhooks/payment-gateway', $payload)
            ->assertOk()
            ->assertJsonPath('data.updated_payment_status', MoneyDonationStatus::Failed->value);

        $campaign->refresh();
        $this->assertEquals(0.0, (float) $campaign->collected_amount);
        $this->assertSame(0, $campaign->donor_count);
    }

    public function test_webhook_midtrans_failure_marks_failed(): void
    {
        [$fundraiser, $donor, $campaign] = $this->createTestData();
        $donation = $this->createDonation($donor, $campaign, 75000, 'bcava');

        $payload = [
            'order_id' => $donation['transaction_code'],
            'transaction_id' => 'MID-FAILURE-123',
            'status_code' => '202',
            'transaction_status' => 'failure',
            'gross_amount' => '75000.00',
            'payment_type' => 'bank_transfer',
            'signature_key' => $this->buildSignature($donation['transaction_code'], '202', '75000.00'),
        ];

        $this->postJson('/api/webhooks/payment-gateway', $payload)
            ->assertOk()
            ->assertJsonPath('data.updated_payment_status', MoneyDonationStatus::Failed->value);

        $campaign->refresh();
        $this->assertEquals(0.0, (float) $campaign->collected_amount);
        $this->assertSame(0, $campaign->donor_count);
    }
}
