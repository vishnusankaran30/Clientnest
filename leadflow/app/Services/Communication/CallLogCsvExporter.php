<?php

namespace App\Services\Communication;

use App\Models\CallLog;
use App\Models\User;
use App\Support\Csv;

class CallLogCsvExporter
{
    private const HEADER = ['date', 'user', 'channel', 'direction', 'outcome', 'duration_seconds', 'phone', 'record_type', 'record', 'notes'];

    /**
     * @param  array<string, mixed>  $filters
     * @param  resource  $handle
     */
    public function write(User $user, array $filters, $handle): void
    {
        fwrite($handle, "\xEF\xBB\xBF"); // lets Excel detect UTF-8
        fputcsv($handle, self::HEADER, escape: '');

        $calls = CallLog::query()->visibleTo($user)->filter($filters)->with(['user', 'callable'])->lazyByIdDesc(500);

        foreach ($calls as $call) {
            // A sales user keeps their own logs, but not the name of a record moved away from them.
            $record = $call->callable && $user->can('view', $call->callable) ? $call->callable->name : null;

            fputcsv($handle, array_map(Csv::safe(...), [
                $call->started_at->format('Y-m-d H:i'),
                $call->user?->name,
                $call->channel->value,
                $call->direction->value,
                $call->outcome?->value,
                $call->duration_seconds === null ? null : (string) $call->duration_seconds,
                $call->phone,
                $call->callable_type,
                $record,
                $call->notes,
            ]), escape: '');
        }
    }
}
