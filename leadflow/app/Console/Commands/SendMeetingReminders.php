<?php

namespace App\Console\Commands;

use App\Enums\MeetingStatus;
use App\Models\Meeting;
use App\Notifications\MeetingReminderNotification;
use Illuminate\Console\Command;
use Throwable;

/** Emails the person who scheduled a meeting, once, within 30 minutes of the start. */
class SendMeetingReminders extends Command
{
    protected $signature = 'meetings:send-reminders';

    protected $description = 'Email hosts about meetings starting within 30 minutes';

    public function handle(): int
    {
        $sent = 0;

        $meetings = Meeting::query()
            ->where('status', MeetingStatus::Scheduled)
            ->whereNull('reminded_at')
            ->whereBetween('scheduled_at', [now(), now()->addMinutes(30)])
            ->with(['user', 'meetable'])
            ->get();

        foreach ($meetings as $meeting) {
            $host = $meeting->user;

            // The host may have been deactivated or lost access since scheduling.
            if (! $host?->isActive() || ! $host->hasVerifiedEmail() || ! $meeting->meetable || ! $host->can('view', $meeting->meetable)) {
                continue;
            }

            try {
                $host->notify(new MeetingReminderNotification($meeting));
                $meeting->forceFill(['reminded_at' => now()])->save();
                $sent++;
            } catch (Throwable $e) {
                report($e); // tried again next minute
            }
        }

        $this->info("Sent {$sent} meeting reminder(s).");

        return self::SUCCESS;
    }
}
