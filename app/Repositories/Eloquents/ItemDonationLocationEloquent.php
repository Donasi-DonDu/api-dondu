<?php

namespace App\Repositories\Eloquents;

use App\Models\ItemDonationLocation;
use App\Repositories\Contracts\ItemDonationLocationInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class ItemDonationLocationEloquent implements ItemDonationLocationInterface
{
    private const MAX_PER_PAGE = 50;

    /**
     * @return Collection<int, ItemDonationLocation>
     */
    public function getByLocationId(int $locationId): Collection
    {
        return ItemDonationLocation::query()
            ->with(['itemDonation', 'location'])
            ->where('location_id', $locationId)
            ->orderBy('id')
            ->get();
    }

    public function findByIdAndLocationId(int $id, int $locationId): ?ItemDonationLocation
    {
        return ItemDonationLocation::query()
            ->with(['itemDonation', 'location'])
            ->where('location_id', $locationId)
            ->find($id);
    }

    public function findByIdForUpdate(int $id): ?ItemDonationLocation
    {
        return ItemDonationLocation::query()
            ->where('id', $id)
            ->lockForUpdate()
            ->first();
    }

    public function findByItemAndLocation(int $itemDonationId, int $locationId): ?ItemDonationLocation
    {
        return ItemDonationLocation::query()
            ->where('item_donation_id', $itemDonationId)
            ->where('location_id', $locationId)
            ->first();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function getByCampaignIdPaginated(int $campaignId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage, self::MAX_PER_PAGE));

        return ItemDonationLocation::query()
            ->with(['itemDonation.user', 'itemDonation.images', 'location', 'receivedBy'])
            ->whereHas('itemDonation', function ($query) use ($campaignId, $filters): void {
                $query->where('campaign_id', $campaignId)
                    ->when($filters['code'] ?? null, fn ($q, $code) => $q->where('donation_code', 'like', "%{$code}%"));
            })
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['location_id'] ?? null, fn ($q, $locationId) => $q->where('location_id', $locationId))
            ->latest()
            ->paginate($perPage);
    }

    public function sumAllocatedQuantityForItem(int $itemDonationId, ?int $excludeAllocationId = null): int
    {
        return (int) ItemDonationLocation::query()
            ->where('item_donation_id', $itemDonationId)
            ->where('status', '!=', 'cancelled')
            ->when($excludeAllocationId !== null, fn ($query) => $query->where('id', '!=', $excludeAllocationId))
            ->sum('allocated_quantity');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): ItemDonationLocation
    {
        $allocation = ItemDonationLocation::create($data);

        return $allocation->load(['itemDonation', 'location']);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(ItemDonationLocation $allocation, array $data): ItemDonationLocation
    {
        $allocation->update($data);

        return $allocation->refresh()->load(['itemDonation.user', 'itemDonation.images', 'location', 'receivedBy']);
    }

    public function updateStatusByItemDonationId(int $itemDonationId, string $status): int
    {
        return ItemDonationLocation::query()
            ->where('item_donation_id', $itemDonationId)
            ->update(['status' => $status]);
    }

    public function delete(ItemDonationLocation $allocation): bool
    {
        return (bool) $allocation->delete();
    }

    public function deleteByLocationId(int $locationId): int
    {
        return ItemDonationLocation::query()
            ->where('location_id', $locationId)
            ->delete();
    }

    public function deleteByItemDonationId(int $itemDonationId): int
    {
        return ItemDonationLocation::query()
            ->where('item_donation_id', $itemDonationId)
            ->delete();
    }
}
