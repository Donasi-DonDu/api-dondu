<?php

namespace App\Http\Resources;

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
            'campaign_id' => $this->campaign_id,
            'item_category_id' => $this->item_category_id,
            'item_name' => $this->item_name,
            'total_quantity' => $this->total_quantity,
            'unit' => $this->unit,
            'specifications' => $this->specifications,
            'condition' => $this->condition,
            'rejected_condition' => $this->rejected_condition,
            'description' => $this->description,
            'expired_at' => $this->expired_at?->toISOString(),
            'status' => $this->status,
            'item_category' => $this->whenLoaded('itemCategory', fn () => $this->itemCategory ? [
                'id' => $this->itemCategory->id,
                'name' => $this->itemCategory->name,
                'type' => $this->itemCategory->type,
                'icon' => $this->itemCategory->icon,
            ] : null),
            'allocations' => ItemDonationLocationResource::collection($this->whenLoaded('itemDonationLocations')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
