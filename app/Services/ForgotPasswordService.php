<?php

namespace App\Services;

use App\Notifications\ResetPasswordOtpNotification;
use App\Repositories\Contracts\PasswordOtpInterface;
use App\Repositories\Contracts\UserInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

class ForgotPasswordService
{
    private const OTP_LENGTH = 6;

    private const OTP_TTL_MINUTES = 5;

    private const RESEND_COOLDOWN_SECONDS = 60;

    public function __construct(
        private readonly UserInterface $userRepo,
        private readonly PasswordOtpInterface $passwordOtpRepo,
    ) {}

    /**
     * @param  array{email: string}  $data
     *
     * @throws TooManyRequestsHttpException permintaan OTP terlalu cepat (429)
     */
    public function sendOtp(array $data): void
    {
        DB::transaction(function () use ($data) {
            $email = $data['email'];

            $user = $this->userRepo->findByEmail($email);

            if (! $user) {
                return;
            }

            $this->ensureResendIsAllowed($email);

            $otp = $this->generateOtp();

            $this->passwordOtpRepo->store($email, [
                'otp' => Hash::make($otp),
                'attempts' => 0,
                'sent_at' => now(),
                'expires_at' => now()->addMinutes(self::OTP_TTL_MINUTES),
                'verified_at' => null,
                'reset_token' => null,
                'reset_token_expires_at' => null,
            ]);

            $user->notify(new ResetPasswordOtpNotification($otp, self::OTP_TTL_MINUTES));

            if (app()->isLocal()) {
                Log::debug('Password reset OTP generated.', [
                    'email' => $email,
                    'otp' => $otp,
                ]);
            }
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
