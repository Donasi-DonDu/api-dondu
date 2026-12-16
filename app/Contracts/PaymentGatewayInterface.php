<?php

namespace App\Contracts;

interface PaymentGatewayInterface
{
    public function createTransaction(string $transactionCode, float $amount, string $paymentMethod, array $options = []): array;
}
