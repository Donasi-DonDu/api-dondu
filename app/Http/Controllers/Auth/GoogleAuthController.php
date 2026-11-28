<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\GoogleAuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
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
            $result = $this->googleAuthService->authenticate($request->query('state'));
            $user = $result['user'];

            $userPayload = [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'is_fundraiser' => $user->isFundraiser(),
                'fundraiser_status' => $user->fundraiser_status?->value ?? $user->fundraiser_status,
                'avatar' => $user->avatar,
            ];

            return $this->redirectToFrontend([
                'token' => $result['token'],
                'user' => json_encode($userPayload, JSON_THROW_ON_ERROR),
            ]);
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

    /**
     * @param  array<string, string>  $query
     */
    private function redirectToFrontend(array $query): RedirectResponse
    {
        $frontendUrl = rtrim((string) config('services.frontend.url'), '/');
        $callbackPath = trim((string) config('services.frontend.auth_callback_path'), '/');
        $redirectUrl = $frontendUrl.'/'.$callbackPath;

        return redirect()->away($redirectUrl.'?'.http_build_query($query));
    }
}
