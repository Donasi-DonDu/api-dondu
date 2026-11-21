<?php

namespace App\Services;

use App\Contracts\TransactionManagerInterface;
use App\Repositories\Contracts\OtpInterface;
use App\Repositories\Contracts\ResetTokenInterface;
use App\Repositories\Contracts\UserInterface;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class RegisterService
{
    public function __construct(
        private readonly UserInterface $userRepo,
        private readonly OtpInterface $otpRepo,
        private readonly ResetTokenInterface $resetTokenRepo,
        private readonly TransactionManagerInterface $transactionManager,
        private readonly OtpService $otpService,
    ) {}

    /**
     * Step 1: Kirim OTP ke email untuk verifikasi.
     */
    public function step1Email(array $data): array
    {
        return $this->otpService->generateAndSend($data['email'], 'register');
    }

    /**
     * Step 2: Verifikasi OTP, return registration_token.
     */
    public function step2Otp(string $email, string $otp): array
    {
        return $this->otpService->verify($email, $otp, 'register');
    }

    /**
     * Step 3: Lengkapi data dan buat akun user.
     */
    public function step3Complete(array $data): array
    {
        return $this->transactionManager->run(function () use ($data) {
            $email = strtolower(trim($data['email']));
            $registrationToken = $data['registration_token'];

            $otpRecord = $this->otpRepo->findByEmail($email);
            $resetTokenRecord = $this->resetTokenRepo->findByEmail($email);

            if (! $otpRecord || ! $resetTokenRecord || ! Hash::check($registrationToken, $resetTokenRecord->token)) {
                throw ValidationException::withMessages([
                    'registration_token' => trans('auth.invalid_registration_token'),
                ]);
            }

            // Verify OTP was actually verified
            if ($otpRecord->verified_at === null) {
                throw ValidationException::withMessages([
                    'registration_token' => trans('auth.invalid_registration_token'),
                ]);
            }

            // Verify reset token hasn't expired (using auth.passwords.users.expire config)
            $tokenExpiryMinutes = config('auth.passwords.users.expire', 60);
            $createdAt = $resetTokenRecord->created_at instanceof CarbonInterface
                ? $resetTokenRecord->created_at
                : Carbon::parse($resetTokenRecord->created_at);
            if ($createdAt->addMinutes($tokenExpiryMinutes)->isPast()) {
                throw ValidationException::withMessages([
                    'registration_token' => trans('auth.reset_session_expired'),
                ]);
            }

            $user = $this->userRepo->create([
                'username' => $data['username'] ?? null,
                'name' => $data['name'],
                'email' => $email,
                'phone' => $data['phone'] ?? null,
                'password' => Hash::make($data['password']),
                'role' => 'user',
                'email_verified_at' => now(),
            ]);

            $this->otpRepo->deleteByEmail($email);
            $this->resetTokenRepo->deleteByEmail($email);

            return [
                'user' => $user,
            ];
        });
    }
}
