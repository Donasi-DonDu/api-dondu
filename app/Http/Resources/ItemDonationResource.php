<?php

namespace App\Http\Resources;

use App\Contracts\FileStorageInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ItemDonationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'donation_code' => $this->donation_code,
            'qr_payload' => $this->donation_code,
            'campaign_id' => $this->campaign_id,
            'requirement_id' => $this->requirement_id,
            'item_name' => $this->item_name,
            'unit' => $this->unit,
            'total_quantity' => (int) $this->total_quantity,
            'condition' => $this->condition,
            'metadata' => $this->metadata,
            'expired_at' => $this->expired_at?->toISOString(),
            'notes' => $this->description,
            'status' => $this->status?->value ?? $this->status,
            'campaign' => $this->whenLoaded('campaign', fn (): ?array => $this->campaign ? [
                'id' => $this->campaign->id,
                'title' => $this->campaign->title,
            ] : null),
            'images' => $this->whenLoaded('images', fn () => $this->images->map(fn ($image): array => [
                'id' => $image->id,
                'image_url' => $this->resolveImageUrl($image->image_url),
                'is_primary' => (bool) $image->is_primary,
            ])->values()),
            'allocation' => $this->whenLoaded('allocations', function () {
                $allocation = $this->allocations->first();

                return $allocation ? new ItemDonationLocationResource($allocation) : null;
            }),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }

    private function resolveImageUrl(?string $path): ?string
    {
        if (empty($path) || preg_match('/^https?:\/\//i', $path) === 1) {
            return $path;
        }

        return app(FileStorageInterface::class)->url($path, 'public');
    }
}
