<?php

namespace Tests\Feature\Deployment;

use Tests\TestCase;

class CronEndpointTest extends TestCase
{
    public function test_endpoint_is_disabled_without_a_configured_token(): void
    {
        config(['services.cron.token' => null]);

        $this->get('/cron/run')->assertNotFound();
        $this->get('/cron/run?token=')->assertNotFound();
    }

    public function test_wrong_or_missing_token_is_forbidden(): void
    {
        config(['services.cron.token' => 'secret-token']);

        $this->get('/cron/run')->assertForbidden();
        $this->get('/cron/run?token=nope')->assertForbidden();
    }

    public function test_correct_token_runs_the_scheduler(): void
    {
        config(['services.cron.token' => 'secret-token']);

        $this->get('/cron/run?token=secret-token')->assertOk()->assertJson(['status' => 'ok']);
    }

    public function test_bearer_header_also_works_and_no_session_is_started(): void
    {
        config(['services.cron.token' => 'secret-token']);

        $response = $this->withHeader('Authorization', 'Bearer secret-token')->get('/cron/run');

        $response->assertOk();
        $this->assertEmpty($response->headers->getCookies());
    }
}
