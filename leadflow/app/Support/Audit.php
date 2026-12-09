<?php

namespace App\Support;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * The record of sensitive actions, written to its own "audit" log channel so it
 * is kept even when LOG_LEVEL hides ordinary messages. Never pass passwords,
 * tokens or secrets in the context.
 */
class Audit
{
    /**
     * @param  array<string, mixed>  $context
     */
    public static function log(string $event, array $context = []): void
    {
        Log::channel('audit')->info($event, $context + [
            'actor_id' => Auth::id(),
            'ip' => app()->runningInConsole() && ! app()->runningUnitTests() ? 'console' : request()->ip(),
        ]);
    }
}
