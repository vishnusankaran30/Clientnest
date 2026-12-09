<?php

namespace App\Services\Leads;

use App\Models\Lead;
use App\Models\User;
use App\Support\Csv;

class LeadCsvExporter
{
    private const HEADER = ['name', 'email', 'phone', 'status', 'value', 'source', 'assigned_to', 'created_at'];

    /**
     * Write the leads this user may see, with the list filters applied.
     *
     * @param  array<string, mixed>  $filters
     * @param  resource  $handle
     */
    public function write(User $user, array $filters, $handle): void
    {
        fwrite($handle, "\xEF\xBB\xBF"); // lets Excel detect UTF-8
        fputcsv($handle, self::HEADER, escape: '');

        // lazyByIdDesc loads 500 rows at a time, so big exports use little memory.
        $leads = Lead::query()->visibleTo($user)->filter($filters)->with('assignee')->lazyByIdDesc(500);

        foreach ($leads as $lead) {
            fputcsv($handle, array_map(Csv::safe(...), [
                $lead->name,
                $lead->email,
                $lead->phone,
                $lead->status->value,
                $lead->value,
                $lead->source->value,
                $lead->assignee?->name,
                $lead->created_at->format('Y-m-d H:i'),
            ]), escape: '');
        }
    }
}
