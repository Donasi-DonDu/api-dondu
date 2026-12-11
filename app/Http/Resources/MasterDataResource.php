<?php

namespace App\Http\Resources;

use App\Enums\MedicineType;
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
                'slug' => $category->slug,
                'description' => $category->description,
                'examples' => $category->examples,
                'type' => $category->type?->value ?? $category->type,
                'unit' => $category->unit,
                'default_unit' => $category->default_unit,
                'min_quantity' => (int) ($category->min_quantity ?? 1),
                'guidelines' => $category->guidelines ?? [],
                'allowed_conditions' => $category->allowed_conditions ?? [],
                'requires_expiry' => (bool) $category->requires_expiry,
                'min_expiry_days' => (int) ($category->min_expiry_days ?? 0),
                'requires_medicine_type' => (bool) $category->requires_medicine_type,
                'icon' => $category->icon,
            ])->values(),
            'medicine_types' => collect(MedicineType::cases())->map(fn (MedicineType $type): array => [
                'value' => $type->value,
                'label' => $type->label(),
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
