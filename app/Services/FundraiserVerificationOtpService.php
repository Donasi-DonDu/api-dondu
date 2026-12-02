<?php

namespace App\Services;

use App\Contracts\TransactionManagerInterface;
use App\Models\User;
use App\Notifications\FundraiserVerificationOtpNotification;
use App\Repositories\Contracts\OtpInterface;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

class FundraiserVerificationOtpService
{
    private const OTP_PURPOSE = 'fundraiser_verification';

    private const OTP_TTL_MINUTES = 5;

    private const MAX_ATTEMPTS = 5;

    private const RESEND_COOLDOWN_SECONDS = 60;

    public function __construct(
        private readonly OtpInterface $otpRepository,
        private readonly TransactionManagerInterface $transactionManager,
    ) {}

    /**
     * @return array{email: string, otp_expires_at: string}
     *
     * @throws TooManyRequestsHttpException
     */
    public function send(User $user): array
    {
        $email = strtolower(trim($user->email));
        $existing = $this->otpRepository->findByEmail($email, self::OTP_PURPOSE);

        if ($existing !== null && $existing->sent_at !== null) {
            $cooldownEndsAt = $existing->sent_at->copy()->addSeconds(self::RESEND_COOLDOWN_SECONDS);

            if (now()->lessThan($cooldownEndsAt)) {
                throw new TooManyRequestsHttpException(
                    $cooldownEndsAt->diffInSeconds(now()),
                    trans('fundraiser.otp_resend_too_soon')
                );
            }
        }

        return $this->transactionManager->run(function () use ($email): array {
            $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $otpRecord = $this->otpRepository->store($email, [
                'purpose' => self::OTP_PURPOSE,
                'otp' => Hash::make($otp),
                'attempts' => 0,
                'sent_at' => now(),
                'expires_at' => now()->addMinutes(self::OTP_TTL_MINUTES),
                'verified_at' => null,
            ]);

            Notification::route('mail', $email)
                ->notify(new FundraiserVerificationOtpNotification($otp, self::OTP_TTL_MINUTES));

            return [
                'email' => $email,
                'otp_expires_at' => $otpRecord->expires_at->toISOString(),
            ];
        });
    }

    /**
     * @throws ValidationException
     * @throws TooManyRequestsHttpException
     */
    public function verify(User $user, string $otp): void
    {
        $email = strtolower(trim($user->email));
        $record = $this->otpRepository->findByEmail($email, self::OTP_PURPOSE);

        if ($record === null || $record->verified_at !== null || $record->expires_at->isPast()) {
            throw ValidationException::withMessages([
                'otp' => trans('fundraiser.otp_invalid'),
            ]);
        }

        if (! Hash::check($otp, $record->otp)) {
            $attempts = $this->otpRepository->incrementAttempts($record);

            if ($attempts >= self::MAX_ATTEMPTS) {
                $this->otpRepository->deleteByEmail($email, self::OTP_PURPOSE);

                throw new TooManyRequestsHttpException(
                    null,
                    trans('fundraiser.otp_attempts_exhausted')
                );
            }

            throw ValidationException::withMessages([
                'otp' => trans('fundraiser.otp_invalid'),
            ]);
        }

        $this->transactionManager->run(function () use ($record): void {
            $this->otpRepository->update($record, ['verified_at' => now()]);
        });
    }
}
