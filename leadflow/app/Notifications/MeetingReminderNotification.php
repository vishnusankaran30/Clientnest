<?php

namespace App\Notifications;

use App\Models\Meeting;
use App\Support\MailText;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MeetingReminderNotification extends Notification
{
    public function __construct(public readonly Meeting $meeting)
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
            ->subject('Meeting at '.$this->meeting->scheduled_at->format('H:i'))
            ->greeting('Reminder')
            ->line(MailText::plain($this->meeting->title).' with '.MailText::plain($this->meeting->meetable->name)
                .' starts at '.$this->meeting->scheduled_at->format('d M Y, H:i').' ('.config('app.timezone').').')
            ->action('Join the meeting', $this->meeting->meeting_link);
    }
}
