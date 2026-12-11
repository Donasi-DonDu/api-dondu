<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\Contracts\UserInterface;

class LogoutService
{
    public function __construct(private readonly UserInterface $userRepo) {}

    public function logout(User $user, ?string $refreshToken = null): bool
    {
        $revoked = $this->userRepo->revokeCurrentToken($user);

        if ($refreshToken !== null && $refreshToken !== '') {
            $this->userRepo->revokeTokenByPlainText($user, $refreshToken);
        }

        return $revoked;
    }
}
