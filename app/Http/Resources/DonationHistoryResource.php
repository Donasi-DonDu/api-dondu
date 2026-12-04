<?php

namespace App\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DonationHistoryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $type = $this->type ?? 'money';

        return [
            'id' => $this->id,
            'type' => $type,
            'reference_code' => $this->reference_code,
            'campaign_id' => $this->campaign_id,
            'amount' => (float) $this->amount,
            'method' => $this->method,
            'status' => $this->status,
            'paid_at' => $type === 'money' && $this->paid_at
                ? Carbon::parse($this->paid_at)->toISOString()
                : null,
            'campaign' => $this->campaign_id && isset($this->campaign_title) ? [
                'id' => $this->campaign_id,
                'title' => $this->campaign_title,
            ] : $this->whenLoaded('campaign', fn (): ?array => $this->campaign ? [
                'id' => $this->campaign->id,
                'title' => $this->campaign->title,
            ] : null),
            'created_at' => $this->created_at
                ? Carbon::parse($this->created_at)->toISOString()
                : null,
        ];
    }
}
