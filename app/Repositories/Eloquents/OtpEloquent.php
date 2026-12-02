<?php

namespace App\Repositories\Eloquents;

use App\Models\Otp;
use App\Repositories\Contracts\OtpInterface;

class OtpEloquent implements OtpInterface
{
    public function findByEmail(string $email): ?Otp
    {
        return Otp::where('email', $email)->first();
    }

    public function store(string $email, array $data): Otp
    {
        $otp = Otp::withTrashed()->firstOrNew(['email' => $email]);
        $otp->fill($data);
        if ($otp->trashed()) {
            $otp->restore();
        }
        $otp->save();

        return $otp;
    }

    /**
     * @param  Otp  $otp
     */
    public function update($otp, array $data): Otp
    {
        $otp->update($data);

        return $otp;
    }

    /**
     * @param  Otp  $otp
     */
    public function incrementAttempts($otp): int
    {
        $otp->increment('attempts');

        return $otp->attempts;
    }

    public function deleteByEmail(string $email): void
    {
        Otp::where('email', $email)->delete();
    }
}
