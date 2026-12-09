<?php

namespace App\Services\Leads;

use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Models\ActivityLog;
use App\Models\Lead;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class LeadService
{
    /**
     * @param  array<string, mixed>  $data  validated input
     */
    public function create(User $actor, array $data): Lead
    {
        $lead = new Lead(Arr::except($data, 'assigned_to'));
        $lead->company_id = $actor->company_id; // never from the request
        $lead->source = LeadSource::Manual;
        // A sales user's new lead is theirs; only an admin chooses the owner.
        $lead->assigned_to = $actor->isAdmin() ? ($data['assigned_to'] ?? null) : $actor->id;
        $lead->save();

        return $lead;
    }

    /**
     * @param  array<string, mixed>  $data  validated input
     */
    public function update(User $actor, Lead $lead, array $data): void
    {
        DB::transaction(function () use ($actor, $lead, $data) {
            $previous = $lead->status;

            $lead->fill(Arr::except($data, 'assigned_to'));

            if ($actor->isAdmin() && array_key_exists('assigned_to', $data)) {
                $lead->assigned_to = $data['assigned_to'];
            }

            $reassigned = $lead->isDirty('assigned_to');
            $lead->save();

            if ($reassigned) {
                Audit::log('lead.reassigned', ['lead_id' => $lead->id, 'to' => $lead->assigned_to]);
            }

            $this->logStatusChange($actor, $lead, $previous);
        });
    }

    /** Used by the pipeline board. */
    public function changeStatus(User $actor, Lead $lead, LeadStatus $status): void
    {
        DB::transaction(function () use ($actor, $lead, $status) {
            // Re-read with a lock, so two people moving the same card log correctly.
            $fresh = Lead::query()->lockForUpdate()->findOrFail($lead->id);
            abort_if($fresh->isConverted(), 403, 'This lead has been converted and is read-only.');
            $previous = $fresh->status;

            $fresh->status = $status;
            $fresh->save();

            $this->logStatusChange($actor, $fresh, $previous);
        });

        $lead->refresh();
    }

    public function delete(User $actor, Lead $lead): void
    {
        $lead->delete();

        Audit::log('lead.deleted', ['lead_id' => $lead->id]);
    }

    /** Every status change goes through here. Does nothing if it did not change. */
    private function logStatusChange(User $actor, Lead $lead, LeadStatus $previous): void
    {
        if ($lead->status === $previous) {
            return;
        }

        $entry = new ActivityLog();
        $entry->company_id = $lead->company_id;
        $entry->lead_id = $lead->id;
        $entry->user_id = $actor->id;
        $entry->type = ActivityLog::STATUS_CHANGED;
        $entry->properties = ['from' => $previous->value, 'to' => $lead->status->value];
        $entry->save();
    }
}
