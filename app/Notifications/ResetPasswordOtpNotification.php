<?php

namespace App\Notifications;

use App\Mail\ResetPasswordOtpMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class ResetPasswordOtpNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $otp,
        public readonly int $expiresInMinutes,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): ResetPasswordOtpMail
    {
        return new ResetPasswordOtpMail(
            email: $notifiable->email,
            name: $notifiable->name,
            otp: $this->otp,
            expiresInMinutes: $this->expiresInMinutes,
        );
    }
}
