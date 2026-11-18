<?php

namespace App\Helpers;

class RegisterMessage
{
    public const SUCCESS = 'Registrasi berhasil. Silakan masuk ke halaman login.';

    public const EMAIL_ALREADY_USED = 'Email sudah dipakai.';

    /**
     * @return array<string, string>
     */
    public static function validation(): array
    {
        return [
            'username.required' => 'Username wajib diisi.',
            'name.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            // 'phone.required' => 'Nomor telepon wajib diisi.',
            'phone.regex' => 'Format nomor telepon tidak valid.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'terms.accepted' => 'Syarat dan ketentuan harus disetujui.',
        ];
    }
}
