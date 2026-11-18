<?php

namespace App\Repositories\Contracts;

use App\Models\User;

interface UserInterface
{
    public function create(array $data): User;

    public function findByEmail(string $email): bool;

    public function getByEmail(string $email): ?User;
}
