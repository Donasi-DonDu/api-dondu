<?php

namespace App\Repositories\Eloquents;

use App\Enums\ItemDonationStatus;
use App\Models\ItemCategory;
use App\Models\ItemDonation;
use App\Models\ItemImage;
use App\Repositories\Contracts\ItemDonationInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator as ConcretePaginator;

class ItemDonationEloquent implements ItemDonationInterface
{
    private const MAX_PER_PAGE = 50;

    private const EARTH_RADIUS_KM = 6371.0;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function getPublicPaginated(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage, self::MAX_PER_PAGE));
        $status = $filters['status'] ?? ItemDonationStatus::Available->value;

        $publicStatuses = [
            ItemDonationStatus::Available->value,
            ItemDonationStatus::Unavailable->value,
        ];

        $query = ItemDonation::query()
            ->with(['itemCategory', 'images', 'user:id,name,avatar'])
            ->when(
                $status === 'all',
                fn (Builder $q): Builder => $q->whereIn('status', $publicStatuses),
                fn (Builder $q): Builder => $q->where('status', in_array($status, $publicStatuses, true) ? $status : ItemDonationStatus::Available->value)
            )
            ->when($filters['item_category_id'] ?? null, fn (Builder $q, mixed $v): Builder => $q->where('item_category_id', (int) $v))
            ->when($filters['condition'] ?? null, fn (Builder $q, mixed $v): Builder => $q->where('condition', $v))
            ->when($filters['province'] ?? null, fn (Builder $q, string $v): Builder => $q->whereRaw('LOWER(COALESCE(pickup_province, \'\')) LIKE ?', ['%'.mb_strtolower(trim($v)).'%']))
            ->when($filters['city'] ?? null, fn (Builder $q, string $v): Builder => $q->whereRaw('LOWER(COALESCE(pickup_city, \'\')) LIKE ?', ['%'.mb_strtolower(trim($v)).'%']))
            ->when($filters['district'] ?? null, fn (Builder $q, string $v): Builder => $q->whereRaw('LOWER(COALESCE(pickup_district, \'\')) LIKE ?', ['%'.mb_strtolower(trim($v)).'%']))
            ->when($filters['search'] ?? null, function (Builder $q, string $v): Builder {
                $term = '%'.mb_strtolower(trim($v)).'%';

                return $q->where(function (Builder $sub) use ($term): void {
                    $sub->whereRaw('LOWER(title) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(COALESCE(description, \'\')) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(COALESCE(pickup_city, \'\')) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(COALESCE(pickup_district, \'\')) LIKE ?', [$term]);
                });
            });

        if (isset($filters['lat'], $filters['lng'])) {
            $lat = (float) $filters['lat'];
            $lng = (float) $filters['lng'];
            $radiusKm = (int) ($filters['radius_km'] ?? 25);
            $sort = (string) ($filters['sort'] ?? 'nearest');

            if ($query->getConnection()->getDriverName() === 'sqlite') {
                return $this->paginateWithRadiusFallback(
                    $query,
                    $lat,
                    $lng,
                    $radiusKm,
                    $sort,
                    $perPage,
                    max(1, (int) ($filters['page'] ?? request()->integer('page', 1)))
                );
            }

            $query->radius($lat, $lng, $radiusKm);

            if ($sort === 'latest') {
                $query->reorder()->latest()->orderByDesc('id');
            } else {
                $query->orderByDesc('id');
            }

            return $query->paginate($perPage);
        }

        return $query->latest()->orderByDesc('id')->paginate($perPage);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function getByUserIdPaginated(int $userId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage, self::MAX_PER_PAGE));

        return ItemDonation::query()
            ->with(['itemCategory', 'images', 'user:id,name,avatar'])
            ->where('user_id', $userId)
            ->when(
                isset($filters['status']) && $filters['status'] !== 'all',
                fn (Builder $q): Builder => $q->where('status', $filters['status'])
            )
            ->latest()
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function findById(int $id): ?ItemDonation
    {
        return ItemDonation::query()->find($id);
    }

    public function findByIdForUpdate(int $id): ?ItemDonation
    {
        return ItemDonation::query()->where('id', $id)->lockForUpdate()->first();
    }

    public function findByIdWithRelations(int $id): ?ItemDonation
    {
        return ItemDonation::query()
            ->with(['itemCategory', 'images', 'user:id,name,avatar'])
            ->find($id);
    }

    public function findCategoryById(int $id): ?ItemCategory
    {
        return ItemCategory::query()->find($id);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<string>  $imagePaths
     */
    public function create(array $data, array $imagePaths = []): ItemDonation
    {
        $donation = ItemDonation::create($data);

        $this->syncImages($donation, $imagePaths);

        return $donation->load(['itemCategory', 'images', 'user:id,name,avatar']);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<string>|null  $imagePaths
     */
    public function update(ItemDonation $itemDonation, array $data, ?array $imagePaths = null): ItemDonation
    {
        $itemDonation->update($data);

        if ($imagePaths !== null) {
            ItemImage::query()->where('item_donation_id', $itemDonation->id)->delete();
            $this->syncImages($itemDonation, $imagePaths);
        }

        return $itemDonation->refresh()->load(['itemCategory', 'images', 'user:id,name,avatar']);
    }

    public function updateStatus(ItemDonation $itemDonation, string $status): ItemDonation
    {
        $itemDonation->update(['status' => $status]);

        return $itemDonation->refresh()->load(['itemCategory', 'images', 'user:id,name,avatar']);
    }

    public function delete(ItemDonation $itemDonation): bool
    {
        return (bool) $itemDonation->delete();
    }

    /**
     * @param  list<string>  $imagePaths
     */
    private function syncImages(ItemDonation $donation, array $imagePaths): void
    {
        foreach (array_values($imagePaths) as $index => $path) {
            ItemImage::create([
                'item_donation_id' => $donation->id,
                'image_path' => $path,
                'is_primary' => $index === 0,
                'sort_order' => $index,
            ]);
        }
    }

    /**
     * Apply SQL bounding-box pre-filter and exact Haversine filtering in PHP
     * for cross-database compatibility across PostgreSQL, MySQL, and SQLite.
     */
    private function paginateWithRadiusFallback(
        Builder $query,
        float $lat,
        float $lng,
        int $radiusKm,
        string $sort,
        int $perPage,
        int $page
    ): LengthAwarePaginator {
        $latDelta = $radiusKm / 111.0;
        $lngDelta = $radiusKm / (111.0 * max(0.01, cos(deg2rad($lat))));

        $candidates = $query
            ->whereNotNull('pickup_latitude')
            ->whereNotNull('pickup_longitude')
            ->whereBetween('pickup_latitude', [$lat - $latDelta, $lat + $latDelta])
            ->whereBetween('pickup_longitude', [$lng - $lngDelta, $lng + $lngDelta])
            ->latest()
            ->orderByDesc('id')
            ->get();

        $filtered = $candidates
            ->map(function (ItemDonation $item) use ($lat, $lng): ItemDonation {
                $item->setAttribute(
                    'distance_km',
                    round($this->haversineDistance($lat, $lng, (float) $item->pickup_latitude, (float) $item->pickup_longitude), 1)
                );

                return $item;
            })
            ->filter(fn (ItemDonation $item): bool => (float) $item->getAttribute('distance_km') <= $radiusKm);

        if ($sort !== 'latest') {
            $filtered = $filtered->sortBy('distance_km');
        }

        $filtered = $filtered->values();

        $total = $filtered->count();
        $items = $filtered->forPage($page, $perPage)->values();

        return new ConcretePaginator(
            $items,
            $total,
            $perPage,
            $page,
            ['path' => ConcretePaginator::resolveCurrentPath()]
        );
    }

    private function haversineDistance(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * self::EARTH_RADIUS_KM * asin(min(1.0, sqrt($a)));
    }
}
