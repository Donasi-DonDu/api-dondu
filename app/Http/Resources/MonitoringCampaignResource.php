<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MonitoringCampaignResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'status' => $this->status?->value ?? $this->status,
            'donation_type' => $this->donation_type?->value ?? $this->donation_type,
            'target_amount' => (float) $this->target_amount,
            'collected_amount' => (float) $this->collected_amount,
            'disbursed_amount' => (float) ($this->disbursed_amount ?? 0),
            'usage_reports_count' => (int) ($this->usage_reports_count ?? 0),
            'fundraiser' => $this->user ? [
                'id' => $this->user->id,
                'name' => $this->user->name,
            ] : null,
        ];
    }
}
