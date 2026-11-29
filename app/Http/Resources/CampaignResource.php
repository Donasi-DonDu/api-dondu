<?php

namespace App\Http\Resources;

use App\Contracts\FileStorageInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CampaignResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'category_id' => $this->category_id,
            'title' => $this->title,
            'description' => $this->description,
            'poster_url' => $this->posterUrl(),
            'purpose' => $this->purpose,
            'beneficiaries' => $this->beneficiaries,
            'fund_usage_plan' => $this->fund_usage_plan,
            'donation_type' => $this->donation_type?->value ?? $this->donation_type,
            'target_amount' => $this->target_amount,
            'collected_amount' => $this->collected_amount,
            'donor_count' => (int) $this->donor_count,
            'start_date' => $this->start_date?->toISOString(),
            'end_date' => $this->end_date?->toISOString(),
            'status' => $this->status?->value ?? $this->status,
            'admin_notes' => $this->admin_notes,
            'reviewed_at' => $this->reviewed_at?->toISOString(),
            'category' => $this->whenLoaded('category', fn () => [
                'id' => $this->category->id,
                'name' => $this->category->name,
                'slug' => $this->category->slug,
                'icon' => $this->category->icon,
            ]),
            'user' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'email' => $this->user->email,
            ]),
            'item_requirements' => CampaignItemRequirementResource::collection($this->whenLoaded('itemRequirements')),
            'dropoff_locations' => LocationResource::collection($this->whenLoaded('locations')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }

    private function posterUrl(): ?string
    {
        if (empty($this->poster_url) || preg_match('/^https?:\/\//i', $this->poster_url) === 1) {
            return $this->poster_url;
        }

        return app(FileStorageInterface::class)->url($this->poster_url, 'public');
    }
}
