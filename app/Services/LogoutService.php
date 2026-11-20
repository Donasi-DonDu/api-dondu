<?php

namespace App\Services;

use App\Repositories\Contracts\UserInterface;

class LogoutService
{
    public function __construct(private readonly UserInterface $userRepo) {}

    /**
     * @param  mixed  $user
     */
    public function logout($user): bool
    {
        return $this->userRepo->revokeCurrentToken($user);
    }
}
