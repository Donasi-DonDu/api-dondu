<?php

namespace App\Helpers;

class ForgotPasswordMessage
{
    public const SUCCESS = 'Kode OTP telah dikirim ke email Anda.';

    public const RESEND_TOO_SOON = 'Tunggu 1 menit sebelum meminta kode OTP lagi.';

    public const MAIL_SUBJECT = 'Kode OTP Reset Password DonDu';

    public const MAIL_INTRO = 'Gunakan kode OTP berikut untuk mereset password akun DonDu Anda.';

    public const MAIL_WARNING = 'Jangan bagikan kode ini kepada siapa pun, termasuk pihak DonDu.';

    public const MAIL_SALUTATION = 'Salam, Tim DonDu';

    public const DEBUG_OTP_LOG = 'Password reset OTP generated.';

    public static function mailGreeting(string $name): string
    {
        return "Halo, {$name}!";
    }

    public static function mailExpiry(int $minutes): string
    {
        return "Kode ini berlaku selama {$minutes} menit.";
    }

    /**
     * @return array<string, string>
     */
    public static function validation(): array
    {
        return [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 150 karakter.',
        ];
    }
}
