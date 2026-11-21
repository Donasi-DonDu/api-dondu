<?php

namespace App\Services;

use App\Contracts\TransactionManagerInterface;
use App\Mail\RegisterOtpMail;
use App\Notifications\ResetPasswordOtpNotification;
use App\Repositories\Contracts\OtpInterface;
use App\Repositories\Contracts\ResetTokenInterface;
use App\Repositories\Contracts\UserInterface;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

class OtpService
{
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
     * Generate dan kirim OTP ke email.
     * - register: cek email belum terdaftar, tidak kirim notifikasi
     * - forgot:   cek user sudah terdaftar, kirim notifikasi email
     */
    public function generateAndSend(string $email, string $context): array
    {
        return $this->transactionManager->run(function () use ($email, $context) {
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

            $otpRecord = $this->otpRepo->store($email, [
                'otp' => Hash::make($otp),
                'attempts' => 0,
                'sent_at' => now(),
                'expires_at' => now()->addMinutes(self::OTP_TTL_MINUTES),
                'verified_at' => null,
            ]);

            if ($context === 'forgot') {
                $user = $this->userRepo->findByEmail($email);
                if ($user) {
                    $user->notify(new ResetPasswordOtpNotification($otp, self::OTP_TTL_MINUTES));
                }
            } elseif ($context === 'register') {
                Mail::to($email)->queue(new RegisterOtpMail($email, $email, $otp, self::OTP_TTL_MINUTES));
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
        return $this->transactionManager->run(function () use ($email, $otp, $context) {
            $email = strtolower(trim($email));

            $record = $this->otpRepo->findByEmail($email);

            if (! $record || $record->verified_at !== null || $record->expires_at->isPast()) {
                throw ValidationException::withMessages([
                    'otp' => trans('auth.otp_invalid'),
                ]);
            }

            if (! Hash::check($otp, $record->otp)) {
                $attempts = $this->otpRepo->incrementAttempts($record);

                if ($attempts >= self::MAX_ATTEMPTS) {
                    $this->otpRepo->deleteByEmail($email);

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
        $existing = $this->otpRepo->findByEmail($email);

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
