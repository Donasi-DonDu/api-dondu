<?php

namespace App\Support;

use App\Contracts\PaymentGatewayInterface;
use App\Enums\PaymentMethod;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class MidtransPaymentGateway implements PaymentGatewayInterface
{
    /**
     * @param  array<string, mixed>  $options
     * @return array{payment_code: string, payment_url: string, expired_at: Carbon}
     */
    public function createTransaction(string $transactionCode, float $amount, string $paymentMethod, array $options = []): array
    {
        $method = $this->resolveSupportedMethod($paymentMethod);
        $paymentType = (string) $method->midtransPaymentType();

        $config = config('services.midtrans');
        $apiUrl = rtrim((string) ($config['api_url'] ?? 'https://api.sandbox.midtrans.com'), '/');
        $serverKey = (string) ($config['server_key'] ?? '');
        $grossAmount = (int) round($amount);

        $payload = $this->buildChargePayload($method, $paymentType, $transactionCode, $grossAmount, $options);

        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->connectTimeout(5)
            ->timeout(15)
            ->post("{$apiUrl}/v2/charge", $payload);

        $data = $response->json();
        $midtransStatusCode = is_array($data) && isset($data['status_code'])
            ? (int) $data['status_code']
            : 0;

        if ($response->failed() || ! is_array($data) || $midtransStatusCode >= 400) {
            $statusMessage = is_array($data)
                ? (string) ($data['status_message'] ?? 'Unknown Midtrans error')
                : 'Invalid Midtrans response';

            Log::warning('Midtrans Core API charge failed.', [
                'order_id' => $transactionCode,
                'payment_method' => $method->value,
                'http_status' => $response->status(),
                'midtrans_status_code' => is_array($data) ? ($data['status_code'] ?? null) : null,
                'status_message' => $statusMessage,
                'validation_messages' => is_array($data) ? ($data['validation_messages'] ?? null) : null,
            ]);

            throw new RuntimeException("Midtrans Core API error: {$statusMessage}");
        }

        return $this->parseChargeResponse($paymentType, $data);
    }

    private function resolveSupportedMethod(string $paymentMethod): PaymentMethod
    {
        $normalized = PaymentMethod::normalize($paymentMethod);
        $method = PaymentMethod::tryFrom($normalized);

        if ($method === null || ! $method->isSupportedByMidtransCore()) {
            throw ValidationException::withMessages([
                'payment_method' => [
                    trans('money_donation.midtrans_method_unsupported', ['method' => $paymentMethod]),
                ],
            ]);
        }

        return $method;
    }

    /**
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    private function buildChargePayload(
        PaymentMethod $method,
        string $paymentType,
        string $transactionCode,
        int $grossAmount,
        array $options = [],
    ): array {
        $payload = [
            'payment_type' => $paymentType,
            'transaction_details' => [
                'order_id' => $transactionCode,
                'gross_amount' => $grossAmount,
            ],
        ];

        if (! in_array($paymentType, ['ovo', 'credit_card'], true)) {
            $payload['custom_expiry'] = [
                'expiry_duration' => 24,
                'unit' => 'hour',
            ];
        }

        $customerDetails = $this->extractCustomerDetails($options);
        if ($customerDetails !== []) {
            $payload['customer_details'] = $customerDetails;
        }

        $callbackUrl = $this->resolveCallbackUrl($options);
        $bankCode = $method->midtransBankCode();
        $cstoreName = $method->midtransCstoreName();

        if ($paymentType === 'bank_transfer' && $bankCode !== null) {
            $payload['bank_transfer'] = [
                'bank' => $bankCode,
            ];
        } elseif ($paymentType === 'echannel') {
            $payload['echannel'] = [
                'bill_info1' => 'Donasi',
                'bill_info2' => mb_substr($transactionCode, 0, 30),
            ];
        } elseif ($paymentType === 'qris') {
            $payload['qris'] = [
                'acquirer' => 'gopay',
            ];
        } elseif ($paymentType === 'gopay' && $callbackUrl !== null) {
            $payload['gopay'] = [
                'enable_callback' => true,
                'callback_url' => $callbackUrl,
            ];
        } elseif ($paymentType === 'shopeepay') {
            $payload['shopeepay'] = [
                'callback_url' => $callbackUrl ?? rtrim((string) config('app.url', 'https://dondu.id'), '/'),
            ];
        } elseif ($paymentType === 'ovo') {
            if (! isset($customerDetails['phone'])) {
                throw ValidationException::withMessages([
                    'customer_phone' => [trans('money_donation.customer_phone_required_for_ovo')],
                ]);
            }
        } elseif ($paymentType === 'cstore' && $cstoreName !== null) {
            $payload['cstore'] = [
                'store' => $cstoreName,
                'message' => 'Donasi DonDu',
            ];
        } elseif ($paymentType === 'bca_klikpay') {
            $payload['bca_klikpay'] = [
                'description' => mb_substr("Donasi {$transactionCode}", 0, 50),
            ];
        } elseif ($paymentType === 'credit_card') {
            $cardTokenId = isset($options['card_token_id']) && is_string($options['card_token_id'])
                ? trim($options['card_token_id'])
                : '';

            if ($cardTokenId === '') {
                throw ValidationException::withMessages([
                    'card_token_id' => [trans('money_donation.card_token_id_required')],
                ]);
            }

            $payload['credit_card'] = [
                'token_id' => $cardTokenId,
                'authentication' => true,
            ];
        }

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{payment_code: string, payment_url: string, expired_at: Carbon}
     */
    private function parseChargeResponse(string $paymentType, array $data): array
    {
        $paymentCode = isset($data['payment_code']) && is_string($data['payment_code'])
            ? $data['payment_code']
            : '';
        $paymentUrl = isset($data['payment_url']) && is_string($data['payment_url'])
            ? $data['payment_url']
            : '';
        $expiredAt = isset($data['expiry_time']) && is_string($data['expiry_time'])
            ? Carbon::parse($data['expiry_time'], 'Asia/Jakarta')->utc()
            : now()->addHours(24);

        if ($paymentType === 'bank_transfer') {
            if (isset($data['va_numbers']) && is_array($data['va_numbers'])) {
                foreach ($data['va_numbers'] as $va) {
                    if (is_array($va) && isset($va['va_number']) && is_string($va['va_number'])) {
                        $paymentCode = $va['va_number'];
                        break;
                    }
                }
            } elseif (isset($data['permata_va_number']) && is_string($data['permata_va_number'])) {
                $paymentCode = $data['permata_va_number'];
            }
        } elseif ($paymentType === 'echannel') {
            $billerCode = $data['biller_code'] ?? $data['company_code'] ?? null;
            if (is_string($billerCode) && isset($data['bill_key']) && is_string($data['bill_key'])) {
                $paymentCode = "{$billerCode} {$data['bill_key']}";
            } elseif (isset($data['bill_info1'], $data['bill_info2']) && is_string($data['bill_info1']) && is_string($data['bill_info2'])) {
                $paymentCode = "{$data['bill_info1']} {$data['bill_info2']}";
            }
        } elseif ($paymentType === 'qris') {
            $qrCodeUrl = $this->extractActionUrl($data, 'generate-qr-code');
            if ($paymentUrl === '' && $qrCodeUrl !== '') {
                $paymentUrl = $qrCodeUrl;
            }

            if ($paymentCode === '' && isset($data['qr_string']) && is_string($data['qr_string']) && $data['qr_string'] !== '') {
                $paymentCode = mb_strlen($data['qr_string']) <= 255
                    ? $data['qr_string']
                    : ($qrCodeUrl !== '' ? $qrCodeUrl : (string) ($data['transaction_id'] ?? ''));
            } elseif ($paymentCode === '' && $qrCodeUrl !== '') {
                $paymentCode = $qrCodeUrl;
            }
        } elseif (in_array($paymentType, ['gopay', 'shopeepay', 'dana'], true)) {
            $qrCodeUrl = $this->extractActionUrl($data, 'generate-qr-code');
            $deeplinkUrl = $this->extractActionUrl($data, 'deeplink-redirect');
            $redirectUrl = isset($data['redirect_url']) && is_string($data['redirect_url'])
                ? $data['redirect_url']
                : '';

            if ($qrCodeUrl !== '') {
                $paymentCode = $qrCodeUrl;
            } elseif ($paymentCode === '' && isset($data['transaction_id']) && is_string($data['transaction_id'])) {
                $paymentCode = $data['transaction_id'];
            }

            if ($deeplinkUrl !== '') {
                $paymentUrl = $deeplinkUrl;
            } elseif ($paymentUrl === '' && $redirectUrl !== '') {
                $paymentUrl = $redirectUrl;
            }
        } elseif (in_array($paymentType, ['akulaku', 'kredivo', 'bca_klikpay', 'credit_card', 'ovo'], true)) {
            $redirectUrl = isset($data['redirect_url']) && is_string($data['redirect_url'])
                ? $data['redirect_url']
                : $this->extractActionUrl($data, 'deeplink-redirect');

            if ($paymentUrl === '' && $redirectUrl !== '') {
                $paymentUrl = $redirectUrl;
            }

            if ($paymentCode === '') {
                if (isset($data['masked_card']) && is_string($data['masked_card']) && $data['masked_card'] !== '') {
                    $paymentCode = $data['masked_card'];
                } elseif (isset($data['transaction_id']) && is_string($data['transaction_id'])) {
                    $paymentCode = $data['transaction_id'];
                }
            }
        }

        return [
            'payment_code' => $paymentCode,
            'payment_url' => $paymentUrl,
            'expired_at' => $expiredAt,
        ];
    }

    /**
     * @param  array<string, mixed>  $options
     * @return array<string, string>
     */
    private function extractCustomerDetails(array $options): array
    {
        if (! isset($options['customer']) || ! is_array($options['customer'])) {
            return [];
        }

        $details = [];
        foreach (['first_name', 'last_name', 'email', 'phone'] as $key) {
            if (isset($options['customer'][$key]) && is_string($options['customer'][$key])) {
                $value = trim($options['customer'][$key]);
                if ($value !== '') {
                    $details[$key] = $value;
                }
            }
        }

        return $details;
    }

    /**
     * @param  array<string, mixed>  $options
     */
    private function resolveCallbackUrl(array $options): ?string
    {
        if (isset($options['callback_url']) && is_string($options['callback_url'])) {
            $url = trim($options['callback_url']);

            return $url !== '' ? $url : null;
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function extractActionUrl(array $data, string $actionName): string
    {
        if (! isset($data['actions']) || ! is_array($data['actions'])) {
            return '';
        }

        foreach ($data['actions'] as $action) {
            if (
                is_array($action)
                && ($action['name'] ?? null) === $actionName
                && isset($action['url'])
                && is_string($action['url'])
            ) {
                return $action['url'];
            }
        }

        return '';
    }
}
