<?php

namespace App\Console\Commands;

use App\Enums\DealStatus;
use App\Models\Deal;
use App\Notifications\RenewalReminderNotification;
use App\Support\ReminderRecipients;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;
use Throwable;

/** Daily: emails the owner 7 days before a deal's renewal date, once. */
class SendRenewalReminders extends Command
{
    private const DAYS_BEFORE = 7;

    protected $signature = 'deals:send-renewal-reminders';

    protected $description = 'Email deal owners about renewals due within 7 days';

    public function handle(): int
    {
        $sent = 0;

        Deal::query()
            ->where('status', '!=', DealStatus::Lost)
            ->whereNull('renewal_reminded_at')
            // A range, not "exactly 7 days": a missed run is caught up the next day.
            ->whereDate('renewal_date', '>=', today())
            ->whereDate('renewal_date', '<=', today()->addDays(self::DAYS_BEFORE))
            ->whereHas('customer')
            ->with(['customer.company', 'customer.owner', 'owner'])
            ->chunkById(100, function ($deals) use (&$sent) {
                foreach ($deals as $deal) {
                    $recipients = ReminderRecipients::for($deal);

                    if ($recipients->isEmpty()) {
                        continue;
                    }

                    try {
                        Notification::send($recipients, new RenewalReminderNotification($deal));
                        $deal->renewal_reminded_at = now(); // only after it was sent
                        $deal->save();
                        $sent++;
                    } catch (Throwable $e) {
                        report($e);
                    }
                }
            });

        $this->info("Sent {$sent} renewal reminder(s).");

        return self::SUCCESS;
    }
}
