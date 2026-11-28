<?php

namespace App\Http\Resources;

use App\Contracts\FileStorageInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UsageReportResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'campaign_id' => $this->campaign_id,
            'withdrawal_id' => $this->withdrawal_id,
            'report_type' => $this->report_type?->value ?? $this->report_type,
            'title' => $this->title,
            'description' => $this->description,
            'amount_used' => $this->amount_used !== null ? (float) $this->amount_used : null,
            'items_distributed' => $this->items_distributed !== null ? (int) $this->items_distributed : null,
            'receipt_image_url' => $this->resolveUrl($this->receipt_image_url),
            'reported_at' => $this->reported_at?->toISOString(),
            'campaign' => $this->whenLoaded('campaign', fn (): ?array => $this->campaign ? [
                'id' => $this->campaign->id,
                'title' => $this->campaign->title,
                'fundraiser' => $this->campaign->relationLoaded('user') && $this->campaign->user ? [
                    'id' => $this->campaign->user->id,
                    'name' => $this->campaign->user->name,
                ] : null,
            ] : null),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }

    private function resolveUrl(?string $path): ?string
    {
        if (empty($path) || preg_match('/^https?:\/\//i', $path) === 1) {
            return $path;
        }

        return app(FileStorageInterface::class)->url($path, 'public');
    }
}
