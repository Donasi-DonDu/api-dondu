<?php

namespace App\Repositories\Contracts;

use App\Models\PasswordOtp;

interface PasswordOtpInterface
{
    public function findByEmail(string $email): ?PasswordOtp;

    public function store(string $email, array $data): PasswordOtp;

    public function update(PasswordOtp $otp, array $data): PasswordOtp;

    public function incrementAttempts(PasswordOtp $otp): int;

    public function deleteByEmail(string $email): void;
}
