<?php

namespace App\Services;

use App\Contracts\TransactionManagerInterface;
use App\Enums\AccountStatus;
use App\Models\User;
use App\Repositories\Contracts\UserInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Contracts\Factory as SocialiteFactory;
use Laravel\Socialite\Two\AbstractProvider;
use Symfony\Component\HttpFoundation\RedirectResponse;

class GoogleAuthService
{
    private const STATE_TTL_MINUTES = 5;

    private const EXCHANGE_CODE_TTL_SECONDS = 60;

    private const TOKEN_TTL_DAYS = 7;

    public function __construct(
        private readonly SocialiteFactory $socialite,
        private readonly UserInterface $userRepo,
        private readonly TransactionManagerInterface $transactionManager,
        private readonly AuthService $authService,
    ) {}

    public function redirect(): RedirectResponse
    {
        /** @var AbstractProvider $provider */
        $provider = $this->socialite->driver('google');

        $state = Str::random(40);
        Cache::put($this->stateCacheKey($state), true, now()->addMinutes(self::STATE_TTL_MINUTES));

        return $provider->stateless()->with(['state' => $state])->redirect();
    }

    /**
     * @return array{
     *     user: User,
     *     token: string,
     *     token_type: string,
     *     expires_at: string,
     *     refresh_token: string,
     *     refresh_expires_at: string,
     * }
     */
    public function authenticate(?string $state): array
    {
        $user = $this->authenticateUser($state);

        return [
            'user' => $user,
            ...$this->authService->issueTokenPair($user),
        ];
    }

    /**
     * @return array{code: string}
     */
    public function buildCallbackRedirectQuery(?string $state): array
    {
        $user = $this->authenticateUser($state);
        $exchangeCode = Str::random(64);

        Cache::put(
            $this->exchangeCodeCacheKey($exchangeCode),
            $user->id,
            now()->addSeconds(self::EXCHANGE_CODE_TTL_SECONDS)
        );

        return [
            'code' => $exchangeCode,
        ];
    }

    /**
     * @return array{
     *     user: User,
     *     token: string,
     *     token_type: string,
     *     expires_at: string,
     *     refresh_token: string,
     *     refresh_expires_at: string,
     * }
     *
     * @throws ValidationException
     */
    public function exchangeCode(string $code): array
    {
        $userId = Cache::pull($this->exchangeCodeCacheKey($code));

        if (! is_int($userId) && ! is_numeric($userId)) {
            throw ValidationException::withMessages([
                'code' => [trans('auth.google_invalid_code')],
            ]);
        }

        $user = $this->userRepo->findById((int) $userId);

        if (! $user) {
            throw ValidationException::withMessages([
                'code' => [trans('auth.google_invalid_code')],
            ]);
        }

        if ($user->account_status !== AccountStatus::ACTIVE) {
            abort(403, trans('auth.account_inactive'));
        }

        return [
            'user' => $user,
            ...$this->authService->issueTokenPair($user),
        ];
    }

    private function authenticateUser(?string $state): User
    {
        if (! is_string($state) || $state === '' || Cache::pull($this->stateCacheKey($state)) !== true) {
            abort(400, trans('auth.google_invalid_state'));
        }

        /** @var AbstractProvider $provider */
        $provider = $this->socialite->driver('google');
        $googleUser = $provider->stateless()->user();

        $email = strtolower((string) $googleUser->getEmail());
        $googleId = (string) $googleUser->getId();

        if ($email === '' || $googleId === '') {
            abort(400, trans('auth.google_failed'));
        }

        return $this->transactionManager->run(function () use ($googleUser, $email, $googleId): User {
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

                return $this->userRepo->linkGoogleAccount($user, $googleId);
            }

            return $this->userRepo->create([
                'name' => $googleUser->getName() ?? $email,
                'email' => $email,
                'google_id' => $googleId,
                'password' => Hash::make(Str::random(40)),
                'phone' => null,
                'role' => 'user',
                'email_verified_at' => now(),
                'avatar' => $googleUser->getAvatar(),
            ]);
        });
    }

    private function stateCacheKey(string $state): string
    {
        return 'google_oauth_state:'.hash('sha256', $state);
    }

    private function exchangeCodeCacheKey(string $code): string
    {
        return 'google_oauth_code:'.hash('sha256', $code);
    }
}
