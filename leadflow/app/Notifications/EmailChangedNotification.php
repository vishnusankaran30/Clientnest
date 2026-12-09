<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Sent to the OLD address after an email change. */
class EmailChangedNotification extends Notification
{
    public function __construct(private readonly string $newEmail)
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
            ->subject('Your '.config('app.name').' email address was changed')
            ->line('The email address on your '.config('app.name').' account was changed to '.$this->newEmail.'.')
            ->line('If this was you, no action is needed.')
            ->line('If it was not you, contact your company administrator immediately.');
    }
}
