<?php

namespace Tests\Feature\Intake;

use App\Enums\LeadSource;
use App\Models\Company;
use App\Models\Lead;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class WebhookTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = Company::factory()->create();
        $this->company->webhook_secret = 'whsec_test';
        $this->company->save();
    }

    public function test_signed_request_creates_a_lead_once(): void
    {
        $this->send()->assertCreated()->assertJsonPath('status', 'created');
        $this->send()->assertOk()->assertJsonPath('status', 'already_processed');

        $lead = Lead::sole();
        $this->assertSame(LeadSource::Webhook, $lead->source);
        $this->assertSame($this->company->id, $lead->company_id);
    }

    public function test_bad_signatures_are_rejected(): void
    {
        $this->send(secret: 'wrong')->assertUnauthorized();
        $this->send(headers: ['X-Signature' => ''])->assertUnauthorized();
        $this->send(headers: ['X-Company-Key' => 'nobody'])->assertUnauthorized();
        // A captured signature cannot be reused with another idempotency key.
        $this->send(headers: ['Idempotency-Key' => 'another-key-1'], signedKey: 'delivery-0001')->assertUnauthorized();

        $this->assertDatabaseCount('leads', 0);
    }

    public function test_missing_key_reused_key_and_invalid_data(): void
    {
        $this->send(headers: ['Idempotency-Key' => ''])->assertStatus(400);

        $this->send()->assertCreated();
        $this->send(['name' => 'Other', 'email' => 'other@example.com'])->assertConflict();

        $this->send(['name' => 'No contact'], key: 'delivery-0002')
            ->assertUnprocessable()->assertJsonValidationErrors(['email', 'phone']);
        // A failed delivery does not use up its key.
        $this->send(['name' => 'Fixed', 'email' => 'fixed@example.com'], key: 'delivery-0002')->assertCreated();

        $this->assertDatabaseCount('leads', 2);
    }

    public function test_existing_contact_is_not_duplicated(): void
    {
        $this->send()->assertCreated();
        $this->send(key: 'delivery-0002')->assertOk()->assertJsonPath('status', 'duplicate');

        $this->assertDatabaseCount('leads', 1);
    }

    /**
     * @param  array<string, mixed>|null  $payload
     * @param  array<string, string>  $headers
     */
    private function send(
        ?array $payload = null,
        string $key = 'delivery-0001',
        string $secret = 'whsec_test',
        array $headers = [],
        ?string $signedKey = null,
    ): TestResponse {
        $body = json_encode($payload ?? ['name' => 'Hook Lead', 'email' => 'hook@example.com', 'value' => 500]);

        $headers += [
            'Idempotency-Key' => $key,
            'X-Company-Key' => $this->company->public_key,
            'X-Signature' => hash_hmac('sha256', ($signedKey ?? $key).'.'.$body, $secret),
        ];

        $server = $this->transformHeadersToServerVars($headers + ['Content-Type' => 'application/json', 'Accept' => 'application/json']);

        return $this->call('POST', '/api/webhooks/leads', server: $server, content: $body);
    }
}
