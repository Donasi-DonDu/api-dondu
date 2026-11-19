<?php

namespace App\Repositories\Eloquents;

use App\Models\User;
use App\Repositories\Contracts\UserInterface;

class UserEloquent implements UserInterface
{
    public function findByEmail(string $email): ?User
    {
        return User::where('email', $email)->first();
    }

    public function create(array $data): User
    {
        return User::create($data);
    }

    public function revokeCurrentToken(User $user): bool
    {
        return (bool) $user->currentAccessToken()?->delete();
    }
}
