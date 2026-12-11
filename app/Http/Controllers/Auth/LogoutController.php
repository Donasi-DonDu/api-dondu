<?php

namespace App\Http\Controllers\Auth;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\LogoutRequest;
use App\Services\LogoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

class LogoutController extends Controller
{
    public function __construct(private readonly LogoutService $logoutService) {}

    public function __invoke(LogoutRequest $request): JsonResponse
    {
        return $this->logout($request);
    }

    public function logout(LogoutRequest $request): JsonResponse
    {
        try {
            $this->logoutService->logout(
                $request->user(),
                $request->validated('refresh_token'),
            );

            return ResponseHelper::success(null, trans('auth.logout_success'));
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (Throwable $th) {
            Log::error('Logout failed with unexpected error.', ['exception' => $th]);

            return ResponseHelper::error(null, trans('auth.logout_error'), 500);
        }
    }
}
