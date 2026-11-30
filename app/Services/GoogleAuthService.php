<?php

namespace App\Services;

use App\Contracts\TransactionManagerInterface;
use App\Enums\AccountStatus;
use App\Models\User;
use App\Repositories\Contracts\UserInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Contracts\Factory as SocialiteFactory;
use Laravel\Socialite\Two\AbstractProvider;
use Symfony\Component\HttpFoundation\RedirectResponse;

class GoogleAuthService
{
    private const STATE_TTL_MINUTES = 5;

    private const TOKEN_TTL_DAYS = 7;

    public function __construct(
        private readonly SocialiteFactory $socialite,
        private readonly UserInterface $userRepo,
        private readonly TransactionManagerInterface $transactionManager,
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
     * @return array{user: User, token: string}
     */
    public function authenticate(?string $state): array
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

        $user = $this->transactionManager->run(function () use ($googleUser, $email, $googleId): User {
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

        $token = $this->userRepo->createToken(
            $user,
            'auth_token',
            now()->addDays(self::TOKEN_TTL_DAYS)
        );

        return [
            'user' => $user,
            'token' => $token,
        ];
    }

    /**
     * @return array{token: string, user: string}
     */
    public function buildCallbackRedirectQuery(?string $state): array
    {
        $result = $this->authenticate($state);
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

        return [
            'token' => $result['token'],
            'user' => json_encode($userPayload, JSON_THROW_ON_ERROR),
        ];
    }

    private function stateCacheKey(string $state): string
    {
        return 'google_oauth_state:'.hash('sha256', $state);
    }
}
