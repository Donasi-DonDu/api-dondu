<?php

namespace App\Services;

use App\Notifications\ResetPasswordOtpNotification;
use App\Repositories\Contracts\PasswordOtpInterface;
use App\Repositories\Contracts\UserInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

class OtpService
{
    private const OTP_LENGTH = 6;

    private const OTP_TTL_MINUTES = 5;

    private const MAX_ATTEMPTS = 5;

    private const RESEND_COOLDOWN_SECONDS = 60;

    private const RESET_TOKEN_TTL_MINUTES = 15;

    public function __construct(
        private readonly PasswordOtpInterface $passwordOtpRepo,
        private readonly UserInterface $userRepo,
    ) {}

    /**
     * Generate dan kirim OTP ke email.
     * - register: cek email belum terdaftar, tidak kirim notifikasi
     * - forgot:   cek user sudah terdaftar, kirim notifikasi email
     */
    public function generateAndSend(string $email, string $context): array
    {
        return DB::transaction(function () use ($email, $context) {
            $email = strtolower(trim($email));

            if ($context === 'register') {
                if ($this->userRepo->findByEmail($email)) {
                    throw ValidationException::withMessages([
                        'email' => trans('auth.email_already_used'),
                    ]);
                }
            }

            $this->ensureResendIsAllowed($email);

            $otp = $this->generateOtp();

            $otpRecord = $this->passwordOtpRepo->store($email, [
                'otp' => Hash::make($otp),
                'attempts' => 0,
                'sent_at' => now(),
                'expires_at' => now()->addMinutes(self::OTP_TTL_MINUTES),
                'verified_at' => null,
                'reset_token' => null,
                'reset_token_expires_at' => null,
            ]);

            if ($context === 'forgot') {
                $user = $this->userRepo->findByEmail($email);
                if ($user) {
                    $user->notify(new ResetPasswordOtpNotification($otp, self::OTP_TTL_MINUTES));
                }
            }

            if (app()->isLocal()) {
                Log::debug('OTP generated.', ['context' => $context, 'email' => $email, 'otp' => $otp]);
            }

            return [
                'email' => $email,
                'otp_expires_at' => $otpRecord->expires_at->toISOString(),
            ];
        });
    }

    /**
     * Verifikasi OTP.
     * - register: return registration_token
     * - forgot:   return reset_token
     *
     * @throws ValidationException
     * @throws TooManyRequestsHttpException
     */
    public function verify(string $email, string $otp, string $context): array
    {
        return DB::transaction(function () use ($email, $otp, $context) {
            $email = strtolower(trim($email));

            $record = $this->passwordOtpRepo->findByEmail($email);

            if (! $record || $record->verified_at !== null || $record->expires_at->isPast()) {
                throw ValidationException::withMessages([
                    'otp' => trans('auth.otp_invalid'),
                ]);
            }

            if (! Hash::check($otp, $record->otp)) {
                $attempts = $this->passwordOtpRepo->incrementAttempts($record);

                if ($attempts >= self::MAX_ATTEMPTS) {
                    $this->passwordOtpRepo->deleteByEmail($email);

                    throw new TooManyRequestsHttpException(null, trans('auth.otp_attempts_exhausted'));
                }

                throw ValidationException::withMessages([
                    'otp' => trans('auth.otp_invalid'),
                ]);
            }

            $token = Str::random(64);

            $record = $this->passwordOtpRepo->update($record, [
                'verified_at' => now(),
                'reset_token' => Hash::make($token),
                'reset_token_expires_at' => now()->addMinutes(self::RESET_TOKEN_TTL_MINUTES),
            ]);

            if ($context === 'register') {
                return [
                    'otp' => $record,
                    'registration_token' => $token,
                ];
            }

            return [
                'otp' => $record,
                'reset_token' => $token,
            ];
        });
    }

    private function ensureResendIsAllowed(string $email): void
    {
        $existing = $this->passwordOtpRepo->findByEmail($email);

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
