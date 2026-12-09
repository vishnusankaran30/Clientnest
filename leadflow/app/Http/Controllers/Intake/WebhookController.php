<?php

namespace App\Http\Controllers\Intake;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Services\Intake\LeadFields;
use App\Services\Intake\WebhookService;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/** POST /api/webhooks/leads, called by other servers. No session, no CSRF. */
class WebhookController extends Controller
{
    private const MAX_BODY_BYTES = 65536;

    public function __invoke(Request $request, WebhookService $webhooks): JsonResponse
    {
        $body = $request->getContent(); // the exact bytes that were signed

        if (strlen($body) > self::MAX_BODY_BYTES) {
            return response()->json(['message' => 'Payload too large.'], 413);
        }

        $key = (string) $request->header('Idempotency-Key');

        if (! preg_match('/^[A-Za-z0-9_\-:.]{8,100}$/', $key)) {
            return response()->json(['message' => 'A valid Idempotency-Key header is required.'], 400);
        }

        $company = Company::where('public_key', (string) $request->header('X-Company-Key'))->first();

        // One answer for unknown company and bad signature.
        if ($company === null
            || ! $webhooks->signatureIsValid($company, $key, $body, (string) $request->header('X-Signature'))) {
            Audit::log('webhook.rejected');

            return response()->json(['message' => 'Invalid signature.'], 401);
        }

        $hash = hash('sha256', $body);

        if ($event = $webhooks->findEvent($company, $key)) {
            return $this->replay($event->payload_hash, $hash, $event->lead_id);
        }

        $payload = json_decode($body, true);

        $data = Validator::make(
            is_array($payload) ? $payload : [],
            LeadFields::rules() + ['message' => ['nullable', 'string', 'max:2000']],
        )->validate(); // failure becomes a 422 JSON response

        $result = $webhooks->process($company, $key, $hash, $data);

        if ($result === null) {
            $event = $webhooks->findEvent($company, $key);

            return $this->replay($event->payload_hash, $hash, $event->lead_id);
        }

        return response()->json(
            ['status' => $result->created ? 'created' : 'duplicate', 'lead_id' => $result->lead->id],
            $result->created ? 201 : 200,
        );
    }

    private function replay(string $storedHash, string $hash, ?int $leadId): JsonResponse
    {
        if (! hash_equals($storedHash, $hash)) {
            return response()->json(['message' => 'This Idempotency-Key was used with a different payload.'], 409);
        }

        return response()->json(['status' => 'already_processed', 'lead_id' => $leadId]);
    }
}
