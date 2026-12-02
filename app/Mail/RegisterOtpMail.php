<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RegisterOtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $email,
        public readonly string $otp,
        public readonly int $expiresInMinutes = 5,
        public readonly ?string $name = null,
        public readonly string $context = 'register',
    ) {}

    public function envelope(): Envelope
    {
        $subject = $this->context === 'fundraiser'
            ? trans('fundraiser.otp_subject')
            : trans('auth.mail.register_otp_subject');
        if (! is_string($subject) || str_starts_with($subject, 'auth.')) {
            $subject = $this->context === 'fundraiser'
                ? 'Kode OTP Verifikasi Penggalang Dana - DonDu'
                : 'Kode OTP Pendaftaran - DonDu';
        }

        return new Envelope(
            to: [$this->email],
            subject: $subject,
        );
    }

    public function content(): Content
    {
        $subject = $this->context === 'fundraiser'
            ? trans('fundraiser.otp_subject')
            : trans('auth.mail.register_otp_subject');
        if (! is_string($subject) || str_starts_with($subject, 'auth.')) {
            $subject = $this->context === 'fundraiser'
                ? 'Kode OTP Verifikasi Penggalang Dana - DonDu'
                : 'Kode OTP Pendaftaran - DonDu';
        }

        $greeting = $this->email ? "Halo {$this->email}," : 'Halo,';

        $intro = $this->context === 'fundraiser'
            ? trans('fundraiser.otp_intro')
            : trans('auth.mail.register_otp_intro');
        if (! is_string($intro) || str_starts_with($intro, 'auth.')) {
            $intro = $this->context === 'fundraiser'
                ? 'Gunakan kode OTP berikut untuk memverifikasi email pada pengajuan penggalang dana Anda:'
                : 'Terima kasih telah mendaftar di DonDu. Gunakan kode OTP di bawah ini untuk melanjutkan:';
        }

        $expiry = trans('auth.mail.otp_expiry', ['minutes' => $this->expiresInMinutes]);
        if (! is_string($expiry) || str_starts_with($expiry, 'auth.')) {
            $expiry = "Kode ini akan kedaluwarsa dalam {$this->expiresInMinutes} menit.";
        }

        $warning = $this->context === 'fundraiser'
            ? trans('fundraiser.otp_warning')
            : trans('auth.mail.register_otp_warning');
        if (! is_string($warning) || str_starts_with($warning, 'auth.')) {
            $warning = $this->context === 'fundraiser'
                ? 'Jika Anda tidak mengajukan verifikasi penggalang dana, abaikan email ini. Jangan bagikan kode OTP kepada siapapun.'
                : 'Jika Anda tidak meminta pendaftaran akun, abaikan email ini. Kode OTP bersifat rahasia, jangan bagikan ke siapapun.';
        }

        $salutation = trans('auth.mail.salutation');
        if (! is_string($salutation) || str_starts_with($salutation, 'auth.')) {
            $salutation = 'Salam, Tim DonDu';
        }

        return new Content(htmlString: sprintf(
            <<<'HTML'
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>%s</title>
</head>
<body style="margin:0;padding:0;background-color:#f3f4f6;font-family:Arial,Helvetica,sans-serif;color:#1f2937;">
    <table role="presentation" width="100%%" cellspacing="0" cellpadding="0" style="background-color:#f3f4f6;padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%%" cellspacing="0" cellpadding="0" style="max-width:560px;background-color:#ffffff;border-radius:12px;overflow:hidden;">
                    <tr>
                        <td style="background-color:#0f766e;padding:24px;text-align:center;">
                            <h1 style="margin:0;color:#ffffff;font-size:24px;">DonDu</h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px 28px;">
                            <p style="margin:0 0 16px;font-size:16px;">%s</p>
                            <p style="margin:0 0 24px;font-size:15px;line-height:1.6;">%s</p>
                            <div style="margin:0 0 24px;padding:20px;background-color:#ecfdf5;border:1px solid #99f6e4;border-radius:8px;text-align:center;">
                                <p style="margin:0 0 8px;color:#475569;font-size:13px;">Kode OTP Anda</p>
                                <p style="margin:0;color:#0f766e;font-size:32px;font-weight:700;letter-spacing:8px;">%s</p>
                            </div>
                            <p style="margin:0 0 12px;color:#475569;font-size:14px;line-height:1.5;">%s</p>
                            <p style="margin:0;color:#b45309;font-size:14px;line-height:1.5;">%s</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:20px 28px;background-color:#f8fafc;text-align:center;">
                            <p style="margin:0;color:#64748b;font-size:12px;">%s</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
HTML,
            e($subject),
            e($greeting),
            e($intro),
            e($this->otp),
            e($expiry),
            e($warning),
            e($salutation),
        ));
    }
}
