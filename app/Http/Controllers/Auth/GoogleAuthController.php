<?php

namespace App\Http\Controllers\Auth;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Resources\LoginResource;
use App\Services\GoogleAuthService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class GoogleAuthController extends Controller
{
    public function __construct(private readonly GoogleAuthService $googleAuthService) {}

    public function redirect(): RedirectResponse
    {
        return $this->googleAuthService->redirect();
    }

    public function callback(): JsonResponse
    {
        try {
            $result = $this->googleAuthService->authenticate();

            return ResponseHelper::success(
                new LoginResource($result['user'], $result['token']),
                trans('auth.success')
            );
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $e) {
            return ResponseHelper::error(null, trans('auth.google_failed').'. '.$e->getMessage());
        }
    }
}
