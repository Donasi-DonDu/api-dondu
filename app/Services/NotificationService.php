<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;
use App\Repositories\Contracts\NotificationInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class NotificationService
{
    public function __construct(private readonly NotificationInterface $notificationRepo) {}

    public function getAllPaginated(int $perPage = 15): LengthAwarePaginator
    {
        return $this->notificationRepo->getAllPaginated($perPage);
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): Notification
    {
        return $this->notificationRepo->create([
            'user_id' => $data['user_id'] ?? null,
            'target_role' => $data['target_role'] ?? null,
            'title' => $data['title'],
            'message' => $data['message'],
        ]);
    }

    /**
     * @return array{notifications: LengthAwarePaginator, unread_count: int}
     */
    public function getForUser(User $user, int $perPage = 15): array
    {
        return [
            'notifications' => $this->notificationRepo->getForUserPaginated($user, $perPage),
            'unread_count' => $this->notificationRepo->countUnreadForUser($user),
        ];
    }

    public function markAsRead(int $id, User $user): Notification
    {
        $notification = $this->notificationRepo->findById($id);

        if (! $notification) {
            throw new NotFoundHttpException(trans('admin.notification_not_found'));
        }

        if (! $this->isAccessibleByUser($notification, $user)) {
            throw new AccessDeniedHttpException(trans('admin.notification_unauthorized'));
        }

        return $this->notificationRepo->markAsRead($notification, $user);
    }

    private function isAccessibleByUser(Notification $notification, User $user): bool
    {
        if ($notification->user_id !== null) {
            return $notification->user_id === $user->id;
        }

        $allowedRoles = array_values(array_filter([
            'all',
            $user->role,
            $user->isFundraiser() ? 'fundraiser' : null,
        ]));

        return in_array($notification->target_role, $allowedRoles, true);
    }
}
