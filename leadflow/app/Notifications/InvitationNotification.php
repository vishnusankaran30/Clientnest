<?php

namespace App\Notifications;

use App\Support\MailText;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class InvitationNotification extends Notification
{
    public function __construct(
        public readonly string $token,
        private readonly string $inviter,
        private readonly string $company,
        private readonly int $days,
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
        // Built from APP_URL, never from the request's Host header.
        $url = rtrim((string) config('app.url'), '/')
            .route('invitations.show', ['token' => $this->token], absolute: false);

        return (new MailMessage())
            ->subject('You are invited to join '.MailText::plain($this->company).' on '.config('app.name'))
            ->greeting('Hello,')
            ->line(MailText::plain($this->inviter).' invited you to join '.MailText::plain($this->company).' on '.config('app.name').'.')
            ->action('Accept invitation', $url)
            ->line('This link expires in '.$this->days.' days and can be used once.')
            ->line('If you were not expecting this, you can ignore this email.');
    }
}
