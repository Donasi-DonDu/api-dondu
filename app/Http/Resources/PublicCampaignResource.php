<?php

namespace App\Http\Resources;

use App\Contracts\FileStorageInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PublicCampaignResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $isDetail = $this->resource->relationLoaded('itemRequirements') || $this->resource->relationLoaded('locations');

        $data = [
            'id' => $this->id,
            'poster_url' => $this->posterUrl(),
            'title' => $this->title,
            'description' => $this->description,
            'category' => $this->whenLoaded('category', fn (): array => [
                'id' => $this->category->id,
                'name' => $this->category->name,
                'slug' => $this->category->slug,
                'icon' => $this->category->icon,
            ]),
            'donation_type' => $this->donation_type?->value ?? $this->donation_type,
            'target_amount' => $this->target_amount,
            'collected_amount' => $this->collected_amount,
            'progress_percentage' => $this->progressPercentage(),
            'donor_count' => (int) ($this->donor_count ?? 0),
            'start_date' => $this->start_date?->toISOString(),
            'end_date' => $this->end_date?->toISOString(),
            'days_remaining' => $this->daysRemaining(),
            'is_bookmarked' => (bool) ($this->is_bookmarked ?? false),
            'fundraiser' => $this->whenLoaded('user', function () use ($isDetail): array {
                $fundraiser = [
                    'id' => $this->user->id,
                    'name' => $this->user->name,
                    'verified' => $this->user->isFundraiser(),
                ];

                if ($isDetail) {
                    $fundraiser['phone'] = $this->user->phone;
                    $fundraiser['campaigns_count'] = (int) ($this->user->campaigns_count ?? 0);
                }

                return $fundraiser;
            }),
        ];

        if ($isDetail) {
            $data['purpose'] = $this->purpose;
            $data['beneficiaries'] = $this->beneficiaries;
            $data['fund_usage_plan'] = $this->fund_usage_plan;
            $data['item_requirements'] = $this->whenLoaded('itemRequirements', fn () => $this->itemRequirements->map(fn ($requirement): array => [
                'id' => $requirement->id,
                'item_category_id' => $requirement->item_category_id,
                'item_name' => $requirement->item_name,
                'specification' => $requirement->specification,
                'accepted_conditions' => $requirement->accepted_conditions,
                'unit' => $requirement->unit,
                'target_quantity' => $requirement->target_quantity !== null ? (int) $requirement->target_quantity : null,
                'collected_quantity' => (int) $requirement->collected_quantity,
                'progress_percentage' => $requirement->target_quantity !== null && $requirement->target_quantity > 0
                    ? min(100, round(($requirement->collected_quantity / $requirement->target_quantity) * 100, 2))
                    : 0,
                'item_category' => $requirement->relationLoaded('itemCategory') && $requirement->itemCategory ? [
                    'id' => $requirement->itemCategory->id,
                    'name' => $requirement->itemCategory->name,
                    'slug' => $requirement->itemCategory->slug,
                    'description' => $requirement->itemCategory->description,
                    'examples' => $requirement->itemCategory->examples,
                    'type' => $requirement->itemCategory->type?->value ?? $requirement->itemCategory->type,
                    'default_unit' => $requirement->itemCategory->default_unit,
                    'min_quantity' => (int) ($requirement->itemCategory->min_quantity ?? 1),
                    'guidelines' => $requirement->itemCategory->guidelines ?? [],
                    'allowed_conditions' => $requirement->itemCategory->allowed_conditions ?? [],
                    'requires_expiry' => (bool) $requirement->itemCategory->requires_expiry,
                    'min_expiry_days' => (int) ($requirement->itemCategory->min_expiry_days ?? 0),
                    'requires_medicine_type' => (bool) $requirement->itemCategory->requires_medicine_type,
                    'icon' => $requirement->itemCategory->icon,
                ] : null,
            ])->values());
            $data['dropoff_locations'] = $this->whenLoaded('locations', fn () => $this->locations->map(fn ($location): array => [
                'id' => $location->id,
                'name' => $location->name,
                'address' => $location->address,
                'city' => $location->city,
                'latitude' => $location->latitude,
                'longitude' => $location->longitude,
                'pic_name' => $location->pic_name,
                'pic_phone' => $location->pic_phone,
                'operational_hours' => $location->operational_hours,
            ])->values());
            $data['comments_count'] = (int) ($this->comments_count ?? 0);
            $data['comments'] = $this->whenLoaded('comments', fn () => CampaignCommentResource::collection($this->comments));

            if ($this->resource->relationLoaded('itemDonations') || $this->resource->relationLoaded('moneyDonations')) {
                $itemFeed = $this->resource->relationLoaded('itemDonations')
                    ? $this->itemDonations->map(function ($donation): array {
                        $allocation = $donation->donationLocations->first();

                        return [
                            'type' => 'item',
                            'donor_name' => $donation->user?->name,
                            'quantity' => (int) ($allocation?->allocated_quantity ?? $donation->total_quantity),
                            'unit' => $donation->unit,
                            'item_name' => $donation->item_name,
                            'location_name' => $allocation?->location?->name,
                            'received_at' => ($allocation?->received_at ?? $donation->created_at)?->toISOString(),
                        ];
                    })
                    : collect();

                $moneyFeed = $this->resource->relationLoaded('moneyDonations')
                    ? $this->moneyDonations->map(fn ($donation): array => [
                        'type' => 'money',
                        'donor_name' => $donation->is_anonymous ? 'Hamba Allah' : ($donation->donor_name ?? $donation->user?->name),
                        'amount' => (float) $donation->amount,
                        'message' => $donation->message,
                        'received_at' => ($donation->paid_at ?? $donation->created_at)?->toISOString(),
                    ])
                    : collect();

                $data['recent_donations'] = $itemFeed
                    ->concat($moneyFeed)
                    ->sortByDesc('received_at')
                    ->take(10)
                    ->values();
            }

            $data['disbursements'] = $this->whenLoaded('withdrawals', fn () => WithdrawalResource::collection($this->withdrawals));
            $data['usage_reports'] = $this->whenLoaded('usageReports', fn () => UsageReportResource::collection($this->usageReports));
        }

        return $data;
    }

    private function progressPercentage(): float
    {
        $target = (float) $this->target_amount;
        $collected = (float) $this->collected_amount;

        if ($target <= 0) {
            return 0.0;
        }

        return min(100.0, round(($collected / $target) * 100, 2));
    }

    private function daysRemaining(): int
    {
        if (! $this->end_date) {
            return 0;
        }

        return (int) max(0, now()->startOfDay()->diffInDays($this->end_date->startOfDay(), false));
    }

    private function posterUrl(): ?string
    {
        if (empty($this->poster_url) || preg_match('/^https?:\/\//i', $this->poster_url) === 1) {
            return $this->poster_url;
        }

        return app(FileStorageInterface::class)->url($this->poster_url, 'public');
    }
}
