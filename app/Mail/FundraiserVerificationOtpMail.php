<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class FundraiserVerificationOtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $email,
        public readonly string $otp,
        public readonly int $expiresInMinutes = 5,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            to: [$this->email],
            subject: trans('fundraiser.otp_subject'),
        );
    }

    public function content(): Content
    {
        return new Content(htmlString: sprintf(
            '<p>Gunakan kode OTP <strong>%s</strong> untuk verifikasi pengajuan penggalang dana Anda.</p><p>Kode berlaku %d menit.</p>',
            e($this->otp),
            $this->expiresInMinutes,
        ));
    }
}
