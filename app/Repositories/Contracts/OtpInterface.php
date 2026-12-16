<?php

namespace App\Repositories\Contracts;

interface OtpInterface
{
    public function findByEmail(string $email);

    public function store(string $email, array $data);

    public function update($otp, array $data);

    public function incrementAttempts($otp): int;

    public function deleteByEmail(string $email): void;
}
