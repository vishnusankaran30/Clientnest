<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class TrustedProxyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::get('/_client', fn () => [
            'ip' => request()->ip(),
            'secure' => request()->isSecure(),
        ]);
    }

    public function test_forwarded_headers_are_ignored_by_default(): void
    {
        config(['trustedproxy.proxies' => null]);

        $this->asProxy()->assertExactJson(['ip' => '10.0.0.1', 'secure' => false]);
    }

    public function test_a_trusted_proxy_supplies_the_visitor_ip_and_scheme(): void
    {
        config(['trustedproxy.proxies' => '*']);

        $this->asProxy()->assertExactJson(['ip' => '203.0.113.7', 'secure' => true]);
    }

    private function asProxy(): \Illuminate\Testing\TestResponse
    {
        // The first address is what a visitor typed in; the last is what the proxy added.
        return $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])->get('/_client', [
            'X-Forwarded-For' => '198.51.100.1, 203.0.113.7',
            'X-Forwarded-Proto' => 'https',
        ]);
    }
}
