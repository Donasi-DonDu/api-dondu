<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHelper;
use App\Http\Requests\IndexNotificationRequest;
use App\Http\Resources\NotificationResource;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function __construct(private readonly NotificationService $notificationService) {}

    public function index(IndexNotificationRequest $request): JsonResponse
    {
        $perPage = (int) ($request->validated()['per_page'] ?? 15);
        $result = $this->notificationService->getForUser($request->user(), $perPage);
        $paginator = $result['notifications'];

        return ResponseHelper::success([
            'notifications' => NotificationResource::collection($paginator->items())->resolve($request),
            'unread_count' => $result['unread_count'],
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
        ], trans('admin.notifications_list_success'));
    }

    public function markAsRead(Request $request, int $id): JsonResponse
    {
        $notification = $this->notificationService->markAsRead($id, $request->user());

        return ResponseHelper::success(
            new NotificationResource($notification),
            trans('admin.notification_marked_read')
        );
    }

    public function markAllAsRead(Request $request): JsonResponse
    {
        $markedCount = $this->notificationService->markAllAsRead($request->user());

        return ResponseHelper::success(
            ['marked_count' => $markedCount],
            trans('admin.notifications_marked_read')
        );
    }
}
