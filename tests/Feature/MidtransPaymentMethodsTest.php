<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Http\Requests\PaymentWebhookRequest;
use App\Http\Requests\StoreMoneyDonationRequest;
use App\Support\MidtransPaymentGateway;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use ReflectionMethod;
use Tests\TestCase;

class MidtransPaymentMethodsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Config::set('services.payment_gateway.driver', 'midtrans');
        Config::set('services.midtrans.api_url', 'https://api.sandbox.midtrans.com');
        Config::set('services.midtrans.server_key', 'SB-Mid-server-test-key');
    }

    public function test_all_indonesian_payment_methods_are_supported_by_midtrans_core(): void
    {
        foreach (PaymentMethod::cases() as $method) {
            $this->assertTrue(
                $method->isSupportedByMidtransCore(),
                "Expected {$method->value} to be supported by Midtrans Core API."
            );
            $this->assertNotNull($method->midtransPaymentType());
        }
    }

    public function test_midtrans_gateway_charges_cimb_and_danamon_virtual_accounts(): void
    {
        Http::fake([
            'https://api.sandbox.midtrans.com/v2/charge' => Http::sequence()
                ->push([
                    'status_code' => '201',
                    'va_numbers' => [
                        ['bank' => 'cimb', 'va_number' => '805900123456789'],
                    ],
                    'expiry_time' => '2026-12-09 15:00:00',
                ], 200)
                ->push([
                    'status_code' => '201',
                    'va_numbers' => [
                        ['bank' => 'danamon', 'va_number' => '791500123456789'],
                    ],
                    'expiry_time' => '2026-12-09 15:00:00',
                ], 200),
        ]);

        $gateway = new MidtransPaymentGateway;

        $cimb = $gateway->createTransaction('DONDU-20261208-100001', 50000, 'cimbva');
        $danamon = $gateway->createTransaction('DONDU-20261208-100002', 75000, 'danamonva');

        $this->assertSame('805900123456789', $cimb['payment_code']);
        $this->assertSame('791500123456789', $danamon['payment_code']);

        Http::assertSent(fn (Request $request): bool => $request['payment_type'] === 'bank_transfer'
            && data_get($request->data(), 'bank_transfer.bank') === 'cimb');

        Http::assertSent(fn (Request $request): bool => $request['payment_type'] === 'bank_transfer'
            && data_get($request->data(), 'bank_transfer.bank') === 'danamon');
    }

    public function test_midtrans_gateway_charges_indomaret_and_alfamart_cstore(): void
    {
        Http::fake([
            'https://api.sandbox.midtrans.com/v2/charge' => Http::sequence()
                ->push([
                    'status_code' => '201',
                    'payment_code' => '112233445566',
                    'expiry_time' => '2026-12-09 15:00:00',
                ], 200)
                ->push([
                    'status_code' => '201',
                    'payment_code' => '665544332211',
                    'expiry_time' => '2026-12-09 15:00:00',
                ], 200),
        ]);

        $gateway = new MidtransPaymentGateway;

        $indomaret = $gateway->createTransaction('DONDU-20261208-100003', 50000, 'indomaret');
        $alfamart = $gateway->createTransaction('DONDU-20261208-100004', 50000, 'alfamart');

        $this->assertSame('112233445566', $indomaret['payment_code']);
        $this->assertSame('665544332211', $alfamart['payment_code']);

        Http::assertSent(fn (Request $request): bool => $request['payment_type'] === 'cstore'
            && data_get($request->data(), 'cstore.store') === 'indomaret');

        Http::assertSent(fn (Request $request): bool => $request['payment_type'] === 'cstore'
            && data_get($request->data(), 'cstore.store') === 'alfamart');
    }

    public function test_midtrans_gateway_charges_shopeepay_dana_paylater_and_bca_klikpay(): void
    {
        Http::fake([
            'https://api.sandbox.midtrans.com/v2/charge' => Http::sequence()
                ->push([
                    'status_code' => '201',
                    'transaction_id' => 'trx-shopeepay-1',
                    'actions' => [
                        ['name' => 'deeplink-redirect', 'url' => 'https://wsa.wallet.airpay.co.id/pay/123'],
                    ],
                ], 200)
                ->push([
                    'status_code' => '201',
                    'transaction_id' => 'trx-dana-1',
                    'redirect_url' => 'https://m.dana.id/pay/123',
                ], 200)
                ->push([
                    'status_code' => '201',
                    'transaction_id' => 'trx-akulaku-1',
                    'redirect_url' => 'https://api.sandbox.midtrans.com/v2/akulaku/redirect/123',
                ], 200)
                ->push([
                    'status_code' => '201',
                    'transaction_id' => 'trx-kredivo-1',
                    'redirect_url' => 'https://api.sandbox.midtrans.com/v2/kredivo/redirect/123',
                ], 200)
                ->push([
                    'status_code' => '201',
                    'transaction_id' => 'trx-klikpay-1',
                    'redirect_url' => 'https://api.sandbox.midtrans.com/v2/klikpay/redirect/123',
                ], 200),
        ]);

        $gateway = new MidtransPaymentGateway;

        $shopeepay = $gateway->createTransaction('DONDU-20261208-100005', 50000, 'shopeepay', [
            'callback_url' => 'https://dondu.id/callback',
        ]);
        $dana = $gateway->createTransaction('DONDU-20261208-100006', 50000, 'dana');
        $akulaku = $gateway->createTransaction('DONDU-20261208-100007', 50000, 'akulaku');
        $kredivo = $gateway->createTransaction('DONDU-20261208-100008', 50000, 'kredivo');
        $klikpay = $gateway->createTransaction('DONDU-20261208-100009', 50000, 'bca_klikpay');

        $this->assertSame('https://wsa.wallet.airpay.co.id/pay/123', $shopeepay['payment_url']);
        $this->assertSame('https://m.dana.id/pay/123', $dana['payment_url']);
        $this->assertSame('https://api.sandbox.midtrans.com/v2/akulaku/redirect/123', $akulaku['payment_url']);
        $this->assertSame('https://api.sandbox.midtrans.com/v2/kredivo/redirect/123', $kredivo['payment_url']);
        $this->assertSame('https://api.sandbox.midtrans.com/v2/klikpay/redirect/123', $klikpay['payment_url']);
    }

    public function test_midtrans_gateway_requires_phone_for_ovo_and_omits_24h_custom_expiry(): void
    {
        $gateway = new MidtransPaymentGateway;

        try {
            $gateway->createTransaction('DONDU-20261208-100010', 50000, 'ovo');
            $this->fail('Expected ValidationException when phone is missing for OVO.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('customer_phone', $e->errors());
        }

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/charge' => Http::response([
                'status_code' => '201',
                'transaction_id' => 'trx-ovo-1',
                'redirect_url' => 'https://api.sandbox.midtrans.com/v2/ovo/123',
            ], 200),
        ]);

        $ovo = $gateway->createTransaction('DONDU-20261208-100011', 50000, 'ovo', [
            'customer' => [
                'first_name' => 'Donatur',
                'email' => 'donatur@example.com',
                'phone' => '+628123456789',
            ],
        ]);

        $this->assertSame('trx-ovo-1', $ovo['payment_code']);
        Http::assertSent(fn (Request $request): bool => $request['payment_type'] === 'ovo'
            && data_get($request->data(), 'customer_details.phone') === '+628123456789'
            && ! array_key_exists('custom_expiry', $request->data()));
    }

    public function test_midtrans_gateway_requires_card_token_for_credit_card(): void
    {
        $gateway = new MidtransPaymentGateway;

        try {
            $gateway->createTransaction('DONDU-20261208-100012', 50000, 'credit_card');
            $this->fail('Expected ValidationException when card_token_id is missing.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('card_token_id', $e->errors());
        }

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/charge' => Http::response([
                'status_code' => '201',
                'transaction_id' => 'trx-cc-1',
                'masked_card' => '481111-1114',
                'redirect_url' => 'https://api.sandbox.midtrans.com/v2/token/rba/redirect/123',
            ], 200),
        ]);

        $cc = $gateway->createTransaction('DONDU-20261208-100013', 50000, 'credit_card', [
            'card_token_id' => 'tok-test-12345',
        ]);

        $this->assertSame('481111-1114', $cc['payment_code']);
        $this->assertSame('https://api.sandbox.midtrans.com/v2/token/rba/redirect/123', $cc['payment_url']);

        Http::assertSent(fn (Request $request): bool => $request['payment_type'] === 'credit_card'
            && data_get($request->data(), 'credit_card.token_id') === 'tok-test-12345'
            && data_get($request->data(), 'credit_card.authentication') === true
            && ! array_key_exists('custom_expiry', $request->data()));
    }

    public function test_payment_webhook_request_normalizes_all_new_midtrans_payment_types(): void
    {
        $cases = [
            [['payment_type' => 'bank_transfer', 'va_numbers' => [['bank' => 'cimb']]], 'cimbva'],
            [['payment_type' => 'bank_transfer', 'va_numbers' => [['bank' => 'danamon']]], 'danamonva'],
            [['payment_type' => 'cstore', 'store' => 'indomaret'], 'indomaret'],
            [['payment_type' => 'cstore', 'store' => 'alfamart'], 'alfamart'],
            [['payment_type' => 'shopeepay'], 'shopeepay'],
            [['payment_type' => 'ovo'], 'ovo'],
            [['payment_type' => 'dana'], 'dana'],
            [['payment_type' => 'akulaku'], 'akulaku'],
            [['payment_type' => 'kredivo'], 'kredivo'],
            [['payment_type' => 'bca_klikpay'], 'bca_klikpay'],
            [['payment_type' => 'credit_card'], 'credit_card'],
        ];

        foreach ($cases as [$payload, $expected]) {
            $request = PaymentWebhookRequest::create(
                '/api/webhooks/payment-gateway',
                'POST',
                array_merge([
                    'order_id' => 'DONDU-20261208-999999',
                    'transaction_id' => 'trx-999',
                    'transaction_status' => 'settlement',
                    'gross_amount' => '50000.00',
                ], $payload)
            );

            $reflection = new ReflectionMethod($request, 'prepareForValidation');
            $reflection->invoke($request);

            $this->assertSame($expected, $request->input('payment_type'));
        }
    }

    public function test_midtrans_gateway_parses_expiry_time_as_asia_jakarta_and_converts_to_utc(): void
    {
        Http::fake([
            'https://api.sandbox.midtrans.com/v2/charge' => Http::response([
                'status_code' => '201',
                'qr_string' => '000201010212',
                'expiry_time' => '2026-12-10 15:00:00',
            ], 200),
        ]);

        $gateway = new MidtransPaymentGateway;
        $result = $gateway->createTransaction('DONDU-20261209-100001', 50000, 'qris');

        $this->assertSame('UTC', $result['expired_at']->timezoneName);
        $this->assertSame('2026-12-10T08:00:00.000000Z', $result['expired_at']->toISOString());
    }

    public function test_store_money_donation_request_enforces_per_method_minimum_amount(): void
    {
        $cases = [
            ['qris', 1000, true, '1.000'],
            ['qris', 999, false, '1.000'],
            ['gopay', 1000, true, '1.000'],
            ['briva', 1000, true, '1.000'],
            ['akulaku', 5000, true, '5.000'],
            ['akulaku', 4999, false, '5.000'],
            ['bcava', 10000, true, '10.000'],
            ['bcava', 9999, false, '10.000'],
            ['credit_card', 9999, false, '10.000'],
            ['indomaret', 9999, false, '10.000'],
            ['bca_klikpay', 9999, false, '10.000'],
        ];

        foreach ($cases as [$method, $amount, $shouldPass, $formattedMin]) {
            $request = StoreMoneyDonationRequest::create('/api/money-donations', 'POST', [
                'payment_method' => $method,
                'amount' => $amount,
            ]);

            $reflection = new ReflectionMethod($request, 'prepareForValidation');
            $reflection->invoke($request);

            $rules = $request->rules();
            $messages = $request->messages();

            $validator = Validator::make(
                ['amount' => $amount],
                ['amount' => $rules['amount']],
                $messages
            );

            $this->assertSame(
                $shouldPass,
                $validator->passes(),
                "Expected amount {$amount} for {$method} to ".($shouldPass ? 'pass' : 'fail')
            );

            if (! $shouldPass) {
                $this->assertSame(
                    "Nominal donasi minimal Rp{$formattedMin}.",
                    $validator->errors()->first('amount')
                );
            }
        }
    }
}
