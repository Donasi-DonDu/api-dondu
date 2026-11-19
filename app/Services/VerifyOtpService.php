<?php

namespace App\Services;

use App\Models\PasswordOtp;
use App\Repositories\Contracts\PasswordOtpInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

class VerifyOtpService
{
    private const MAX_ATTEMPTS = 5;

    private const RESET_TOKEN_TTL_MINUTES = 15;

    public function __construct(private readonly PasswordOtpInterface $passwordOtpRepo) {}

    /**
     * @param  array{email: string, otp: string}  $data
     * @return array{otp: PasswordOtp, reset_token: string}
     *
     * @throws ValidationException OTP salah atau kedaluwarsa (422)
     * @throws TooManyRequestsHttpException percobaan habis (429)
     */
    public function verify(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $email = $data['email'];

            $record = $this->passwordOtpRepo->findByEmail($email);

            // Tidak ada OTP, sudah terpakai, atau sudah kedaluwarsa: pesan sengaja sama.
            if (! $record || $record->verified_at !== null || $record->expires_at->isPast()) {
                throw ValidationException::withMessages([
                    'otp' => trans('auth.otp_invalid'),
                ]);
            }

            if (! Hash::check($data['otp'], $record->otp)) {
                $attempts = $this->passwordOtpRepo->incrementAttempts($record);

                if ($attempts >= self::MAX_ATTEMPTS) {
                    $this->passwordOtpRepo->deleteByEmail($email);

                    throw new TooManyRequestsHttpException(null, trans('auth.otp_attempts_exhausted'));
                }

                throw ValidationException::withMessages([
                    'otp' => trans('auth.otp_invalid'),
                ]);
            }

            $resetToken = Str::random(64);

            $record = $this->passwordOtpRepo->update($record, [
                'verified_at' => now(),
                'reset_token' => Hash::make($resetToken),
                'reset_token_expires_at' => now()->addMinutes(self::RESET_TOKEN_TTL_MINUTES),
            ]);

            return [
                'otp' => $record,
                'reset_token' => $resetToken,
            ];
        });
    }
}
