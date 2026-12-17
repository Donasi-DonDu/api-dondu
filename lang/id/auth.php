<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Authentication Language Lines
    |--------------------------------------------------------------------------
    |
    | The following language lines are used during authentication for various
    | messages that we need to display to the user. You are free to modify
    | these language lines according to your application's requirements.
    |
    */

    'email.empty' => 'Email tidak boleh kosong',
    'success' => 'Berhasil login',
    'failed' => 'Email atau password tidak sesuai',
    'not_found' => 'Akun tidak ditemukan',
    'google_failed' => 'Gagal login dengan Google. Silakan coba lagi.',
    'google_token_required' => 'Token Google wajib diisi.',
    'google_invalid_token' => 'Token Google tidak valid atau sudah kedaluwarsa.',
    'google_invalid_state' => 'Sesi OAuth Google tidak valid atau sudah kedaluwarsa.',
    'google_invalid_code' => 'Kode autentikasi Google tidak valid atau sudah kedaluwarsa.',
    'google_code_required' => 'Kode autentikasi Google wajib diisi.',
    'google_account_conflict' => 'Akun Google tidak dapat ditautkan karena email sudah terhubung ke akun lain.',
    'google_registration_required' => 'Lengkapi data diri untuk menyelesaikan pendaftaran.',
    'google_registration_completed' => 'Pendaftaran akun Google berhasil.',
    'google_password_reset_not_allowed' => 'Akun ini terdaftar melalui Google. Silakan masuk menggunakan Google.',
    'invalid_api_token' => 'Api token tidak valid',
    'refresh_success' => 'Token berhasil diperbarui.',
    'refresh_invalid' => 'Refresh token tidak valid atau sudah kedaluwarsa. Silakan login kembali.',
    'refresh_token_required' => 'Refresh token wajib diisi.',
    'access_token_required' => 'Token ini tidak dapat digunakan untuk mengakses endpoint ini.',
    'logout_success' => 'Berhasil logout',
    'logout_error' => 'Terjadi kesalahan! gagal logout, coba lagi nanti',
    'register_success' => 'Registrasi berhasil. Silakan masuk ke halaman login.',
    'register_failed' => 'Registrasi gagal, coba lagi',
    'register_otp_sent' => 'Jika email belum terdaftar, kode OTP telah dikirim.',
    'register_otp_verified' => 'Email berhasil diverifikasi. Silakan lengkapi data pendaftaran Anda.',
    'user_registered_with_google' => 'Email yang anda masukkan terdaftar di akun google',
    'verification' => 'Verifikasi email sudah terkirim',
    'password_reset' => 'Kode reset password sudah dikirim ke email anda',
    'password_reset_failed' => 'Gagal mengirim kode reset password, coba lagi nanti',
    'password_changed' => 'Password berhasil diubah',
    'password_change_failed' => 'Gagal mengubah password',

    'verify_success' => 'OTP berhasil diverifikasi. Silakan ubah password Anda.',
    'verify_failed' => 'Gagal verifikasi OTP, coba lagi nanti',

    'register_admin_success' => 'Berhasil register sebagai admin, menunggu approval...',
    'register_admin_failed' => 'Gagal register sebagai admin',

    'register_treasurer_success' => 'Berhasil register sebagai bendahara, menunggu approval...',
    'register_treasurer_failed' => 'Gagal register sebagai bendahara',

    'forgot_password_success' => 'Jika email terdaftar, kode OTP telah dikirim.',
    'forgot_password_failed' => 'Gagal mengirim kode reset password, coba lagi nanti',
    'verify_otp_success' => 'OTP berhasil diverifikasi. Silakan ubah password Anda.',
    'verify_otp_failed' => 'Gagal verifikasi OTP, coba lagi nanti',
    'reset_password_success' => 'Password berhasil diubah. Silakan masuk dengan password baru.',
    'reset_password_failed' => 'Gagal mengubah password, coba lagi nanti',

    // Specific error messages for validation/exceptions
    'unauthenticated' => 'Silakan login terlebih dahulu.',
    'invalid_credentials' => 'Email atau kata sandi salah.',
    'account_inactive' => 'Akun Anda tidak aktif. Silakan hubungi administrator.',
    'forbidden_admin' => 'Akses ditolak. Halaman ini khusus untuk Admin.',
    'forbidden_fundraiser' => 'Akses ditolak. Akun Anda belum terverifikasi sebagai Penggalang Dana.',
    'email_already_used' => 'Email sudah terdaftar.',
    'resend_too_soon' => 'Terlalu cepat meminta ulang OTP. Silakan tunggu sebentar.',
    'otp_sent' => 'Kode OTP telah dikirim ke :email.',
    'otp_verified' => 'OTP berhasil diverifikasi.',
    'invalid_registration_token' => 'Token registrasi tidak valid atau sudah kedaluwarsa.',
    'otp_invalid' => 'Kode OTP tidak valid atau sudah kedaluwarsa.',
    'otp_attempts_exhausted' => 'Percobaan OTP habis. Silakan minta kode baru.',
    'reset_session_expired' => 'Sesi reset kata sandi sudah kedaluwarsa. Silakan minta OTP baru.',
    'password_must_differ' => 'Kata sandi baru harus berbeda dari kata sandi lama.',
    'email_not_found' => 'Email tidak terdaftar.',

    // FormRequest validation messages
    'username_required' => 'Username wajib diisi.',
    'username_unique' => 'Username sudah digunakan.',
    'username_max' => 'Username maksimal 150 karakter.',
    'name_required' => 'Nama wajib diisi.',
    'name_min' => 'Nama minimal 2 karakter.',
    'name_max' => 'Nama maksimal 150 karakter.',
    'email_required' => 'Email wajib diisi.',
    'email_invalid' => 'Format email tidak valid.',
    'email_max' => 'Email maksimal 150 karakter.',
    'phone_required' => 'Nomor telepon wajib diisi.',
    'phone_invalid' => 'Format nomor telepon tidak valid.',
    'phone_max' => 'Nomor telepon maksimal 20 karakter.',
    'password_required' => 'Password wajib diisi.',
    'password_min' => 'Password minimal 8 karakter.',
    'password_confirmed' => 'Konfirmasi password tidak cocok.',
    'terms_required' => 'Syarat dan ketentuan harus disetujui.',
    'registration_token_required' => 'Token registrasi wajib diisi.',
    'reset_token_required' => 'Token reset wajib diisi.',
    'otp_required' => 'Kode OTP wajib diisi.',
    'otp_digits' => 'Kode OTP harus 6 digit angka.',

    // Mail messages
    'mail' => [
        'otp_subject' => 'Kode OTP Reset Password - DonDu',
        'register_otp_subject' => 'Kode OTP Pendaftaran - DonDu',
        'greeting' => 'Halo :name,',
        'register_greeting' => 'Halo,',
        'otp_intro' => 'Kami menerima permintaan untuk mereset kata sandi Anda. Gunakan kode OTP di bawah ini untuk melanjutkan:',
        'register_otp_intro' => 'Terima kasih telah mendaftar di DonDu. Gunakan kode OTP di bawah ini untuk melanjutkan:',
        'otp_expiry' => 'Kode ini akan kedaluwarsa dalam :minutes menit.',
        'otp_warning' => 'Jika Anda tidak meminta reset kata sandi, abaikan email ini. Kode OTP bersifat rahasia, jangan bagikan ke siapapun.',
        'register_otp_warning' => 'Jika Anda tidak meminta pendaftaran akun, abaikan email ini. Kode OTP bersifat rahasia, jangan bagikan ke siapapun.',
        'salutation' => 'Salam, Tim DonDu',
    ],
    'mail.otp_subject' => 'Kode OTP Reset Password - DonDu',
    'mail.register_otp_subject' => 'Kode OTP Pendaftaran - DonDu',
    'mail.greeting' => 'Halo :name,',
    'mail.register_greeting' => 'Halo,',
    'mail.otp_intro' => 'Kami menerima permintaan untuk mereset kata sandi Anda. Gunakan kode OTP di bawah ini untuk melanjutkan:',
    'mail.register_otp_intro' => 'Terima kasih telah mendaftar di DonDu. Gunakan kode OTP di bawah ini untuk melanjutkan:',
    'mail.otp_expiry' => 'Kode ini akan kedaluwarsa dalam :minutes menit.',
    'mail.otp_warning' => 'Jika Anda tidak meminta reset kata sandi, abaikan email ini. Kode OTP bersifat rahasia, jangan bagikan ke siapapun.',
    'mail.register_otp_warning' => 'Jika Anda tidak meminta pendaftaran akun, abaikan email ini. Kode OTP bersifat rahasia, jangan bagikan ke siapapun.',
    'mail.salutation' => 'Salam, Tim DonDu',

    // Password changed notification messages
    'notification.password_changed.subject' => 'Kata sandi Anda berhasil diubah',
    'notification.password_changed.greeting' => 'Halo :name,',
    'notification.password_changed.body' => 'Kata sandi Anda telah berhasil diperbarui.',
    'notification.password_changed.warning' => 'Jika Anda tidak meminta perubahan kata sandi, segera hubungi tim keamanan kami.',
    'notification.password_changed.salutation' => 'Salam hangat, Tim DonDu',
];
