<?php

namespace App\Services\Communication;

use App\Enums\CallChannel;
use App\Enums\CallOutcome;
use App\Models\CallLog;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\User;
use App\Services\Leads\FollowUpService;
use Illuminate\Support\Facades\DB;

class CallLogService
{
    public function __construct(
        private readonly CommunicationActivity $activity,
        private readonly FollowUpService $followUps,
    ) {
    }

    /**
     * A phone call, with an optional follow-up. All or nothing.
     *
     * @param  array<string, mixed>  $data  validated by StoreCallLogRequest
     */
    public function logCall(User $user, Lead|Customer $subject, array $data): CallLog
    {
        return DB::transaction(function () use ($user, $subject, $data) {
            $outcome = CallOutcome::from($data['outcome']);

            $call = $this->record($user, $subject, [
                'phone' => $data['phone'],
                'channel' => CallChannel::Phone,
                'outcome' => $outcome,
                'duration_seconds' => (int) ($data['minutes'] ?? 0) * 60 + (int) ($data['seconds'] ?? 0),
                'notes' => $data['call_notes'] ?? null,
            ]);

            $this->activity->log($user, $subject, "Call to {$data['phone']}: {$outcome->label()}");

            if (! empty($data['follow_up_at'])) {
                $this->followUps->schedule($user, $subject, [
                    'title' => $data['follow_up_title'] ?? "Call back {$subject->name}",
                    'due_at' => $data['follow_up_at'],
                ]);
            }

            return $call;
        });
    }

    /** We only know that WhatsApp was opened, not that the message was sent. */
    public function logWhatsapp(User $user, Lead|Customer $subject, string $phone, ?string $message): CallLog
    {
        return DB::transaction(function () use ($user, $subject, $phone, $message) {
            $call = $this->record($user, $subject, [
                'phone' => $phone,
                'channel' => CallChannel::Whatsapp,
                'notes' => $message,
            ]);

            $this->activity->log($user, $subject, "WhatsApp opened for {$phone}");

            return $call;
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function record(User $user, Lead|Customer $subject, array $attributes): CallLog
    {
        $call = new CallLog($attributes + ['started_at' => now()]);
        $call->company_id = $subject->company_id;
        $call->user_id = $user->id;
        $call->callable()->associate($subject);
        $call->save();

        return $call;
    }
}
