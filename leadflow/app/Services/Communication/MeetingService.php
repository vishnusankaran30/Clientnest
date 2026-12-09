<?php

namespace App\Services\Communication;

use App\Enums\CallChannel;
use App\Enums\MeetingStatus;
use App\Mail\MeetingInvitation;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\Meeting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class MeetingService
{
    public function __construct(
        private readonly CallLogService $calls,
        private readonly CommunicationActivity $activity,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data  validated by StoreMeetingRequest
     */
    public function schedule(User $user, Lead|Customer $subject, array $data): Meeting
    {
        return DB::transaction(function () use ($user, $subject, $data) {
            $meeting = new Meeting([
                'title' => $data['meeting_title'],
                'scheduled_at' => $data['scheduled_at'],
                'duration_minutes' => (int) $data['duration_minutes'],
            ]);
            $meeting->company_id = $subject->company_id;
            $meeting->user_id = $user->id;
            $meeting->meetable()->associate($subject);
            // Anyone with the link can join a Jitsi room, so it must be unguessable.
            $meeting->meeting_link = 'https://meet.jit.si/ClientNest-'.Str::random(32);
            $meeting->save();

            $when = $meeting->scheduled_at->format('d M Y, H:i');
            $this->calls->record($user, $subject, [
                'channel' => CallChannel::Video,
                'notes' => "{$meeting->title} (scheduled for {$when})",
            ]);
            $this->activity->log($user, $subject, "Video meeting \"{$meeting->title}\" scheduled for {$when}");

            return $meeting;
        });
    }

    public function sendInvitation(User $user, Meeting $meeting, string $email): void
    {
        Mail::to($email)->send(new MeetingInvitation($meeting, $user));

        $this->activity->log($user, $meeting->meetable, "Invitation for \"{$meeting->title}\" emailed to {$email}");
    }

    public function cancel(User $user, Meeting $meeting): void
    {
        if ($meeting->status !== MeetingStatus::Scheduled) {
            return;
        }

        $meeting->update(['status' => MeetingStatus::Cancelled]);
        $this->activity->log($user, $meeting->meetable, "Meeting \"{$meeting->title}\" cancelled");
    }
}
