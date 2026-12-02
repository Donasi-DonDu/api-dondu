<?php

namespace App\Repositories\Eloquents;

use App\Models\FundraiserVerificationOtp;
use App\Repositories\Contracts\FundraiserVerificationOtpInterface;

class FundraiserVerificationOtpEloquent implements FundraiserVerificationOtpInterface
{
    public function findByUserId(int $userId): ?FundraiserVerificationOtp
    {
        return FundraiserVerificationOtp::where('user_id', $userId)->first();
    }

    public function store(int $userId, array $data): FundraiserVerificationOtp
    {
        $otp = FundraiserVerificationOtp::withTrashed()->firstOrNew(['user_id' => $userId]);
        $otp->fill($data);

        if ($otp->trashed()) {
            $otp->restore();
        }

        $otp->save();

        return $otp;
    }

    public function update(FundraiserVerificationOtp $otp, array $data): FundraiserVerificationOtp
    {
        $otp->update($data);

        return $otp;
    }

    public function incrementAttempts(FundraiserVerificationOtp $otp): int
    {
        $otp->increment('attempts');

        return $otp->attempts;
    }

    public function deleteByUserId(int $userId): void
    {
        FundraiserVerificationOtp::where('user_id', $userId)->delete();
    }
}
