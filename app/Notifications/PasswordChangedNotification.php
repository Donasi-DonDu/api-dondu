<?php

namespace App\Notifications;

use App\Helpers\ResetPasswordMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PasswordChangedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(ResetPasswordMessage::MAIL_SUBJECT)
            ->greeting(ResetPasswordMessage::mailGreeting($notifiable->name))
            ->line(ResetPasswordMessage::MAIL_BODY)
            ->line(ResetPasswordMessage::MAIL_WARNING)
            ->salutation(ResetPasswordMessage::MAIL_SALUTATION);
    }
}
