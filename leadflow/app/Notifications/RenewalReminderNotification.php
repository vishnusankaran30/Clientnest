<?php

namespace App\Notifications;

use App\Models\Deal;
use App\Support\MailText;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RenewalReminderNotification extends Notification
{
    public function __construct(public readonly Deal $deal)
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
        $customer = MailText::plain($this->deal->customer->name);
        $date = $this->deal->renewal_date->format('d M Y');

        return (new MailMessage())
            ->subject("Renewal coming up on {$date}")
            ->line("{$customer}: \"".MailText::plain($this->deal->title)."\" renews on {$date}.")
            ->line('Amount: '.number_format((float) $this->deal->amount, 2))
            ->action('Open customer', rtrim((string) config('app.url'), '/')
                .route('customers.show', [$this->deal->customer_id, 'tab' => 'deals'], absolute: false));
    }
}
