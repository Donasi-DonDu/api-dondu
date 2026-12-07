<?php

namespace App\Repositories\Contracts;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface NotificationInterface
{
    public function getAllPaginated(int $perPage = 15): LengthAwarePaginator;

    /** @param array<string, mixed> $data */
    public function create(array $data): Notification;

    public function getForUserPaginated(User $user, int $perPage = 15): LengthAwarePaginator;

    public function countUnreadForUser(User $user): int;

    public function findById(int $id): ?Notification;

    public function markAsRead(Notification $notification, User $user): Notification;
}
