<?php

namespace App\Repositories\Contracts;

use App\Models\ItemCategory;
use App\Models\ItemDonation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ItemDonationInterface
{
    public function getPublicPaginated(array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function getFilterMetadata(): array;

    public function getByUserIdPaginated(int $userId, array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function findById(int $id): ?ItemDonation;

    public function findByIdForUpdate(int $id): ?ItemDonation;

    public function findByIdWithRelations(int $id): ?ItemDonation;

    public function findCategoryById(int $id): ?ItemCategory;

    public function create(array $data, array $imagePaths = []): ItemDonation;

    public function update(ItemDonation $itemDonation, array $data, ?array $imagePaths = null): ItemDonation;

    public function updateStatus(ItemDonation $itemDonation, string $status): ItemDonation;

    public function delete(ItemDonation $itemDonation): bool;

    public function deactivateAvailableByUserId(int $userId): int;
}
