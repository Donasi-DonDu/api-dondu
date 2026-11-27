<?php

namespace App\Repositories\Contracts;

use App\Models\ItemDonationLocation;
use Illuminate\Database\Eloquent\Collection;

interface ItemDonationLocationInterface
{
    /**
     * @return Collection<int, ItemDonationLocation>
     */
    public function getByLocationId(int $locationId): Collection;

    public function findByIdAndLocationId(int $id, int $locationId): ?ItemDonationLocation;

    public function findByItemAndLocation(int $itemDonationId, int $locationId): ?ItemDonationLocation;

    public function sumAllocatedQuantityForItem(int $itemDonationId, ?int $excludeAllocationId = null): int;

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): ItemDonationLocation;

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(ItemDonationLocation $allocation, array $data): ItemDonationLocation;

    public function delete(ItemDonationLocation $allocation): bool;

    public function deleteByLocationId(int $locationId): int;

    public function deleteByItemDonationId(int $itemDonationId): int;
}
