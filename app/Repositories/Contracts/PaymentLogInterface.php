<?php

namespace App\Repositories\Contracts;

use App\Models\PaymentLog;

interface PaymentLogInterface
{
    public function create(array $data): PaymentLog;

    public function existsByDonationAndReference(int $donationId, string $externalReference, string $webhookStatus): bool;

    public function findLatestByDonationIdAndReference(int $donationId, string $externalReference, string $webhookStatus): ?PaymentLog;
}
