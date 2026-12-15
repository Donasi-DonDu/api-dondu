<?php

namespace App\Repositories\Contracts;

use App\Models\ItemCategory;
use App\Models\ItemDonation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface ItemDonationInterface
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function getPublicPaginated(array $filters = [], int $perPage = 15): LengthAwarePaginator;

    /**
     * @return array{
     *     categories: Collection<int, ItemCategory>,
     *     condition_counts: array<string, int>,
     *     provinces: list<array{name: string, available_items_count: int}>,
     *     cities: list<array{name: string, province: ?string, available_items_count: int}>,
     *     total_available_items: int
     * }
     */
    public function getFilterMetadata(): array;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function getByUserIdPaginated(int $userId, array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function findById(int $id): ?ItemDonation;

    public function findByIdForUpdate(int $id): ?ItemDonation;

    public function findByIdWithRelations(int $id): ?ItemDonation;

    public function findCategoryById(int $id): ?ItemCategory;

    /**
     * @param  array<string, mixed>  $data
     * @param  list<string>  $imagePaths
     */
    public function create(array $data, array $imagePaths = []): ItemDonation;

    /**
     * @param  array<string, mixed>  $data
     * @param  list<string>|null  $imagePaths
     */
    public function update(ItemDonation $itemDonation, array $data, ?array $imagePaths = null): ItemDonation;

    public function updateStatus(ItemDonation $itemDonation, string $status): ItemDonation;

    public function delete(ItemDonation $itemDonation): bool;
}
