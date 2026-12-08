<?php

namespace App\Support;

use App\Contracts\PaymentGatewayInterface;
use App\Enums\PaymentMethod;
use Illuminate\Support\Carbon;

class SimulatedPaymentGateway implements PaymentGatewayInterface
{
    /**
     * @param  array<string, mixed>  $options
     * @return array{payment_code: string, payment_url: string, expired_at: Carbon}
     */
    public function createTransaction(string $transactionCode, float $amount, string $paymentMethod, array $options = []): array
    {
        $normalized = PaymentMethod::normalize($paymentMethod);
        $method = PaymentMethod::tryFrom($normalized);

        $paymentCode = $method?->isVirtualAccount()
            ? '8808'.str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT)
            : mb_strtoupper($normalized).'-'.mb_substr(md5($transactionCode), 0, 10);

        $baseUrl = rtrim((string) config('app.url', 'http://localhost:8000'), '/');

        return [
            'payment_code' => $paymentCode,
            'payment_url' => "{$baseUrl}/payments/simulate/{$transactionCode}",
            'expired_at' => now()->addHours(24),
        ];
    }
}
