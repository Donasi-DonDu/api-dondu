<?php

namespace App\Repositories\Contracts;

use App\Models\Campaign;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface CampaignInterface
{
    public function create(array $data): Campaign;

    public function findById(int $id): ?Campaign;

    public function findBySlug(string $slug): ?Campaign;

    public function getAll(array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function getByUserId(int $userId, array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function update(Campaign $campaign, array $data): Campaign;

    public function delete(Campaign $campaign): bool;

    public function review(Campaign $campaign, string $status, ?string $adminNotes = null): Campaign;
}
