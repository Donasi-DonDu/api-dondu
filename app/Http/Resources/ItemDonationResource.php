<?php

namespace App\Http\Resources;

use App\Contracts\FileStorageInterface;
use App\Enums\ItemAvailabilityType;
use App\Enums\ItemDonationStatus;
use App\Enums\ItemMeetupPreference;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ItemDonationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $statusValue = $this->status instanceof ItemDonationStatus
            ? $this->status->value
            : (string) $this->status;

        $statusEnum = ItemDonationStatus::tryFrom($statusValue);

        $availabilityValue = $this->availability_type instanceof ItemAvailabilityType
            ? $this->availability_type->value
            : (string) ($this->availability_type ?? ItemAvailabilityType::InStock->value);

        $availabilityEnum = ItemAvailabilityType::tryFrom($availabilityValue);

        $locationLabel = implode(', ', array_filter([
            $this->pickup_district,
            $this->pickup_city,
            $this->pickup_province,
        ], fn (?string $part): bool => is_string($part) && trim($part) !== ''));

        $rawDistance = $this->resource->getAttribute('distance_km') ?? $this->resource->getAttribute('distance');

        $viewer = $request->user('sanctum') ?? $request->user();
        $canViewPrivateFields = $viewer !== null
            && ($viewer->id === $this->user_id || $viewer->isAdmin());

        $rawMeetups = is_array($this->meetup_preferences) ? $this->meetup_preferences : [];
        $meetupDetails = array_values(array_map(function (mixed $pref): array {
            $val = (string) $pref;
            $enum = ItemMeetupPreference::tryFrom($val);

            return [
                'value' => $val,
                'label' => $enum?->label() ?? $val,
            ];
        }, $rawMeetups));

        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'tags' => is_array($this->tags) ? array_values($this->tags) : [],
            'sku' => $this->when($canViewPrivateFields, $this->sku),
            'condition' => $this->condition?->value ?? $this->condition,
            'availability_type' => $availabilityValue,
            'availability_label' => $availabilityEnum?->label() ?? $availabilityValue,
            'quantity' => (int) ($this->quantity ?? 1),
            'unit' => $this->unit,
            'status' => $statusValue,
            'status_label' => $statusEnum?->label() ?? $statusValue,
            'pickup_province' => $this->pickup_province,
            'pickup_city' => $this->pickup_city,
            'pickup_district' => $this->pickup_district,
            'location' => [
                'province' => $this->pickup_province,
                'city' => $this->pickup_city,
                'district' => $this->pickup_district,
                'label' => $locationLabel,
                'approximate_latitude' => $this->pickup_latitude !== null ? round((float) $this->pickup_latitude, 2) : null,
                'approximate_longitude' => $this->pickup_longitude !== null ? round((float) $this->pickup_longitude, 2) : null,
                'radius_km' => (int) ($this->pickup_radius_km ?? 3),
                'is_approximate' => true,
            ],
            'meetup_preferences' => array_values(array_map(fn (mixed $pref): string => (string) $pref, $rawMeetups)),
            'meetup_preference_details' => $meetupDetails,
            'distance_km' => $this->when($rawDistance !== null, fn (): float => round((float) $rawDistance, 1)),
            'expired_at' => $this->expired_at?->toDateString(),
            'metadata' => $this->metadata,
            'moderation' => $this->when($canViewPrivateFields, fn (): array => [
                'rejection_reason' => $this->rejection_reason,
                'reviewed_by' => $this->reviewed_by,
                'reviewed_at' => $this->reviewed_at?->toISOString(),
            ]),
            'category' => $this->whenLoaded('itemCategory', fn (): ?array => $this->itemCategory ? [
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
            'images' => $this->whenLoaded('images', fn () => $this->images->map(fn ($image): array => [
                'id' => $image->id,
                'image_path' => $image->image_path,
                'image_url' => $this->resolvePublicUrl($image->image_path),
                'is_primary' => (bool) $image->is_primary,
                'sort_order' => (int) $image->sort_order,
            ])->values()),
            'donor' => $this->whenLoaded('user', fn (): ?array => $this->user ? [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'avatar' => $this->resolvePublicUrl($this->user->avatar),
            ] : null),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }

    private function resolvePublicUrl(?string $path): ?string
    {
        if (empty($path) || preg_match('/^https?:\/\//i', $path) === 1) {
            return $path;
        }

        return app(FileStorageInterface::class)->url($path, 'public');
    }
}
