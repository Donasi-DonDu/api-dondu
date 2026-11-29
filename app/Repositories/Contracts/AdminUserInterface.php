<?php

namespace App\Repositories\Contracts;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface AdminUserInterface
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function getPaginated(array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function findByIdWithCounts(int $id): ?User;

    public function updateAccountStatus(User $user, string $status): User;

    public function revokeTokens(User $user): void;
}
