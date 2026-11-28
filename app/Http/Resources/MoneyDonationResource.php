<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MoneyDonationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $amount = (float) $this->amount;

        return [
            'id' => $this->id,
            'transaction_code' => $this->transaction_code,
            'campaign_id' => $this->campaign_id,
            'amount' => $amount,
            'service_fee' => 0,
            'total_amount' => $amount,
            'payment_method' => $this->payment_method,
            'payment_status' => $this->payment_status,
            'payment_code' => $this->payment_code,
            'payment_url' => $this->payment_url,
            'is_anonymous' => (bool) $this->is_anonymous,
            'message' => $this->message,
            'paid_at' => $this->paid_at?->toISOString(),
            'expired_at' => $this->expired_at?->toISOString(),
            'campaign' => $this->whenLoaded('campaign', fn (): ?array => $this->campaign ? [
                'id' => $this->campaign->id,
                'title' => $this->campaign->title,
            ] : null),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
