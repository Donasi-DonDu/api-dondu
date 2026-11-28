<?php

namespace App\Repositories\Eloquents;

use App\Models\Notification;
use App\Models\User;
use App\Repositories\Contracts\NotificationInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class NotificationEloquent implements NotificationInterface
{
    private const MAX_PER_PAGE = 50;

    public function getAllPaginated(int $perPage = 15): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage, self::MAX_PER_PAGE));

        return Notification::query()
            ->with('user:id,name,email')
            ->latest()
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function create(array $data): Notification
    {
        return Notification::create($data);
    }

    public function getForUserPaginated(User $user, int $perPage = 15): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage, self::MAX_PER_PAGE));

        return $this->scopeForUser($user)
            ->latest()
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function countUnreadForUser(User $user): int
    {
        return $this->scopeForUser($user)
            ->whereNull('read_at')
            ->count();
    }

    public function findById(int $id): ?Notification
    {
        return Notification::query()->find($id);
    }

    public function markAsRead(Notification $notification): Notification
    {
        if ($notification->read_at === null) {
            $notification->update(['read_at' => now()]);
        }

        return $notification->refresh();
    }

    private function scopeForUser(User $user): Builder
    {
        $roles = array_values(array_filter([
            'all',
            $user->role,
            $user->isFundraiser() ? 'fundraiser' : null,
        ]));

        return Notification::query()->where(function (Builder $query) use ($user, $roles): void {
            $query->where('user_id', $user->id)
                ->orWhere(function (Builder $roleQuery) use ($roles): void {
                    $roleQuery->whereNull('user_id')
                        ->whereIn('target_role', $roles);
                });
        });
    }
}
