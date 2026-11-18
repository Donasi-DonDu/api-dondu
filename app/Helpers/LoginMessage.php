<?php

namespace App\Helpers;

class LoginMessage
{
    public const SUCCESS = 'Login berhasil.';

    public const INVALID_CREDENTIALS = 'Email atau password salah.';

    public const ACCOUNT_INACTIVE = 'Akun Anda dinonaktifkan. Silakan hubungi admin.';

    /**
     * @return array<string, string>
     */
    public static function validation(): array
    {
        return [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 150 karakter.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
        ];
    }
}
