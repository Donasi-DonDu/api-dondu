<?php

namespace App\Services;

use App\Contracts\TransactionManagerInterface;
use App\Notifications\ResetPasswordOtpNotification;
use App\Repositories\Contracts\OtpInterface;
use App\Repositories\Contracts\ResetTokenInterface;
use App\Repositories\Contracts\UserInterface;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

class OtpService
{
    private const OTP_PURPOSE = 'password_reset';

    private const OTP_LENGTH = 6;

    private const OTP_TTL_MINUTES = 5;

    private const MAX_ATTEMPTS = 5;

    private const RESEND_COOLDOWN_SECONDS = 60;

    public function __construct(
        private readonly OtpInterface $otpRepo,
        private readonly UserInterface $userRepo,
        private readonly ResetTokenInterface $resetTokenRepo,
        private readonly TransactionManagerInterface $transactionManager,
    ) {}

    /**
     * Generate dan kirim OTP ke email untuk forgot password.
     */
    public function generateAndSend(string $email): array
    {
        return $this->transactionManager->run(function () use ($email) {
            $email = strtolower(trim($email));
            $user = $this->userRepo->findByEmail($email);

            if (! $user) {
                throw ValidationException::withMessages([
                    'email' => trans('auth.email_not_found'),
                ]);
            }

            if ($user->google_id !== null) {
                throw ValidationException::withMessages([
                    'email' => trans('auth.google_password_reset_not_allowed'),
                ]);
            }

            $this->ensureResendIsAllowed($email);

            $otp = $this->generateOtp();

            $otpRecord = $this->otpRepo->store($email, [
                'purpose' => self::OTP_PURPOSE,
                'otp' => Hash::make($otp),
                'attempts' => 0,
                'sent_at' => now(),
                'expires_at' => now()->addMinutes(self::OTP_TTL_MINUTES),
                'verified_at' => null,
            ]);

            $user->notify(new ResetPasswordOtpNotification($otp, self::OTP_TTL_MINUTES));

            return [
                'email' => $email,
                'otp_expires_at' => $otpRecord->expires_at->toISOString(),
            ];
        });
    }

    /**
     * Verifikasi OTP untuk reset password.
     *
     * @throws ValidationException
     * @throws TooManyRequestsHttpException
     */
    public function verify(string $email, string $otp): array
    {
        return $this->transactionManager->run(function () use ($email, $otp) {
            $email = strtolower(trim($email));

            $record = $this->otpRepo->findByEmail($email, self::OTP_PURPOSE);

            if (! $record || $record->verified_at !== null || $record->expires_at->isPast()) {
                throw ValidationException::withMessages([
                    'otp' => trans('auth.otp_invalid'),
                ]);
            }

            if (! Hash::check($otp, $record->otp)) {
                $attempts = $this->otpRepo->incrementAttempts($record);

                if ($attempts >= self::MAX_ATTEMPTS) {
                    $this->otpRepo->deleteByEmail($email, self::OTP_PURPOSE);

                    throw new TooManyRequestsHttpException(null, trans('auth.otp_attempts_exhausted'));
                }

                throw ValidationException::withMessages([
                    'otp' => trans('auth.otp_invalid'),
                ]);
            }

            $token = Str::random(64);

            $record = $this->otpRepo->update($record, [
                'verified_at' => now(),
            ]);

            $this->resetTokenRepo->updateOrInsert($email, $token);

            return [
                'otp' => $record,
                'reset_token' => $token,
            ];
        });
    }

    private function ensureResendIsAllowed(string $email): void
    {
        $existing = $this->otpRepo->findByEmail($email, self::OTP_PURPOSE);

        if (! $existing) {
            return;
        }

        $cooldownEndsAt = $existing->sent_at->copy()->addSeconds(self::RESEND_COOLDOWN_SECONDS);

        if ($cooldownEndsAt->isFuture()) {
            $retryAfter = max(1, $cooldownEndsAt->getTimestamp() - now()->getTimestamp());

            throw new TooManyRequestsHttpException($retryAfter, trans('auth.resend_too_soon'));
        }
    }

    private function generateOtp(): string
    {
        return str_pad(
            (string) random_int(0, 10 ** self::OTP_LENGTH - 1),
            self::OTP_LENGTH,
            '0',
            STR_PAD_LEFT,
        );
    }
}
