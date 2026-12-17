<?php

namespace App\Repositories\Eloquents;

use App\Models\Notification;
use App\Models\NotificationRead;
use App\Models\User;
use App\Repositories\Contracts\NotificationInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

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

        $paginator = $this->scopeForUser($user)
            ->with(['reads' => fn ($query) => $query->where('user_id', $user->id)])
            ->latest()
            ->orderByDesc('id')
            ->paginate($perPage);

        foreach ($paginator->items() as $notification) {
            if ($notification->user_id === null) {
                $userRead = $notification->reads->first();
                $notification->setAttribute('read_at', $userRead?->read_at);
            }
        }

        return $paginator;
    }

    public function countUnreadForUser(User $user): int
    {
        $roles = $this->allowedRolesForUser($user);

        return Notification::query()->where(function (Builder $query) use ($user, $roles): void {
            $query->where(function (Builder $personalQuery) use ($user): void {
                $personalQuery->where('user_id', $user->id)
                    ->whereNull('read_at');
            })->orWhere(function (Builder $broadcastQuery) use ($user, $roles): void {
                $broadcastQuery->whereNull('user_id')
                    ->whereIn('target_role', $roles)
                    ->whereDoesntHave('reads', fn (Builder $readQuery) => $readQuery->where('user_id', $user->id));
            });
        })->count();
    }

    public function findById(int $id): ?Notification
    {
        return Notification::query()->find($id);
    }

    public function markAsRead(Notification $notification, User $user): Notification
    {
        if ($notification->user_id !== null) {
            if ($notification->read_at === null) {
                $notification->update(['read_at' => now()]);
            }

            return $notification->refresh();
        }

        $readRecord = NotificationRead::query()->firstOrCreate(
            [
                'notification_id' => $notification->id,
                'user_id' => $user->id,
            ],
            [
                'read_at' => now(),
            ]
        );

        $notification->setAttribute('read_at', $readRecord->read_at);

        return $notification;
    }

    public function markAllAsRead(User $user): int
    {
        $readAt = now();
        $markedCount = Notification::query()
            ->where('user_id', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => $readAt]);

        $roles = $this->allowedRolesForUser($user);

        Notification::query()
            ->whereNull('user_id')
            ->whereIn('target_role', $roles)
            ->whereDoesntHave('reads', fn (Builder $query) => $query->where('user_id', $user->id))
            ->select(['id'])
            ->chunkById(500, function (Collection $notifications) use ($user, $readAt, &$markedCount): void {
                $records = $notifications->map(fn (Notification $notification): array => [
                    'notification_id' => $notification->id,
                    'user_id' => $user->id,
                    'read_at' => $readAt,
                    'created_at' => $readAt,
                    'updated_at' => $readAt,
                ])->all();

                $markedCount += NotificationRead::query()->insertOrIgnore($records);
            });

        return $markedCount;
    }

    private function scopeForUser(User $user): Builder
    {
        $roles = $this->allowedRolesForUser($user);

        return Notification::query()->where(function (Builder $query) use ($user, $roles): void {
            $query->where('user_id', $user->id)
                ->orWhere(function (Builder $roleQuery) use ($roles): void {
                    $roleQuery->whereNull('user_id')
                        ->whereIn('target_role', $roles);
                });
        });
    }

    private function allowedRolesForUser(User $user): array
    {
        return array_values(array_filter([
            'all',
            $user->role,
            $user->isFundraiser() ? 'fundraiser' : null,
        ]));
    }
}
