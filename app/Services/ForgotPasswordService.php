<?php

namespace App\Services;

class ForgotPasswordService
{
    public function __construct(
        private readonly OtpService $otpService,
    ) {}

    public function sendOtp(array $data): void
    {
        $email = strtolower(trim((string) $data['email']));

        $this->otpService->generateAndSend($email);
    }
}
