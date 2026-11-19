<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\Contracts\UserInterface;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class LoginService
{
    public function __construct(private UserInterface $userRepo) {}

    /**
     * @param  array{email: string, password: string}  $credentials
     * @return array{user: User, token: string}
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
            'token' => $user->createToken('auth_token')->plainTextToken,
        ];
    }
}
