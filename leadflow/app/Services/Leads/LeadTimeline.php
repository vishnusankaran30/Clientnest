<?php

namespace App\Services\Leads;

use App\Models\ActivityLog;
use App\Models\Lead;
use Illuminate\Support\Collection;

/** Merges notes, status changes and follow-ups into one list, newest first. */
class LeadTimeline
{
    /**
     * @return Collection<int, array{type: string, at: \Carbon\CarbonInterface, record: \Illuminate\Database\Eloquent\Model}>
     */
    public function for(Lead $lead): Collection
    {
        $entries = fn (string $type, Collection $records) => $records->toBase()->map(
            fn ($record) => ['type' => $type, 'at' => $record->created_at, 'record' => $record],
        );

        return collect()
            ->concat($entries('note', $lead->notes()->with('user')->get()))
            ->concat($entries('follow_up', $lead->followUps()->with('user')->get()))
            ->concat($entries('status', $lead->activities()->where('type', ActivityLog::STATUS_CHANGED)->with('user')->get()))
            ->concat($entries('converted', $lead->activities()->where('type', ActivityLog::CONVERTED)->with('user')->get()))
            ->concat($entries('communication', $lead->activities()->where('type', ActivityLog::COMMUNICATION)->with('user')->get()))
            ->sortByDesc(fn (array $entry) => [$entry['at']->timestamp, $entry['record']->id])
            ->values();
    }
}
