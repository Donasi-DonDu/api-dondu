<?php

namespace App\Repositories\Contracts;

use App\Models\Campaign;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface CampaignInterface
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Campaign;

    public function findById(int $id): ?Campaign;

    public function findPublicById(int $id, ?int $userId = null): ?Campaign;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function getAll(array $filters = [], int $perPage = 15): LengthAwarePaginator;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function getPublic(array $filters = [], int $perPage = 15): LengthAwarePaginator;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function getByUserId(int $userId, array $filters = [], int $perPage = 15): LengthAwarePaginator;

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Campaign $campaign, array $data): Campaign;

    public function delete(Campaign $campaign): bool;

    public function review(Campaign $campaign, string $status, ?string $adminNotes = null): Campaign;

    public function loadRelations(Campaign $campaign): Campaign;
}
