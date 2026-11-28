<?php

namespace App\Contracts;

use Illuminate\Support\Carbon;

interface PaymentGatewayInterface
{
    /**
     * Create a payment instruction for a money donation.
     *
     * @return array{payment_code: string, payment_url: string, expired_at: Carbon}
     */
    public function createTransaction(string $transactionCode, float $amount, string $paymentMethod): array;
}
