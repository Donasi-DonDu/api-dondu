<?php

namespace App\Repositories\Contracts;

use App\Models\User;

interface UserInterface
{
    public function create(array $data): User;

    public function findByEmail(string $email): ?User;

    public function revokeCurrentToken(User $user): bool;

    public function updatePassword(User $user, string $hashedPassword): bool;

    public function revokeAllTokens(User $user): int;

    public function revokeAllSessions(User $user): int;
}
