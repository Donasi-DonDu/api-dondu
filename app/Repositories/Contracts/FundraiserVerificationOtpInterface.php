<?php

namespace App\Repositories\Contracts;

use App\Models\FundraiserVerificationOtp;

interface FundraiserVerificationOtpInterface
{
    public function findByUserId(int $userId): ?FundraiserVerificationOtp;

    public function store(int $userId, array $data): FundraiserVerificationOtp;

    public function update(FundraiserVerificationOtp $otp, array $data): FundraiserVerificationOtp;

    public function incrementAttempts(FundraiserVerificationOtp $otp): int;

    public function deleteByUserId(int $userId): void;
}
