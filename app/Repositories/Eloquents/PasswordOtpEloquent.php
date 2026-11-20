<?php

namespace App\Repositories\Eloquents;

use App\Models\PasswordOtp;
use App\Repositories\Contracts\PasswordOtpInterface;

class PasswordOtpEloquent implements PasswordOtpInterface
{
    public function findByEmail(string $email): ?PasswordOtp
    {
        return PasswordOtp::where('email', $email)->first();
    }

    public function store(string $email, array $data): PasswordOtp
    {
        $otp = PasswordOtp::withTrashed()->firstOrNew(['email' => $email]);
        $otp->fill($data);
        if ($otp->trashed()) {
            $otp->restore();
        }
        $otp->save();

        return $otp;
    }

    /**
     * @param  PasswordOtp  $otp
     */
    public function update($otp, array $data): PasswordOtp
    {
        $otp->update($data);

        return $otp;
    }

    /**
     * @param  PasswordOtp  $otp
     */
    public function incrementAttempts($otp): int
    {
        $otp->increment('attempts');

        return $otp->attempts;
    }

    public function deleteByEmail(string $email): void
    {
        PasswordOtp::where('email', $email)->delete();
    }
}
