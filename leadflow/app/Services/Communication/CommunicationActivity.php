<?php

namespace App\Services\Communication;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\User;

/** One line of history on a lead or customer. */
class CommunicationActivity
{
    public function log(User $actor, Lead|Customer $subject, string $text): void
    {
        $entry = new ActivityLog();
        $entry->company_id = $subject->company_id;
        $entry->{$subject instanceof Lead ? 'lead_id' : 'customer_id'} = $subject->id;
        $entry->user_id = $actor->id;
        $entry->type = ActivityLog::COMMUNICATION;
        $entry->properties = ['text' => $text];
        $entry->save();
    }
}
