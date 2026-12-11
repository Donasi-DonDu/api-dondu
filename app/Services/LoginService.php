<?php

namespace App\Services;

use App\Repositories\Contracts\UserInterface;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class LoginService
{
    public function __construct(
        private readonly UserInterface $userRepo,
        private readonly AuthService $authService,
    ) {}

    /**
     * @param  array{email: string, password: string}  $credentials
     * @return array{
     *     user: mixed,
     *     token: string,
     *     token_type: string,
     *     expires_at: string,
     *     refresh_token: string,
     *     refresh_expires_at: string,
     * }
     *
     * @throws AuthenticationException
     * @throws AccessDeniedHttpException
     */
    public function login(array $credentials): array
    {
        $user = $this->userRepo->findByEmail($credentials['email']);

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw new AuthenticationException(trans('auth.invalid_credentials'));
        }

        if (! $user->isActive()) {
            throw new AccessDeniedHttpException(trans('auth.account_inactive'));
        }

        return [
            'user' => $user,
            ...$this->authService->issueTokenPair($user),
        ];
    }
}
