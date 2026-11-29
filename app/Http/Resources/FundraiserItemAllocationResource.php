<?php

namespace App\Http\Resources;

use App\Contracts\FileStorageInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FundraiserItemAllocationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $donation = $this->itemDonation;

        return [
            'allocation_id' => $this->id,
            'item_donation_id' => $this->item_donation_id,
            'donation_code' => $donation?->donation_code,
            'donor_name' => $donation?->user?->name,
            'item_name' => $donation?->item_name,
            'allocated_quantity' => (int) $this->allocated_quantity,
            'unit' => $donation?->unit,
            'condition' => $donation?->condition,
            'location_id' => $this->location_id,
            'location_name' => $this->location?->name,
            'dropoff_schedule' => $this->dropoff_schedule?->toISOString(),
            'status' => $this->status?->value ?? $this->status,
            'received_at' => $this->received_at?->toISOString(),
            'received_by' => $this->received_by,
            'images' => $donation && $donation->relationLoaded('images')
                ? $donation->images->map(fn ($image): array => [
                    'id' => $image->id,
                    'image_url' => $this->resolveImageUrl($image->image_url),
                    'is_primary' => (bool) $image->is_primary,
                ])->values()
                : [],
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
