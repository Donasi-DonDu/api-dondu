<?php

namespace App\Repositories\Eloquents;

use App\Enums\ItemCondition;
use App\Enums\ItemDonationStatus;
use App\Models\ItemCategory;
use App\Models\ItemDonation;
use App\Models\ItemImage;
use App\Repositories\Contracts\ItemDonationInterface;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator as ConcretePaginator;

class ItemDonationEloquent implements ItemDonationInterface
{
    private const MAX_PER_PAGE = 50;

    private const EARTH_RADIUS_KM = 6371.0;

    public function getPublicPaginated(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage, self::MAX_PER_PAGE));
        $status = $filters['status'] ?? ItemDonationStatus::Available->value;
        $postedSince = isset($filters['posted_within'])
            ? $this->resolvePostedSince((string) $filters['posted_within'])
            : null;

        $publicStatuses = [
            ItemDonationStatus::Available->value,
            ItemDonationStatus::Unavailable->value,
        ];

        $query = ItemDonation::query()
            ->with(['itemCategory', 'images', 'user:id,name,avatar']);

        $userId = auth('sanctum')->id();
        if ($userId !== null) {
            $query->withExists([
                'bookmarks as is_bookmarked' => fn (Builder $bookmarks): Builder => $bookmarks->where('user_id', $userId),
            ]);
        }

        $query
            ->when(
                $status === 'all',
                fn (Builder $q): Builder => $q->whereIn('status', $publicStatuses),
                fn (Builder $q): Builder => $q->where('status', in_array($status, $publicStatuses, true) ? $status : ItemDonationStatus::Available->value)
            )
            ->when($filters['item_category_id'] ?? null, fn (Builder $q, mixed $v): Builder => $q->where('item_category_id', (int) $v))
            ->when($filters['category_slug'] ?? null, fn (Builder $q, string $slug): Builder => $q->whereHas(
                'itemCategory',
                fn (Builder $cat): Builder => $cat->where('slug', $slug)
            ))
            ->when(! empty($filters['category_ids']), fn (Builder $q): Builder => $q->whereIn(
                'item_category_id',
                array_map('intval', $filters['category_ids'])
            ))
            ->when($filters['category_type'] ?? null, fn (Builder $q, string $type): Builder => $q->whereHas(
                'itemCategory',
                fn (Builder $cat): Builder => $cat->where('type', $type)
            ))
            ->when($filters['condition'] ?? null, fn (Builder $q, mixed $v): Builder => $q->where('condition', $v))
            ->when(! empty($filters['conditions']), fn (Builder $q): Builder => $q->whereIn('condition', $filters['conditions']))
            ->when($filters['min_quantity'] ?? null, fn (Builder $q, mixed $v): Builder => $q->where('quantity', '>=', (int) $v))
            ->when($filters['max_quantity'] ?? null, fn (Builder $q, mixed $v): Builder => $q->where('quantity', '<=', (int) $v))
            ->when($postedSince !== null, fn (Builder $q): Builder => $q->where('created_at', '>=', $postedSince))
            ->when($filters['province'] ?? null, fn (Builder $q, string $v): Builder => $q->whereRaw('LOWER(COALESCE(pickup_province, \'\')) LIKE ?', ['%'.mb_strtolower(trim($v)).'%']))
            ->when($filters['city'] ?? null, fn (Builder $q, string $v): Builder => $q->whereRaw('LOWER(COALESCE(pickup_city, \'\')) LIKE ?', ['%'.mb_strtolower(trim($v)).'%']))
            ->when($filters['district'] ?? null, fn (Builder $q, string $v): Builder => $q->whereRaw('LOWER(COALESCE(pickup_district, \'\')) LIKE ?', ['%'.mb_strtolower(trim($v)).'%']))
            ->when($filters['search'] ?? null, function (Builder $q, string $v): Builder {
                $term = '%'.mb_strtolower(trim($v)).'%';

                return $q->where(function (Builder $sub) use ($term): void {
                    $sub->whereRaw('LOWER(title) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(COALESCE(description, \'\')) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(COALESCE(pickup_city, \'\')) LIKE ?', [$term])
                        ->orWhereRaw('LOWER(COALESCE(pickup_district, \'\')) LIKE ?', [$term])
                        ->orWhereHas('itemCategory', fn (Builder $cat): Builder => $cat->whereRaw('LOWER(name) LIKE ?', [$term]));
                });
            });

        $sort = isset($filters['sort']) ? (string) $filters['sort'] : null;

        if (isset($filters['lat'], $filters['lng'])) {
            $lat = (float) $filters['lat'];
            $lng = (float) $filters['lng'];
            $radiusKm = (int) ($filters['radius_km'] ?? 25);
            $radiusSort = $sort ?? 'nearest';

            if ($query->getConnection()->getDriverName() === 'sqlite') {
                return $this->paginateWithRadiusFallback(
                    $query,
                    $lat,
                    $lng,
                    $radiusKm,
                    $radiusSort,
                    $perPage,
                    max(1, (int) ($filters['page'] ?? request()->integer('page', 1)))
                );
            }

            $query->radius($lat, $lng, $radiusKm);

            if ($radiusSort !== 'nearest') {
                $this->applySort($query->reorder(), $radiusSort);
            } else {
                $query->orderByDesc('id');
            }

            return $query->paginate($perPage);
        }

        return $this->applySort($query, $sort)->paginate($perPage);
    }

    public function getFilterMetadata(): array
    {
        $availableStatus = ItemDonationStatus::Available->value;

        $categories = ItemCategory::query()
            ->where('is_active', true)
            ->withCount([
                'itemDonations as available_items_count' => static fn (Builder $query): Builder => $query->where('status', $availableStatus),
            ])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $conditionRows = ItemDonation::query()
            ->select('condition')
            ->selectRaw('COUNT(*) as total')
            ->where('status', $availableStatus)
            ->groupBy('condition')
            ->get();

        $conditionCounts = [];
        foreach ($conditionRows as $row) {
            $key = $row->condition instanceof ItemCondition
                ? $row->condition->value
                : (string) $row->condition;
            $conditionCounts[$key] = (int) $row->getAttribute('total');
        }

        $provinces = ItemDonation::query()
            ->select('pickup_province')
            ->selectRaw('COUNT(*) as total')
            ->where('status', $availableStatus)
            ->whereNotNull('pickup_province')
            ->where('pickup_province', '!=', '')
            ->groupBy('pickup_province')
            ->orderBy('pickup_province')
            ->get()
            ->map(static fn (ItemDonation $row): array => [
                'name' => (string) $row->pickup_province,
                'available_items_count' => (int) $row->getAttribute('total'),
            ])
            ->values()
            ->all();

        $cities = ItemDonation::query()
            ->select('pickup_city', 'pickup_province')
            ->selectRaw('COUNT(*) as total')
            ->where('status', $availableStatus)
            ->whereNotNull('pickup_city')
            ->where('pickup_city', '!=', '')
            ->groupBy('pickup_city', 'pickup_province')
            ->orderBy('pickup_city')
            ->get()
            ->map(static fn (ItemDonation $row): array => [
                'name' => (string) $row->pickup_city,
                'province' => $row->pickup_province,
                'available_items_count' => (int) $row->getAttribute('total'),
            ])
            ->values()
            ->all();

        $totalAvailableItems = ItemDonation::query()
            ->where('status', $availableStatus)
            ->count();

        return [
            'categories' => $categories,
            'condition_counts' => $conditionCounts,
            'provinces' => $provinces,
            'cities' => $cities,
            'total_available_items' => $totalAvailableItems,
        ];
    }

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
        $query = ItemDonation::query()->with(['itemCategory', 'images', 'user:id,name,avatar']);
        $userId = auth('sanctum')->id();

        if ($userId !== null) {
            $query->withExists([
                'bookmarks as is_bookmarked' => fn (Builder $bookmarks): Builder => $bookmarks->where('user_id', $userId),
            ]);
        }

        return $query->find($id);
    }

    public function findCategoryById(int $id): ?ItemCategory
    {
        return ItemCategory::query()->find($id);
    }

    public function create(array $data, array $imagePaths = []): ItemDonation
    {
        $donation = ItemDonation::create($data);

        $this->syncImages($donation, $imagePaths);

        return $donation->load(['itemCategory', 'images', 'user:id,name,avatar']);
    }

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

    public function deactivateAvailableByUserId(int $userId): int
    {
        return ItemDonation::query()
            ->where('user_id', $userId)
            ->where('status', ItemDonationStatus::Available->value)
            ->update(['status' => ItemDonationStatus::Unavailable->value]);
    }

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

    private function resolvePostedSince(string $window): ?Carbon
    {
        return match ($window) {
            '24h' => now()->subHours(24),
            '7d' => now()->subDays(7),
            '30d' => now()->subDays(30),
            default => null,
        };
    }

    private function applySort(Builder $query, ?string $sort): Builder
    {
        return match ($sort) {
            'oldest' => $query->oldest()->orderBy('id'),
            'quantity_desc' => $query->orderByDesc('quantity')->orderByDesc('id'),
            'quantity_asc' => $query->orderBy('quantity')->orderBy('id'),
            default => $query->latest()->orderByDesc('id'),
        };
    }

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

        $candidateQuery = clone $query;
        $candidates = $candidateQuery
            ->without(['itemCategory', 'images', 'user'])
            ->select([
                'item_donations.id',
                'item_donations.created_at',
                'item_donations.quantity',
                'item_donations.pickup_latitude',
                'item_donations.pickup_longitude',
            ])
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
                    $this->haversineDistance($lat, $lng, (float) $item->pickup_latitude, (float) $item->pickup_longitude)
                );

                return $item;
            })
            ->filter(fn (ItemDonation $item): bool => (float) $item->getAttribute('distance_km') < $radiusKm);

        $sorted = match ($sort) {
            'latest' => $filtered->sortByDesc(static fn (ItemDonation $item): array => [
                $item->created_at?->getTimestamp() ?? 0,
                $item->id,
            ]),
            'oldest' => $filtered->sortBy(static fn (ItemDonation $item): array => [
                $item->created_at?->getTimestamp() ?? 0,
                $item->id,
            ]),
            'quantity_desc' => $filtered->sortByDesc(static fn (ItemDonation $item): array => [
                (int) $item->quantity,
                $item->id,
            ]),
            'quantity_asc' => $filtered->sortBy(static fn (ItemDonation $item): array => [
                (int) $item->quantity,
                $item->id,
            ]),
            default => $filtered->sortBy(static fn (ItemDonation $item): array => [
                (float) $item->getAttribute('distance_km'),
                -$item->id,
            ]),
        };

        $sorted->each(static function (ItemDonation $item): void {
            $item->setAttribute('distance_km', round((float) $item->getAttribute('distance_km'), 1));
        });

        $sorted = $sorted->values();

        $total = $sorted->count();
        $pageCandidates = $sorted->forPage($page, $perPage)->values();
        $pageIds = $pageCandidates->pluck('id')->all();
        $pageItems = $query
            ->whereIn('item_donations.id', $pageIds)
            ->get()
            ->keyBy('id');
        $items = collect($pageIds)
            ->map(function (int $id) use ($pageItems, $pageCandidates): ?ItemDonation {
                $item = $pageItems->get($id);
                $candidate = $pageCandidates->firstWhere('id', $id);

                if ($item === null || $candidate === null) {
                    return null;
                }

                $item->setAttribute('distance_km', $candidate->getAttribute('distance_km'));

                return $item;
            })
            ->filter()
            ->values();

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
