<?php

namespace Tests\Feature\Api;

use App\Models\Lead;
use App\Models\User;
use App\Services\Auth\SessionRevoker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    private User $sales;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sales = User::factory()->create(['email' => 'api@example.com']);
    }

    public function test_login_returns_a_token_that_works_until_logout(): void
    {
        $token = $this->login()->assertOk()
            ->assertJsonPath('user.email', 'api@example.com')
            ->assertJsonMissingPath('user.password')
            ->json('token');

        $this->withToken($token)->getJson('/api/v1/me')->assertOk();
        $this->withToken($token)->postJson('/api/v1/logout')->assertNoContent();

        $this->app['auth']->forgetGuards(); // each real request starts fresh
        $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
        $this->assertDatabaseHas('login_histories', ['user_id' => $this->sales->id, 'successful' => true]);
    }

    public function test_login_applies_the_same_protections_as_the_web(): void
    {
        $this->login(['password' => 'wrong'])->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'Invalid credentials.');

        for ($i = 0; $i < 4; $i++) {
            $this->login(['password' => 'wrong']);
        }

        $response = $this->login()->assertUnprocessable();
        $this->assertStringContainsString('Too many login attempts', $response->json('errors.email.0'));
    }

    public function test_two_factor_and_unverified_accounts(): void
    {
        $this->sales->two_factor_secret = 'JBSWY3DPEHPK3PXP';
        $this->sales->two_factor_confirmed_at = now();
        $this->sales->save();

        $this->login()->assertUnprocessable()->assertJsonValidationErrors('code');
        $this->login(['code' => '000000'])->assertUnprocessable()->assertJsonMissingPath('token');

        $unverified = User::factory()->unverified()->create();
        $this->login(['email' => $unverified->email])->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_errors_have_one_shape_and_leak_nothing(): void
    {
        $this->get('/api/v1/leads')->assertUnauthorized()->assertExactJson(['message' => 'Unauthenticated.']);

        $this->asSales();
        $this->getJson('/api/v1/leads/999')->assertNotFound()->assertExactJson(['message' => 'Resource not found.']);
        $this->getJson('/api/v1/nothing')->assertNotFound()->assertExactJson(['message' => 'Resource not found.']);
        $this->postJson('/api/v1/leads', [])->assertUnprocessable()->assertJsonStructure(['message', 'errors' => ['name']]);
    }

    public function test_lead_crud_is_scoped(): void
    {
        $hidden = Lead::factory()->create(['company_id' => $this->sales->company_id]);
        $this->asSales();

        $id = $this->postJson('/api/v1/leads', [
            'name' => 'Api Lead', 'email' => 'x@example.com', 'status' => 'new', 'value' => 10,
        ])->assertCreated()->assertJsonPath('data.assigned_to.id', $this->sales->id)->json('data.id');

        $this->getJson('/api/v1/leads')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('meta.total', 1);
        $this->putJson("/api/v1/leads/$id", ['name' => 'Renamed', 'email' => 'x@example.com', 'status' => 'won', 'value' => 20])
            ->assertOk()->assertJsonPath('data.status', 'won');
        $this->deleteJson("/api/v1/leads/$id")->assertForbidden();

        foreach (['getJson', 'deleteJson'] as $method) {
            $this->{$method}("/api/v1/leads/{$hidden->id}")->assertNotFound();
        }

        $this->getJson("/api/v1/leads/{$hidden->id}/notes")->assertNotFound();
        $this->postJson("/api/v1/leads/{$hidden->id}/follow-ups", ['title' => 'x'])->assertNotFound();
    }

    public function test_notes_follow_ups_and_pagination(): void
    {
        $lead = Lead::factory()->assignedTo($this->sales)->create();
        $base = "/api/v1/leads/{$lead->id}";
        $this->asSales();

        $note = $this->postJson("$base/notes", ['body' => 'Hello'])->assertCreated()->json('data.id');
        $this->postJson("$base/notes", ['body' => 'Again'])->assertCreated();
        $this->getJson("$base/notes?per_page=1")->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('meta.total', 2);
        $this->deleteJson("$base/notes/$note")->assertNoContent();

        $followUp = $this->postJson("$base/follow-ups", ['title' => 'Call', 'due_at' => now()->addDay()->format('Y-m-d\TH:i')])
            ->assertCreated()->json('data.id');
        $this->assertNotNull($this->patchJson("$base/follow-ups/$followUp/complete")->assertOk()->json('data.completed_at'));
        $this->getJson("$base/follow-ups")->assertOk()->assertJsonCount(1, 'data');
        $this->deleteJson("$base/follow-ups/$followUp")->assertNoContent();
    }

    public function test_tokens_stop_working_when_access_is_removed_or_expires(): void
    {
        $token = $this->login()->json('token');
        app(SessionRevoker::class)->revoke($this->sales);
        $this->assertDatabaseCount('personal_access_tokens', 0);

        $token = $this->login()->json('token');
        $this->travel(31)->days();
        $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();

        $this->travelBack();
        $this->sales->deactivated_at = now();
        $this->sales->save();
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/me')->assertForbidden();
    }

    public function test_api_is_rate_limited(): void
    {
        $this->asSales();

        for ($i = 0; $i < 60; $i++) {
            $this->getJson('/api/v1/me')->assertOk();
        }

        $this->getJson('/api/v1/me')->assertTooManyRequests()->assertHeader('Retry-After');
    }

    private function asSales(): void
    {
        $this->withToken($this->sales->createToken('test')->plainTextToken);
    }

    /**
     * @param  array<string, string>  $overrides
     */
    private function login(array $overrides = []): TestResponse
    {
        return $this->postJson('/api/v1/login', $overrides + [
            'email' => 'api@example.com',
            'password' => 'password',
            'device_name' => 'tests',
        ]);
    }
}
