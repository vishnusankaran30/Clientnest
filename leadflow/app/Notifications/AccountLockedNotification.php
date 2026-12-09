<?php

namespace App\Notifications;

use App\Support\MailText;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AccountLockedNotification extends Notification
{
    public function __construct(private readonly int $minutes)
    {
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage())
            ->subject('Your '.config('app.name').' account was temporarily locked')
            ->greeting('Hello '.MailText::plain($notifiable->name).',')
            ->line('We locked your account for '.$this->minutes.' minutes after repeated failed sign-in attempts.')
            ->line('If this was you, simply wait and try again with the correct password.')
            ->line('If it was not you, someone may be trying to guess your password. Use a strong, unique password and enable two-factor authentication in your security settings.');
    }
}
