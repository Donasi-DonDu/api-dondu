<?php

namespace App\Services;

use App\Contracts\TransactionManagerInterface;
use App\Enums\AccountStatus;
use App\Helpers\AvatarHelper;
use App\Repositories\Contracts\UserInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Contracts\Factory as SocialiteFactory;
use Symfony\Component\HttpFoundation\RedirectResponse;

class GoogleAuthService
{
    public const STATE_COOKIE = 'dondu_google_oauth_state';

    private const STATE_TTL_MINUTES = 5;

    private const EXCHANGE_CODE_TTL_SECONDS = 60;

    private const REGISTRATION_TOKEN_TTL_MINUTES = 15;

    public function __construct(
        private readonly SocialiteFactory $socialite,
        private readonly UserInterface $userRepo,
        private readonly TransactionManagerInterface $transactionManager,
        private readonly AuthService $authService,
    ) {}

    public function redirect(): RedirectResponse
    {
        $provider = $this->socialite->driver('google');

        $state = Str::random(40);
        Cache::put($this->stateCacheKey($state), true, now()->addMinutes(self::STATE_TTL_MINUTES));

        $response = $provider->stateless()->with(['state' => $state])->redirect();

        return $response->withCookie(cookie()->make(
            self::STATE_COOKIE,
            $state,
            self::STATE_TTL_MINUTES,
            '/api/auth/google/callback',
            null,
            app()->environment('production') || (bool) config('session.secure'),
            true,
            false,
            'lax',
        ));
    }

    public function buildCallbackRedirectQuery(?string $state, ?string $stateCookie): array
    {
        $payload = $this->resolveGooglePayload($state, $stateCookie);
        $exchangeCode = Str::random(64);

        Cache::put(
            $this->exchangeCodeCacheKey($exchangeCode),
            $payload,
            now()->addSeconds(self::EXCHANGE_CODE_TTL_SECONDS)
        );

        return [
            'code' => $exchangeCode,
        ];
    }

    public function exchangeCode(string $code): array
    {
        $payload = Cache::pull($this->exchangeCodeCacheKey($code));

        if (! is_array($payload) || empty($payload['google_id']) || empty($payload['email'])) {
            throw ValidationException::withMessages([
                'code' => [trans('auth.google_invalid_code')],
            ]);
        }

        return $this->transactionManager->run(function () use ($payload): array {
            $googleId = (string) $payload['google_id'];
            $email = strtolower((string) $payload['email']);
            $name = (string) ($payload['name'] ?? $email);
            $avatar = $this->normalizeAvatar($payload['avatar'] ?? null);

            $userByGoogleId = $this->userRepo->findByGoogleId($googleId);
            $userByEmail = $this->userRepo->findByEmail($email);

            if ($userByGoogleId && $userByEmail && $userByGoogleId->id !== $userByEmail->id) {
                abort(409, trans('auth.google_account_conflict'));
            }

            $user = $userByGoogleId ?? $userByEmail;

            if ($user) {
                if ($user->account_status !== AccountStatus::ACTIVE) {
                    abort(403, trans('auth.account_inactive'));
                }

                if ($user->google_id === null) {
                    $user = $this->userRepo->linkGoogleAccount($user, $googleId);
                }

                if (($user->avatar === null || trim((string) $user->avatar) === '') && $avatar !== null) {
                    $user = $this->userRepo->updateProfile($user, ['avatar' => $avatar]);
                }

                return [
                    'requires_registration' => false,
                    'user' => $user,
                    ...$this->authService->issueTokenPair($user),
                ];
            }

            $registrationToken = Str::random(64);

            Cache::put(
                $this->registrationCacheKey($registrationToken),
                [
                    'google_id' => $googleId,
                    'email' => $email,
                    'name' => $name,
                    'avatar' => $avatar,
                ],
                now()->addMinutes(self::REGISTRATION_TOKEN_TTL_MINUTES)
            );

            return [
                'requires_registration' => true,
                'registration_token' => $registrationToken,
                'email' => $email,
                'name' => $name,
                'avatar' => AvatarHelper::resolveUrl($avatar),
            ];
        });
    }

    public function completeRegistration(array $data): array
    {
        $token = (string) $data['registration_token'];
        $payload = Cache::pull($this->registrationCacheKey($token));

        if (! is_array($payload) || empty($payload['google_id']) || empty($payload['email'])) {
            throw ValidationException::withMessages([
                'registration_token' => [trans('auth.invalid_registration_token')],
            ]);
        }

        return $this->transactionManager->run(function () use ($data, $payload, $token): array {
            $email = strtolower((string) $payload['email']);
            $googleId = (string) $payload['google_id'];
            $avatar = $this->normalizeAvatar($payload['avatar'] ?? null);

            if ($this->userRepo->findByEmail($email)) {
                Cache::forget($this->registrationCacheKey($token));

                throw ValidationException::withMessages([
                    'email' => [trans('auth.email_already_used')],
                ]);
            }

            $user = $this->userRepo->create([
                'name' => $data['name'],
                'phone' => $data['phone'],
                'email' => $email,
                'google_id' => $googleId,
                'password' => Hash::make(Str::random(32)),
                'role' => 'user',
                'email_verified_at' => now(),
                'avatar' => $avatar,
            ]);

            Cache::forget($this->registrationCacheKey($token));

            return [
                'requires_registration' => false,
                'user' => $user,
                ...$this->authService->issueTokenPair($user),
            ];
        });
    }

    private function resolveGooglePayload(?string $state, ?string $stateCookie): array
    {
        if (
            ! is_string($state)
            || $state === ''
            || ! is_string($stateCookie)
            || ! hash_equals($stateCookie, $state)
            || Cache::pull($this->stateCacheKey($state)) !== true
        ) {
            abort(400, trans('auth.google_invalid_state'));
        }

        $provider = $this->socialite->driver('google');
        $googleUser = $provider->stateless()->user();

        $email = strtolower((string) $googleUser->getEmail());
        $googleId = (string) $googleUser->getId();

        if ($email === '' || $googleId === '') {
            abort(400, trans('auth.google_failed'));
        }

        return [
            'google_id' => $googleId,
            'email' => $email,
            'name' => (string) ($googleUser->getName() ?: $email),
            'avatar' => $this->normalizeAvatar($googleUser->getAvatar()),
        ];
    }

    private function normalizeAvatar(mixed $avatar): ?string
    {
        if (! is_string($avatar)) {
            return null;
        }

        $trimmed = trim($avatar);

        return $trimmed !== '' ? $trimmed : null;
    }

    private function stateCacheKey(string $state): string
    {
        return 'google_oauth_state:'.hash('sha256', $state);
    }

    private function exchangeCodeCacheKey(string $code): string
    {
        return 'google_oauth_code:'.hash('sha256', $code);
    }

    private function registrationCacheKey(string $token): string
    {
        return 'google_oauth_registration:'.hash('sha256', $token);
    }
}
