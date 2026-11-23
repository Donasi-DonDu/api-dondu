<?php

namespace App\Services;

use App\Contracts\TransactionManagerInterface;
use App\Repositories\Contracts\UserInterface;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Contracts\Factory as SocialiteFactory;
use Laravel\Socialite\Two\AbstractProvider;
use Symfony\Component\HttpFoundation\RedirectResponse;

class GoogleAuthService
{
    public function __construct(
        private readonly SocialiteFactory $socialite,
        private readonly UserInterface $userRepo,
        private readonly TransactionManagerInterface $transactionManager,
    ) {}

    public function redirect(): RedirectResponse
    {
        /** @var AbstractProvider $provider */
        $provider = $this->socialite->driver('google');

        return $provider->stateless()->redirect();
    }

    /**
     * @return array{user: User, token: string}
     */
    public function authenticate(): array
    {
        /** @var AbstractProvider $provider */
        $provider = $this->socialite->driver('google');
        $googleUser = $provider->stateless()->user();

        return $this->transactionManager->run(function () use ($googleUser): array {
            $email = strtolower($googleUser->getEmail());
            $googleId = $googleUser->getId();
            $user = $this->userRepo->findByGoogleId($googleId)
                ?? $this->userRepo->findByEmail($email);

            if ($user) {
                if ($user->account_status !== 'aktif') {
                    abort(403, trans('auth.account_inactive'));
                }

                $user = $this->userRepo->linkGoogleAccount($user, $googleId);
            } else {
                $user = $this->userRepo->create([
                    'name' => $googleUser->getName() ?? $email,
                    'email' => $email,
                    'google_id' => $googleId,
                    'password' => Hash::make(Str::random(40)),
                    'phone' => null,
                    'role' => 'user',
                    'email_verified_at' => now(),
                    'avatar' => $googleUser->getAvatar(),
                ]);
            }

            return [
                'user' => $user,
                'token' => $this->userRepo->createToken($user, 'auth_token'),
            ];
        });
    }
}
