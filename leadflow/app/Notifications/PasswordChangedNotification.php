<?php

namespace App\Notifications;

use App\Support\MailText;
use Carbon\CarbonInterface;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PasswordChangedNotification extends Notification
{
    public function __construct(
        private readonly string $ip,
        private readonly CarbonInterface $at,
    ) {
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
            ->subject('Your '.config('app.name').' password was changed')
            ->greeting('Hello '.MailText::plain($notifiable->name).',')
            ->line('The password for your account was just changed.')
            ->line('Time: '.$this->at->toDayDateTimeString().' ('.$this->at->timezoneName.')')
            ->line('IP address: '.$this->ip)
            ->line('If this was you, no action is needed.')
            ->line('If it was not you, reset your password immediately using "Forgot password" on the sign-in page.');
    }
}
