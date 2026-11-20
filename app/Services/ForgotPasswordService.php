<?php

namespace App\Services;

use App\Repositories\Contracts\PasswordOtpInterface;
use App\Repositories\Contracts\UserInterface;

class ForgotPasswordService
{
    public function __construct(
        private readonly UserInterface $userRepo,
        private readonly PasswordOtpInterface $passwordOtpRepo,
        private readonly OtpService $otpService,
    ) {}

    /**
     * Kirim OTP ke email untuk reset password.
     * Jika email tidak ditemukan, diam-diam tidak melakukan apa pun (security by obscurity).
     */
    public function sendOtp(array $data): void
    {
        $email = strtolower(trim($data['email']));

        if (! $this->userRepo->findByEmail($email)) {
            return;
        }

        $this->otpService->generateAndSend($email, 'forgot');
    }
}
