<?php

namespace App\Repositories\Contracts;

use App\Models\User;

interface UserInterface
{
    /**
     * @return User
     */
    public function create(array $data);

    /**
     * @return User|null
     */
    public function findByEmail(string $email);

    public function revokeCurrentToken(User $user): bool;

    public function updatePassword(User $user, string $hashedPassword): bool;

    public function revokeAllTokens(User $user): int;

    public function revokeAllSessions(User $user): int;
}
