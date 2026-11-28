<?php

namespace App\Http\Controllers\Admin;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\IndexAdminUserRequest;
use App\Http\Requests\UpdateUserStatusRequest;
use App\Http\Resources\AdminUserCollection;
use App\Http\Resources\AdminUserResource;
use App\Services\AdminUserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class UserManagementController extends Controller
{
    public function __construct(private readonly AdminUserService $adminUserService) {}

    public function index(IndexAdminUserRequest $request): JsonResponse
    {
        try {
            $validated = $request->validated();
            $filters = array_filter([
                'role' => $validated['role'] ?? null,
                'account_status' => $validated['account_status'] ?? null,
                'fundraiser_status' => $validated['fundraiser_status'] ?? null,
                'search' => $validated['search'] ?? null,
            ], fn (mixed $value): bool => $value !== null && $value !== '');
            $perPage = (int) ($validated['per_page'] ?? 15);

            $users = $this->adminUserService->getPaginated($filters, $perPage);

            return ResponseHelper::success(
                new AdminUserCollection($users),
                trans('admin.users_list_success')
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to list admin users.', ['exception' => $th]);

            return ResponseHelper::error(null, trans('admin.users_list_failed'), 500);
        }
    }

    public function show(int $id): JsonResponse
    {
        try {
            $result = $this->adminUserService->findDetail($id);

            return ResponseHelper::success(
                new AdminUserResource($result['user']),
                trans('admin.user_detail_success')
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to retrieve admin user detail.', ['id' => $id, 'exception' => $th]);

            return ResponseHelper::error(null, trans('admin.user_detail_failed'), 500);
        }
    }

    public function updateStatus(UpdateUserStatusRequest $request, int $id): JsonResponse
    {
        try {
            $result = $this->adminUserService->updateStatus(
                $id,
                $request->validated()['account_status'],
                $request->user()
            );

            return ResponseHelper::success(
                new AdminUserResource($result['user']),
                trans('admin.user_status_updated')
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Failed to update user account status.', ['id' => $id, 'exception' => $th]);

            return ResponseHelper::error(null, trans('admin.user_status_failed'), 500);
        }
    }
}
