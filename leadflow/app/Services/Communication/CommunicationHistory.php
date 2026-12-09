<?php

namespace App\Services\Communication;

use App\Models\CallLog;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\Meeting;
use Illuminate\Database\Eloquent\Builder;

/** Calls and meetings of one record. A customer also shows its original lead's. */
class CommunicationHistory
{
    public function for(Lead|Customer $subject): array
    {
        $records = [[$subject->getMorphClass(), $subject->id]];

        if ($subject instanceof Customer && $subject->lead_id !== null) {
            $records[] = ['lead', $subject->lead_id];
        }

        // Grouped by where(), so the ORs cannot escape the company_id condition.
        $about = fn (string $relation) => function (Builder $query) use ($records, $relation) {
            foreach ($records as [$type, $id]) {
                $query->orWhere(fn (Builder $q) => $q->where("{$relation}_type", $type)->where("{$relation}_id", $id));
            }
        };

        return [
            'calls' => CallLog::query()->where('company_id', $subject->company_id)->where($about('callable'))
                ->with('user')->latest('started_at')->latest('id')->limit(50)->get(),
            'meetings' => Meeting::query()->where('company_id', $subject->company_id)->where($about('meetable'))
                ->with('user')->latest('scheduled_at')->limit(50)->get(),
        ];
    }
}
