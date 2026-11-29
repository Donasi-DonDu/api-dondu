<?php

namespace App\Repositories\Eloquents;

use App\Models\User;
use App\Repositories\Contracts\AdminUserInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class AdminUserEloquent implements AdminUserInterface
{
    private const MAX_PER_PAGE = 50;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function getPaginated(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage, self::MAX_PER_PAGE));

        return User::query()
            ->when($filters['role'] ?? null, fn ($q, $v) => $q->where('role', $v))
            ->when($filters['account_status'] ?? null, fn ($q, $v) => $q->where('account_status', $v))
            ->when($filters['fundraiser_status'] ?? null, fn ($q, $v) => $q->where('fundraiser_status', $v))
            ->when($filters['search'] ?? null, fn ($q, $v) => $q->where(function ($sub) use ($v): void {
                $sub->where('name', 'like', "%{$v}%")
                    ->orWhere('email', 'like', "%{$v}%");
            }))
            ->latest()
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function findByIdWithCounts(int $id): ?User
    {
        return User::query()
            ->withCount(['campaigns', 'moneyDonations', 'itemDonations'])
            ->find($id);
    }

    public function updateAccountStatus(User $user, string $status): User
    {
        $user->update(['account_status' => $status]);

        return $user->refresh()->loadCount(['campaigns', 'moneyDonations', 'itemDonations']);
    }

    public function revokeTokens(User $user): void
    {
        $user->tokens()->delete();
    }
}
