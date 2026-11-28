<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MasterDataResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'campaign_categories' => $this->resource['campaign_categories']->map(fn ($category): array => [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'icon' => $category->icon,
            ])->values(),
            'item_categories' => $this->resource['item_categories']->map(fn ($category): array => [
                'id' => $category->id,
                'name' => $category->name,
                'type' => $category->type?->value ?? $category->type,
                'unit' => $category->unit,
                'icon' => $category->icon,
            ])->values(),
            'locations' => $this->resource['locations']->map(fn ($location): array => [
                'id' => $location->id,
                'name' => $location->name,
                'address' => $location->address,
                'city' => $location->city,
                'latitude' => $location->latitude,
                'longitude' => $location->longitude,
                'pic_name' => $location->pic_name,
                'pic_phone' => $location->pic_phone,
                'operational_hours' => $location->operational_hours,
                'is_active' => (bool) $location->is_active,
            ])->values(),
            'cities' => $this->resource['cities']->values(),
        ];
    }
}
