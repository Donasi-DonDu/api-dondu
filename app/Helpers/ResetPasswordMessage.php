<?php

namespace App\Helpers;

class ResetPasswordMessage
{
    public const SUCCESS = 'Password berhasil diubah. Silakan masuk dengan password baru.';

    public const SESSION_EXPIRED = 'Sesi kedaluwarsa. Silakan ulangi dari lupa password.';

    public const PASSWORD_MUST_DIFFER = 'Password baru harus berbeda dari password lama.';

    public const MAIL_SUBJECT = 'Password Akun DonDu Telah Diubah';

    public const MAIL_BODY = 'Password akun DonDu Anda baru saja diubah.';

    public const MAIL_WARNING = 'Jika ini bukan Anda, segera hubungi admin DonDu.';

    public const MAIL_SALUTATION = 'Salam, Tim DonDu';

    public static function mailGreeting(string $name): string
    {
        return "Halo, {$name}!";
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
            'reset_token.required' => 'Token reset wajib diisi.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ];
    }
}
