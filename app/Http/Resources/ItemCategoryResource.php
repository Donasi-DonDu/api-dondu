<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ItemCategoryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'parent_id' => $this->parent_id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'examples' => $this->examples,
            'type' => $this->type?->value ?? $this->type,
            'unit' => $this->unit,
            'default_unit' => $this->default_unit,
            'min_quantity' => (int) ($this->min_quantity ?? 1),
            'guidelines' => $this->guidelines ?? [],
            'allowed_conditions' => $this->allowed_conditions ?? [],
            'requires_expiry' => (bool) $this->requires_expiry,
            'min_expiry_days' => (int) ($this->min_expiry_days ?? 0),
            'requires_medicine_type' => (bool) $this->requires_medicine_type,
            'icon' => $this->icon,
            'sort_order' => (int) ($this->sort_order ?? 0),
            'is_active' => (bool) ($this->is_active ?? true),
            'parent' => $this->whenLoaded('parent', fn (): ?array => $this->parent ? [
                'id' => $this->parent->id,
                'name' => $this->parent->name,
                'slug' => $this->parent->slug,
            ] : null),
            'children' => $this->whenLoaded('children', fn () => self::collection($this->children)),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
