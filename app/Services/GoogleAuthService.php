<?php

namespace App\Services;

use App\Contracts\TransactionManagerInterface;
use App\Models\User;
use App\Repositories\Contracts\UserInterface;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Contracts\Factory as SocialiteFactory;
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
        return $this->socialite->driver('google')->stateless()->redirect();
    }

    /**
     * @return array{user: User, token: string}
     */
    public function authenticate(): array
    {
        $googleUser = $this->socialite->driver('google')->stateless()->user();

        return $this->transactionManager->run(function () use ($googleUser): array {
            $email = strtolower($googleUser->getEmail());
            $googleId = $googleUser->getId();
            $user = $this->userRepo->findByGoogleId($googleId)
                ?? $this->userRepo->findByEmail($email);

            if ($user) {
                if (! $user->isActive()) {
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
                'token' => $user->createToken('auth_token')->plainTextToken,
            ];
        });
    }
}
