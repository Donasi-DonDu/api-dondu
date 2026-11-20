<?php

namespace App\Repositories\Contracts;

interface PasswordOtpInterface
{
    public function findByEmail(string $email);

    public function store(string $email, array $data);

    /**
     * @param  mixed  $otp
     */
    public function update($otp, array $data);

    /**
     * @param  mixed  $otp
     */
    public function incrementAttempts($otp): int;

    public function deleteByEmail(string $email): void;
}
