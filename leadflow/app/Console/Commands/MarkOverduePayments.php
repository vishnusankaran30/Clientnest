<?php

namespace App\Console\Commands;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Notifications\OverduePaymentsNotification;
use App\Support\ReminderRecipients;
use Illuminate\Console\Command;
use Throwable;

/** Daily. Each payment is reported once: when it turns from pending to overdue. */
class MarkOverduePayments extends Command
{
    protected $signature = 'payments:mark-overdue';

    protected $description = 'Mark unpaid payments past their due date and email the owners';

    public function handle(): int
    {
        $marked = collect();

        Payment::query()
            ->where('status', PaymentStatus::Pending)
            ->where('due_date', '<', today())
            ->whereHas('deal.customer') // skips deleted customers
            ->with(['deal.customer.company', 'deal.customer.owner', 'deal.owner'])
            ->chunkById(100, function ($payments) use ($marked) {
                foreach ($payments as $payment) {
                    $payment->status = PaymentStatus::Overdue;
                    $payment->save();
                    $marked->push($payment);
                }
            });

        // One email per person, not one per payment.
        $inbox = [];

        foreach ($marked as $payment) {
            foreach (ReminderRecipients::for($payment->deal) as $user) {
                $inbox[$user->id]['user'] = $user;
                $inbox[$user->id]['payments'][] = $payment;
            }
        }

        foreach ($inbox as $mail) {
            try {
                $mail['user']->notify(new OverduePaymentsNotification(collect($mail['payments'])));
            } catch (Throwable $e) {
                report($e); // one bad address must not stop the others
            }
        }

        $this->info("Marked {$marked->count()} payment(s) overdue.");

        return self::SUCCESS;
    }
}
