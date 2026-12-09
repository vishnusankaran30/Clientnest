<?php

namespace App\Jobs;

use App\Services\Auth\PasswordResetService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Runs in the queue worker, after the visitor already has their response.
 * Because the account lookup happens here, "known email" and "unknown email"
 * requests take the same time.
 */
class SendPasswordResetLink implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly string $email)
    {
    }

    public function handle(PasswordResetService $passwords): void
    {
        $passwords->sendResetLink($this->email);
    }
}
