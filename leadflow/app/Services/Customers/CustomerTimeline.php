<?php

namespace App\Services\Customers;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Lead;
use Illuminate\Support\Collection;

/** Customer history plus the history of the lead it came from, newest first. */
class CustomerTimeline
{
    /**
     * @return Collection<int, array{type: string, origin: string, at: \Carbon\CarbonInterface, record: \Illuminate\Database\Eloquent\Model}>
     */
    public function for(Customer $customer): Collection
    {
        $entries = fn (string $type, string $origin, Collection $records) => $records->toBase()->map(
            fn ($record) => ['type' => $type, 'origin' => $origin, 'at' => $record->created_at, 'record' => $record],
        );
        $activities = ActivityLog::query()->where('company_id', $customer->company_id)->with('user');

        $timeline = collect()
            ->concat($entries('note', 'customer', $customer->notes()->with('user')->get()))
            ->concat($entries('follow_up', 'customer', $customer->followUps()->with('user')->get()))
            // Includes the "converted" entry, which carries both ids.
            ->concat($entries('activity', 'customer', (clone $activities)->where('customer_id', $customer->id)->get()));

        $lead = Lead::withTrashed()->where('company_id', $customer->company_id)->find($customer->lead_id);

        if ($lead !== null) {
            $timeline = $timeline
                ->concat($entries('note', 'lead', $lead->notes()->with('user')->get()))
                ->concat($entries('follow_up', 'lead', $lead->followUps()->with('user')->get()))
                ->concat($entries('activity', 'lead', (clone $activities)
                    ->where('lead_id', $lead->id)
                    ->whereIn('type', [ActivityLog::STATUS_CHANGED, ActivityLog::COMMUNICATION])
                    ->get()));
        }

        return $timeline
            ->sortByDesc(fn (array $entry) => [$entry['at']->timestamp, $entry['record']->id])
            ->values();
    }
}
