<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\User;
use App\Notifications\FollowUpReminderNotification;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Throwable;

/**
 * Daily digest. Each user gets follow-ups on their own leads and customers; admins also
 * get those on unassigned leads, so nothing is silently forgotten.
 */
class SendFollowUpReminders extends Command
{
    protected $signature = 'follow-ups:send-reminders';

    protected $description = 'Email users their due and overdue follow-ups';

    public function handle(): int
    {
        $sent = 0;

        User::query()
            ->whereNull('deactivated_at')
            ->whereNotNull('email_verified_at')
            ->chunkById(100, function ($users) use (&$sent) { // 100 at a time saves memory
                foreach ($users as $user) {
                    $followUps = $this->dueFor($user);

                    if ($followUps->isEmpty()) {
                        continue;
                    }

                    try {
                        $user->notify(new FollowUpReminderNotification($followUps));
                        $sent++;
                    } catch (Throwable $e) {
                        report($e); // one bad address must not stop the others
                    }
                }
            });

        $this->info("Sent {$sent} reminder email(s).");

        return self::SUCCESS;
    }

    private function dueFor(User $user)
    {
        return FollowUp::query()
            ->whereNull('completed_at')
            ->where('due_at', '<=', today()->endOfDay())
            ->whereHasMorph('followable', [Lead::class, Customer::class], function (Builder $subject, string $type) use ($user) {
                $owner = $type === Lead::class ? 'assigned_to' : 'owner_id';

                $subject->where('company_id', $user->company_id)
                    ->where(function (Builder $query) use ($user, $owner) {
                        $query->where($owner, $user->id);

                        if ($user->isAdmin()) {
                            $query->orWhereNull($owner);
                        }
                    });
            })
            ->with('followable')
            ->orderBy('due_at')
            ->get();
    }
}
