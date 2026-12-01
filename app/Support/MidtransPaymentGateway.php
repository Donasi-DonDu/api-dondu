<?php

namespace App\Support;

use App\Contracts\PaymentGatewayInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class MidtransPaymentGateway implements PaymentGatewayInterface
{
    public function createTransaction(string $transactionCode, float $amount, string $paymentMethod): array
    {
        $config = config('services.midtrans');
        $apiUrl = $config['api_url'] ?? 'https://api.sandbox.midtrans.com';
        $serverKey = $config['server_key'] ?? '';

        $grossAmount = (int) round((float) $amount);

        $paymentType = $this->mapPaymentMethod($paymentMethod);

        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->timeout(15)
            ->post("{$apiUrl}/v2/charge", [
                'transaction_details' => [
                    'order_id' => $transactionCode,
                    'gross_amount' => $grossAmount,
                ],
                'customer_details' => [
                    'first_name' => '',
                    'email' => '',
                ],
                'custom_expiry' => [
                    'expiry_duration' => 24,
                    'unit' => 'hour',
                ],
                'payment_type' => $paymentType,
            ]);

        if ($response->failed() || $response->status() >= 400) {
            throw new \Exception('Midtrans Core API error', 0);
        }

        $data = $response->json();

        $paymentCode = '';
        $paymentUrl = '';
        $expiredAt = now()->addHours(24);

        if (isset($data['payment_code'])) {
            $paymentCode = $data['payment_code'];
        }
        if (isset($data['payment_url'])) {
            $paymentUrl = $data['payment_url'];
        }
        if (isset($data['expiry_time'])) {
            $expiredAt = Carbon::parse($data['expiry_time']);
        }

        // Parse bank_transfer VA numbers
        if ($paymentType === 'bank_transfer' && isset($data['va_numbers']) && is_array($data['va_numbers'])) {
            foreach ($data['va_numbers'] as $va) {
                if (isset($va['va_number'])) {
                    $paymentCode = $va['va_number'];
                    break;
                }
            }
        }

        // Parse echannel (Mandiri VA) bill info
        if ($paymentType === 'echannel' && isset($data['bill_info1'], $data['bill_info2'])) {
            $paymentCode = $data['bill_info1'].' '.$data['bill_info2'];
        }

        // Parse gopay actions
        if ($paymentType === 'gopay' && isset($data['actions']) && is_array($data['actions'])) {
            foreach ($data['actions'] as $action) {
                if (isset($action['name'], $action['url'])) {
                    if ($action['name'] === 'generate-qr-code') {
                        $paymentCode = $action['url'];
                    } elseif ($action['name'] === 'deeplink-redirect') {
                        $paymentUrl = $action['url'];
                    }
                }
            }
        }

        return [
            'payment_code' => $paymentCode,
            'payment_url' => $paymentUrl,
            'expired_at' => $expiredAt,
        ];
    }

    protected function mapPaymentMethod(string $paymentMethod): string
    {
        $method = strtolower($paymentMethod);

        switch ($method) {
            case 'qris':
                return 'qris';
            case 'va_bri':
                return 'bank_transfer';
            case 'va_bca':
                return 'bank_transfer';
            case 'va_bni':
                return 'bank_transfer';
            case 'va_mandiri':
                return 'echannel';
            case 'gopay':
                return 'gopay';
            case 'ovo':
            case 'dana':
            case 'credit_card':
            default:
                throw new ValidationException(
                    validator: Validator::make(
                        [],
                        [
                            'payment_method' => ["Metode pembayaran '{$paymentMethod}' belum didukung pada Midtrans Core API. Gunakan QRIS, VA BRI/BCA/BNI/Mandiri, atau GoPay."],
                        ]
                    )
                );
        }
    }
}
