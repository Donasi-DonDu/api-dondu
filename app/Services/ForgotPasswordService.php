<?php

namespace App\Services;

class ForgotPasswordService
{
    public function __construct(
        private readonly OtpService $otpService,
    ) {}

    /**
     * Kirim OTP ke email untuk reset password.
     *
     * @param  array<string, mixed>  $data
     */
    public function sendOtp(array $data): void
    {
        $email = strtolower(trim((string) $data['email']));

        $this->otpService->generateAndSend($email);
    }
}
