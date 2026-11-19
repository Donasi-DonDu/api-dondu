<?php

namespace App\Helpers;

class VerifyOtpMessage
{
    public const SUCCESS = 'OTP berhasil diverifikasi. Silakan ubah password Anda.';

    public const OTP_INVALID = 'Kode OTP salah atau sudah kedaluwarsa.';

    public const ATTEMPTS_EXHAUSTED = 'Percobaan habis. Silakan ulangi proses lupa password.';

    /**
     * @return array<string, string>
     */
    public static function validation(): array
    {
        return [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 150 karakter.',
            'otp.required' => 'Kode OTP wajib diisi.',
            'otp.digits' => 'Kode OTP harus 6 digit angka.',
        ];
    }
}
