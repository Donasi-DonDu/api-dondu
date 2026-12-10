<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\IndexNotificationRequest;
use App\Http\Requests\StoreNotificationRequest;
use App\Http\Resources\NotificationCollection;
use App\Http\Resources\NotificationResource;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;

class NotificationController extends Controller
{
    public function __construct(private readonly NotificationService $notificationService) {}

    public function index(IndexNotificationRequest $request): JsonResponse
    {
        $perPage = (int) ($request->validated()['per_page'] ?? 15);

        return ResponseHelper::success(
            new NotificationCollection($this->notificationService->getAllPaginated($perPage)),
            trans('admin.notifications_list_success')
        );
    }

    public function store(StoreNotificationRequest $request): JsonResponse
    {
        $notification = $this->notificationService->create($request->validated());

        return ResponseHelper::success(
            new NotificationResource($notification),
            trans('admin.notification_created'),
            201
        );
    }
}
