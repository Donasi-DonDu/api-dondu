<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CampaignItemRequirementResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $target = $this->target_quantity !== null ? (int) $this->target_quantity : null;
        $collected = (int) $this->collected_quantity;

        return [
            'id' => $this->id,
            'campaign_id' => $this->campaign_id,
            'item_category_id' => $this->item_category_id,
            'item_name' => $this->item_name,
            'specification' => $this->specification,
            'accepted_conditions' => $this->accepted_conditions,
            'unit' => $this->unit,
            'target_quantity' => $target,
            'collected_quantity' => $collected,
            'progress_percentage' => $target !== null && $target > 0 ? min(100, round(($collected / $target) * 100, 2)) : 0,
            'item_category' => $this->whenLoaded('itemCategory', fn (): ?array => $this->itemCategory ? [
                'id' => $this->itemCategory->id,
                'name' => $this->itemCategory->name,
                'slug' => $this->itemCategory->slug,
                'description' => $this->itemCategory->description,
                'examples' => $this->itemCategory->examples,
                'type' => $this->itemCategory->type?->value ?? $this->itemCategory->type,
                'default_unit' => $this->itemCategory->default_unit,
                'min_quantity' => (int) ($this->itemCategory->min_quantity ?? 1),
                'guidelines' => $this->itemCategory->guidelines ?? [],
                'allowed_conditions' => $this->itemCategory->allowed_conditions ?? [],
                'requires_expiry' => (bool) $this->itemCategory->requires_expiry,
                'min_expiry_days' => (int) ($this->itemCategory->min_expiry_days ?? 0),
                'requires_medicine_type' => (bool) $this->itemCategory->requires_medicine_type,
                'icon' => $this->itemCategory->icon,
            ] : null),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
