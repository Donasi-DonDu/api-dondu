<?php

namespace App\Http\Resources;

use App\Models\ItemCategory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ItemDonationFilterResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'categories' => $this->resource['categories']->map(static fn (ItemCategory $category): array => [
                'id' => $category->id,
                'parent_id' => $category->parent_id,
                'name' => $category->name,
                'slug' => $category->slug,
                'icon' => $category->icon,
                'type' => $category->type?->value ?? $category->type,
                'default_unit' => $category->default_unit,
                'min_quantity' => (int) ($category->min_quantity ?? 1),
                'allowed_conditions' => $category->allowed_conditions ?? [],
                'requires_expiry' => (bool) $category->requires_expiry,
                'min_expiry_days' => (int) ($category->min_expiry_days ?? 0),
                'requires_medicine_type' => (bool) $category->requires_medicine_type,
                'sort_order' => (int) ($category->sort_order ?? 0),
                'is_active' => (bool) ($category->is_active ?? true),
                'available_items_count' => (int) ($category->getAttribute('available_items_count') ?? 0),
            ])->values(),
            'conditions' => $this->resource['conditions'],
            'locations' => $this->resource['locations'],
            'posted_within_options' => $this->resource['posted_within_options'],
            'sort_options' => $this->resource['sort_options'],
            'radius_options_km' => $this->resource['radius_options_km'],
            'total_available_items' => (int) $this->resource['total_available_items'],
        ];
    }
}
