<?php

namespace App\Notifications;

use App\Models\FollowUp;
use App\Support\MailText;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

class FollowUpReminderNotification extends Notification
{
    private const MAX_LISTED = 20;

    /**
     * @param  Collection<int, FollowUp>  $followUps  with their followable loaded
     */
    public function __construct(public readonly Collection $followUps)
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
        $overdue = $this->followUps->filter->isOverdue()->count();
        $today = $this->followUps->count() - $overdue;

        $mail = (new MailMessage())
            ->subject("Follow-ups: {$today} today, {$overdue} overdue")
            ->greeting('Good morning,')
            ->line("You have {$today} follow-up(s) due today and {$overdue} overdue.");

        foreach ($this->followUps->take(self::MAX_LISTED) as $followUp) {
            $mail->line($followUp->due_at->format('d M H:i').' · '
                .MailText::plain($followUp->followable->name).' · '.MailText::plain($followUp->title));
        }

        if ($this->followUps->count() > self::MAX_LISTED) {
            $mail->line('…and '.($this->followUps->count() - self::MAX_LISTED).' more.');
        }

        return $mail->action('Open '.config('app.name'), rtrim((string) config('app.url'), '/').route('dashboard', absolute: false));
    }
}
