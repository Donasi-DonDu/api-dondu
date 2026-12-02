<?php

namespace App\Repositories\Contracts;

interface OtpInterface
{
    public function findByEmail(string $email, ?string $purpose = null);

    public function store(string $email, array $data);

    /**
     * @param  mixed  $otp
     */
    public function update($otp, array $data);

    /**
     * @param  mixed  $otp
     */
    public function incrementAttempts($otp): int;

    public function deleteByEmail(string $email, ?string $purpose = null): void;
}
