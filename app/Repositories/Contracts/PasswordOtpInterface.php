<?php

namespace App\Repositories\Contracts;

use App\Models\PasswordOtp;

interface PasswordOtpInterface
{
    /**
     * @return PasswordOtp|null
     */
    public function findByEmail(string $email);

    /**
     * @return PasswordOtp
     */
    public function store(string $email, array $data);

    /**
     * @param  PasswordOtp  $otp
     * @return PasswordOtp
     */
    public function update($otp, array $data);

    public function incrementAttempts(PasswordOtp $otp): int;

    public function deleteByEmail(string $email): void;
}
