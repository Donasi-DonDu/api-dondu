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

        // Build response with pagination in both meta.pagination and data.pagination for backward compatibility
        $pagination = [
            'current_page' => $paginator->currentPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
            'last_page' => $paginator->lastPage(),
        ];

        return ResponseHelper::success([
            'notifications' => NotificationResource::collection($paginator->items())->resolve($request),
            'unread_count' => $result['unread_count'],
            // Deprecated: data.pagination for backward compatibility
            'pagination' => $pagination,
        ], trans('admin.notifications_list_success'), 200, ['pagination' => $pagination]);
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
