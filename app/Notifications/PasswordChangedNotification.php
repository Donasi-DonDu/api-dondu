<?php

namespace App\Notifications;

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
            ->subject(trans('auth.notification.password_changed.subject'))
            ->greeting(trans('auth.notification.password_changed.greeting', ['name' => $notifiable->name]))
            ->line(trans('auth.notification.password_changed.body'))
            ->line(trans('auth.notification.password_changed.warning'))
            ->salutation(trans('auth.notification.password_changed.salutation'));
    }
}
