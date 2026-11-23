<?php

namespace App\Repositories\Contracts;

interface RegistrationTokenInterface
{
    public function findByToken(string $token): ?object;

    public function findByEmail(string $email): ?object;

    public function store(string $email, string $token): void;

    public function deleteByEmail(string $email): void;

    public function deleteByToken(string $token): void;
}
