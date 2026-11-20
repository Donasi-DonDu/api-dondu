<?php

namespace App\Repositories\Contracts;

interface UserInterface
{
    public function create(array $data);

    public function findByEmail(string $email);

    public function revokeCurrentToken($user): bool;

    public function updatePassword($user, string $hashedPassword): bool;

    public function revokeAllTokens($user): int;

    public function revokeAllSessions($user): int;
}
