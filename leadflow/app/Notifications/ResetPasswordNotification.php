<?php

namespace App\Notifications;

use App\Support\MailText;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordNotification extends Notification
{
    public function __construct(
        public readonly string $token,
        private readonly int $minutes,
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
            ->subject('Reset your '.config('app.name').' password')
            ->greeting('Hello '.MailText::plain($notifiable->name).',')
            ->line('We received a request to reset the password for your account.')
            ->action('Reset password', $this->url($notifiable->email))
            ->line('This link expires in '.$this->minutes.' minutes and can be used once.')
            ->line('If you did not ask for this, ignore this email. Your password has not changed.');
    }

    /**
     * Built from APP_URL, never from the request's Host header, which an attacker
     * could forge to point the emailed link at their own site.
     */
    public function url(string $email): string
    {
        $path = route('password.reset', ['token' => $this->token, 'email' => $email], absolute: false);

        return rtrim((string) config('app.url'), '/').$path;
    }
}
