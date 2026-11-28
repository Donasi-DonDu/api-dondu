<?php

namespace App\Support;

use App\Contracts\PaymentGatewayInterface;
use Illuminate\Support\Carbon;

class SimulatedPaymentGateway implements PaymentGatewayInterface
{
    /**
     * @return array{payment_code: string, payment_url: string, expired_at: Carbon}
     */
    public function createTransaction(string $transactionCode, float $amount, string $paymentMethod): array
    {
        $paymentCode = str_starts_with($paymentMethod, 'va_')
            ? '8808'.str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT)
            : strtoupper($paymentMethod).'-'.substr(md5($transactionCode), 0, 10);

        $baseUrl = rtrim((string) config('app.url', 'http://localhost:8000'), '/');

        return [
            'payment_code' => $paymentCode,
            'payment_url' => "{$baseUrl}/payments/simulate/{$transactionCode}",
            'expired_at' => now()->addHours(24),
        ];
    }
}
