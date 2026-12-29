<?php

namespace App\Http\Controllers\Auth;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\CompleteGoogleRegistrationRequest;
use App\Http\Requests\ExchangeGoogleCodeRequest;
use App\Http\Resources\LoginResource;
use App\Services\GoogleAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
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

    public function callback(Request $request): RedirectResponse
    {
        try {
            $query = $this->googleAuthService->buildCallbackRedirectQuery(
                $request->query('state'),
                $request->cookie(GoogleAuthService::STATE_COOKIE),
            );

            return $this->redirectToFrontend($query);
        } catch (HttpExceptionInterface $e) {
            $errorCode = $e->getStatusCode() === 403
                ? 'account_inactive'
                : 'google_authentication_failed';

            return $this->redirectToFrontend(['error' => $errorCode]);
        } catch (Throwable $e) {
            Log::error('Google OAuth callback failed.', [
                'message' => $e->getMessage(),
            ]);

            return $this->redirectToFrontend([
                'error' => 'google_authentication_failed',
            ]);
        }
    }

    public function exchange(ExchangeGoogleCodeRequest $request): JsonResponse
    {
        try {
            $result = $this->googleAuthService->exchangeCode($request->validated('code'));

            if (($result['requires_registration'] ?? false) === true) {
                return ResponseHelper::success([
                    'requires_registration' => true,
                    'registration_token' => $result['registration_token'],
                    'email' => $result['email'],
                    'name' => $result['name'],
                    'avatar' => $result['avatar'] ?? null,
                ], trans('auth.google_registration_required'));
            }

            return ResponseHelper::success(
                new LoginResource($result['user'], $result),
                trans('auth.success')
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Google OAuth code exchange failed.', ['exception' => $th]);

            return ResponseHelper::error(null, trans('auth.google_failed'), 500);
        }
    }

    public function completeRegistration(CompleteGoogleRegistrationRequest $request): JsonResponse
    {
        try {
            $result = $this->googleAuthService->completeRegistration($request->validated());

            return ResponseHelper::success(
                new LoginResource($result['user'], $result),
                trans('auth.google_registration_completed'),
                201
            );
        } catch (ValidationException $e) {
            return ResponseHelper::error(null, $e->getMessage(), 422, $e->errors());
        } catch (HttpExceptionInterface $e) {
            return ResponseHelper::error(null, $e->getMessage(), $e->getStatusCode());
        } catch (Throwable $th) {
            Log::error('Google OAuth registration completion failed.', ['exception' => $th]);

            return ResponseHelper::error(null, trans('auth.register_failed'), 500);
        }
    }

    private function redirectToFrontend(array $query): RedirectResponse
    {
        $frontendUrl = rtrim((string) config('services.frontend.url'), '/');
        $callbackPath = trim((string) config('services.frontend.auth_callback_path'), '/');
        $redirectUrl = $frontendUrl.'/'.$callbackPath;

        return redirect()->away($redirectUrl.'?'.http_build_query($query))
            ->withCookie(cookie()->forget(GoogleAuthService::STATE_COOKIE, '/api/auth/google/callback'));
    }
}
