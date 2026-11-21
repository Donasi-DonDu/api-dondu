<?php

namespace App\Services;

use App\Repositories\Contracts\OtpInterface;
use App\Repositories\Contracts\UserInterface;
use Illuminate\Validation\ValidationException;

class ForgotPasswordService
{
    public function __construct(
        private readonly UserInterface $userRepo,
        private readonly OtpInterface $otpRepo,
        private readonly OtpService $otpService,
    ) {}

    /**
     * Kirim OTP ke email untuk reset password.
     * Jika email tidak ditemukan, lempar ValidationException.
     */
    public function sendOtp(array $data): void
    {
        $email = strtolower(trim($data['email']));

        if (! $this->userRepo->findByEmail($email)) {
            throw ValidationException::withMessages([
                'email' => trans('auth.email_not_found'),
            ]);
        }

        $this->otpService->generateAndSend($email, 'forgot');
    }
}
