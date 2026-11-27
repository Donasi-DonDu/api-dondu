<?php

namespace App\Repositories\Eloquents;

use App\Models\ItemDonationLocation;
use App\Repositories\Contracts\ItemDonationLocationInterface;
use Illuminate\Database\Eloquent\Collection;

class ItemDonationLocationEloquent implements ItemDonationLocationInterface
{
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

    public function findByItemAndLocation(int $itemDonationId, int $locationId): ?ItemDonationLocation
    {
        return ItemDonationLocation::query()
            ->where('item_donation_id', $itemDonationId)
            ->where('location_id', $locationId)
            ->first();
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

        return $allocation->refresh()->load(['itemDonation', 'location']);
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
