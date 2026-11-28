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
        $target = (int) $this->target_quantity;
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
            'progress_percentage' => $target > 0 ? min(100, round(($collected / $target) * 100, 2)) : 0,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
