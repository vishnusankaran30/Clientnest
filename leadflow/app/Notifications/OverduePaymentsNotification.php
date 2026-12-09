<?php

namespace App\Notifications;

use App\Models\Payment;
use App\Support\MailText;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

class OverduePaymentsNotification extends Notification
{
    private const MAX_LISTED = 20;

    /**
     * @param  Collection<int, Payment>  $payments  with deal.customer loaded
     */
    public function __construct(public readonly Collection $payments)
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
        $count = $this->payments->count();
        $mail = (new MailMessage())
            ->subject("{$count} payment(s) now overdue")
            ->line('These payments have passed their due date:');

        foreach ($this->payments->take(self::MAX_LISTED) as $payment) {
            $mail->line(MailText::plain($payment->deal->customer->name).' · '
                .number_format((float) $payment->amount, 2).' · due '.$payment->due_date->format('d M Y'));
        }

        if ($count > self::MAX_LISTED) {
            $mail->line('…and '.($count - self::MAX_LISTED).' more.');
        }

        return $mail->action('Open customers', rtrim((string) config('app.url'), '/').route('customers.index', absolute: false));
    }
}
