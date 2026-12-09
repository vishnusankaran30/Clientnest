<?php

namespace App\Notifications;

use App\Support\MailText;
use Carbon\CarbonInterface;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewDeviceLoginNotification extends Notification
{
    public function __construct(
        private readonly string $ip,
        private readonly string $device,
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
            ->subject('New sign-in to your '.config('app.name').' account')
            ->greeting('Hello '.MailText::plain($notifiable->name).',')
            ->line('We noticed a sign-in from a device or location we have not seen before.')
            ->line('Time: '.$this->at->toDayDateTimeString().' ('.$this->at->timezoneName.')')
            ->line('IP address: '.$this->ip)
            ->line('Device: '.($this->device !== '' ? MailText::plain($this->device) : 'Unknown'))
            ->line('If this was you, no action is needed. If not, change your password immediately and review your security settings.');
    }
}
