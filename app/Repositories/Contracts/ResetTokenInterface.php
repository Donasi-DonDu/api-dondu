<?php

namespace App\Repositories\Contracts;

interface ResetTokenInterface
{
    public function findByEmail(string $email): ?object;

    public function store(string $email, string $token): void;

    public function deleteByEmail(string $email): void;

    public function updateOrInsert(string $email, string $token): void;
}
