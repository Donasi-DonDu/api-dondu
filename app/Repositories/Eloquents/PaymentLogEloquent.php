<?php

namespace App\Repositories\Eloquents;

use App\Models\PaymentLog;
use App\Repositories\Contracts\PaymentLogInterface;

class PaymentLogEloquent implements PaymentLogInterface
{
    public function create(array $data): PaymentLog
    {
        return PaymentLog::create($data);
    }

    public function existsByDonationAndReference(int $donationId, string $externalReference, string $webhookStatus): bool
    {
        return PaymentLog::where('money_donation_id', $donationId)
            ->where('external_reference', $externalReference)
            ->where('webhook_status', $webhookStatus)
            ->exists();
    }

    public function findLatestByDonationIdAndReference(int $donationId, string $externalReference, string $webhookStatus): ?PaymentLog
    {
        return PaymentLog::where('money_donation_id', $donationId)
            ->where('external_reference', $externalReference)
            ->where('webhook_status', $webhookStatus)
            ->latest()
            ->first();
    }
}
