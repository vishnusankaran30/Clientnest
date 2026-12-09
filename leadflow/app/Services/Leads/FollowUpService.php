<?php

namespace App\Services\Leads;

use App\Models\Customer;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Models\User;

class FollowUpService
{
    /**
     * @param  array{title: string, due_at: string}  $data
     */
    public function schedule(User $creator, Lead|Customer $subject, array $data): FollowUp
    {
        $followUp = new FollowUp($data);
        $followUp->company_id = $subject->company_id;
        $followUp->followable()->associate($subject);
        $followUp->user_id = $creator->id;
        $followUp->save();

        return $followUp;
    }

    public function complete(FollowUp $followUp): void
    {
        if ($followUp->isCompleted()) {
            return;
        }

        $followUp->completed_at = now();
        $followUp->save();
    }
}
