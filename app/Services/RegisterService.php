<?php

namespace App\Services;

use App\Contracts\TransactionManagerInterface;
use App\Notifications\RegisterOtpNotification;
use App\Repositories\Contracts\OtpInterface;
use App\Repositories\Contracts\RegistrationTokenInterface;
use App\Repositories\Contracts\UserInterface;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

class RegisterService
{
    private const OTP_LENGTH = 6;

    private const OTP_TTL_MINUTES = 5;

    private const MAX_ATTEMPTS = 5;

    private const RESEND_COOLDOWN_SECONDS = 60;

    private const REGISTRATION_TOKEN_TTL_MINUTES = 30;

    public function __construct(
        private readonly UserInterface $userRepo,
        private readonly OtpInterface $otpRepo,
        private readonly RegistrationTokenInterface $registrationTokenRepo,
        private readonly TransactionManagerInterface $transactionManager,
    ) {}

    /**
     * Generate dan kirim OTP pendaftaran ke email.
     *
     * @throws ValidationException
     * @throws TooManyRequestsHttpException
     */
    public function sendOtp(string $email): array
    {
        return $this->transactionManager->run(function () use ($email) {
            $email = strtolower(trim($email));

            if ($this->userRepo->findByEmail($email)) {
                throw ValidationException::withMessages([
                    'email' => trans('auth.email_already_used'),
                ]);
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

            // Kirim via Notification system
            Notification::route('mail', $email)
                ->notify(new RegisterOtpNotification($otp, self::OTP_TTL_MINUTES));

            if (app()->isLocal()) {
                Log::debug('Registration OTP generated.', ['email' => $email, 'otp' => $otp]);
            }

            return [
                'email' => $email,
                'otp_expires_at' => $otpRecord->expires_at->toISOString(),
            ];
        });
    }

    /**
     * Verifikasi kode OTP pendaftaran dan terbitkan token registrasi sementara.
     *
     * @throws ValidationException
     * @throws TooManyRequestsHttpException
     */
    public function verifyOtp(string $email, string $otp): array
    {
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

        return $this->transactionManager->run(function () use ($email, $record) {
            $token = Str::random(64);

            $this->otpRepo->update($record, [
                'verified_at' => now(),
            ]);

            $this->registrationTokenRepo->store($email, $token);

            return [
                'email' => $email,
                'registration_token' => $token,
                'expires_at' => now()->addMinutes(self::REGISTRATION_TOKEN_TTL_MINUTES)->toISOString(),
            ];
        });
    }

    /**
     * Registrasi user baru menggunakan token registrasi sementara.
     *
     * @throws ValidationException
     */
    public function register(array $data): array
    {
        return $this->transactionManager->run(function () use ($data) {
            $tokenRecord = $this->registrationTokenRepo->findByToken($data['registration_token']);

            if (! $tokenRecord || Carbon::parse($tokenRecord->created_at)->addMinutes(self::REGISTRATION_TOKEN_TTL_MINUTES)->isPast()) {
                throw ValidationException::withMessages([
                    'registration_token' => trans('auth.invalid_registration_token'),
                ]);
            }

            if (! empty($data['email']) && strtolower(trim($data['email'])) !== strtolower(trim($tokenRecord->email))) {
                throw ValidationException::withMessages([
                    'registration_token' => trans('auth.invalid_registration_token'),
                ]);
            }

            $email = strtolower(trim($tokenRecord->email));

            if ($this->userRepo->findByEmail($email)) {
                throw ValidationException::withMessages([
                    'email' => trans('auth.email_already_used'),
                ]);
            }

            $user = $this->userRepo->create([
                'name' => $data['name'],
                'email' => $email,
                'phone' => $data['phone'],
                'password' => Hash::make($data['password']),
                'role' => 'user',
                'email_verified_at' => now(),
            ]);

            $this->registrationTokenRepo->deleteByToken($data['registration_token']);
            $this->otpRepo->deleteByEmail($email);

            return [
                'user' => $user,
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
