<?php

namespace App\Notifications;

use App\Mail\RegisterOtpMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class RegisterOtpNotification extends Notification implements ShouldQueue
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

    public function toMail(object $notifiable): RegisterOtpMail
    {
        return new RegisterOtpMail(
            email: $notifiable->email,
            name: $notifiable->name,
            otp: $this->otp,
            expiresInMinutes: $this->expiresInMinutes,
        );
    }
}
