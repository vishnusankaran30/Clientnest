<?php

namespace App\Services\Intake;

use App\Enums\LeadSource;
use App\Models\Company;
use App\Models\WebhookEvent;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class WebhookService
{
    public function __construct(private readonly LeadIntakeService $intake)
    {
    }

    /**
     * The signature covers "<idempotency key>.<raw body>". Signing the key too
     * means a captured request cannot be replayed under a new key.
     */
    public function signatureIsValid(Company $company, string $key, string $body, string $signature): bool
    {
        if ($company->webhook_secret === null) {
            return false;
        }

        $expected = hash_hmac('sha256', $key.'.'.$body, $company->webhook_secret);

        // hash_equals takes the same time wherever the strings differ.
        return hash_equals($expected, strtolower((string) preg_replace('/^sha256=/', '', $signature)));
    }

    /** The earlier delivery with this key, if any. */
    public function findEvent(Company $company, string $key): ?WebhookEvent
    {
        return WebhookEvent::where('company_id', $company->id)->where('idempotency_key', $key)->first();
    }

    /**
     * @param  array<string, mixed>  $data  validated
     * @return IntakeResult|null null if another request just processed this key
     */
    public function process(Company $company, string $key, string $payloadHash, array $data): ?IntakeResult
    {
        try {
            return DB::transaction(function () use ($company, $key, $payloadHash, $data) {
                // Claim the key first: the unique index stops a second request here.
                $event = new WebhookEvent();
                $event->company_id = $company->id;
                $event->idempotency_key = $key;
                $event->payload_hash = $payloadHash;
                $event->save();

                $result = $this->intake->intake($company, LeadSource::Webhook, $data);

                $event->lead_id = $result->lead->id;
                $event->save();

                return $result;
            });
        } catch (UniqueConstraintViolationException) {
            return null;
        }
    }
}
