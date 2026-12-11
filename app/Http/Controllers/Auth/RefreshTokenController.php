<?php

namespace App\Http\Controllers\Auth;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\RefreshTokenRequest;
use App\Http\Resources\RefreshTokenResource;
use App\Services\AuthService;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

class RefreshTokenController extends Controller
{
    public function __construct(private readonly AuthService $authService) {}

    public function __invoke(RefreshTokenRequest $request): JsonResponse
    {
        try {
            $result = $this->authService->refreshToken($request->validated('refresh_token'));

            return ResponseHelper::success(
                new RefreshTokenResource($result),
                trans('auth.refresh_success'),
            );
        } catch (AuthenticationException $e) {
            return ResponseHelper::error(null, $e->getMessage() ?: trans('auth.refresh_invalid'), 401);
        } catch (Throwable $th) {
            Log::error('Refresh token failed with unexpected error.', ['exception' => $th]);

            return ResponseHelper::error(null, trans('auth.refresh_invalid'), 500);
        }
    }
}
