<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ItemDonationLocationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'item_donation_id' => $this->item_donation_id,
            'location_id' => $this->location_id,
            'allocated_quantity' => $this->allocated_quantity,
            'dropoff_schedule' => $this->dropoff_schedule?->toISOString(),
            'status' => $this->status,
            'received_at' => $this->received_at?->toISOString(),
            'item' => $this->whenLoaded('itemDonation', fn () => [
                'id' => $this->itemDonation->id,
                'item_name' => $this->itemDonation->item_name,
                'total_quantity' => $this->itemDonation->total_quantity,
                'unit' => $this->itemDonation->unit,
                'specifications' => $this->itemDonation->specifications,
                'condition' => $this->itemDonation->condition,
                'rejected_condition' => $this->itemDonation->rejected_condition,
            ]),
            'location' => $this->whenLoaded('location', fn () => [
                'id' => $this->location->id,
                'name' => $this->location->name,
                'address' => $this->location->address,
                'city' => $this->location->city,
                'latitude' => $this->location->latitude,
                'longitude' => $this->location->longitude,
                'operational_hours' => $this->location->operational_hours,
                'pic_name' => $this->location->pic_name,
                'pic_phone' => $this->location->pic_phone,
                'is_active' => $this->location->is_active,
            ]),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
