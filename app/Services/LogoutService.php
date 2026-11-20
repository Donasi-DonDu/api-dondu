<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\Contracts\UserInterface;

class LogoutService
{
    public function __construct(private readonly UserInterface $userRepo) {}

    /**
     * @param  User  $user
     */
    public function logout($user): bool
    {
        return $this->userRepo->revokeCurrentToken($user);
    }
}
