<?php

namespace App\Services;

use App\Repositories\Contracts\PasswordOtpInterface;
use App\Repositories\Contracts\UserInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class RegisterService
{
    public function __construct(
        private readonly UserInterface $userRepo,
        private readonly PasswordOtpInterface $passwordOtpRepo,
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
        return DB::transaction(function () use ($data) {
            $email = strtolower(trim($data['email']));
            $registrationToken = $data['registration_token'];

            $otpRecord = $this->passwordOtpRepo->findByEmail($email);

            if (! $otpRecord || ! Hash::check($registrationToken, $otpRecord->reset_token)) {
                throw ValidationException::withMessages([
                    'registration_token' => trans('auth.invalid_registration_token'),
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

            $this->passwordOtpRepo->deleteByEmail($email);

            return [
                'user' => $user,
            ];
        });
    }
}
