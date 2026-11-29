<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentLogResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'money_donation_id' => $this->money_donation_id,
            'transaction_code' => $this->moneyDonation?->transaction_code,
            'external_reference' => $this->external_reference,
            'payment_channel' => $this->payment_channel,
            'webhook_status' => $this->webhook_status,
            'raw_payload' => $this->raw_payload,
            'received_at' => $this->received_at?->toISOString(),
        ];
    }
}
