<?php

namespace Tests\Feature\Security;

use App\Models\User;
use App\Support\MailText;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class HardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_are_sent(): void
    {
        $response = $this->get('/login')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $csp = $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("script-src 'self';", $csp);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertStringNotContainsString('unsafe', $csp);

        $this->getJson('/api/v1/me')->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_signed_in_pages_are_not_cached(): void
    {
        $response = $this->actingAs(User::factory()->create())->get('/dashboard');

        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }

    public function test_views_contain_nothing_the_content_security_policy_would_block(): void
    {
        foreach (File::allFiles(resource_path('views')) as $view) {
            $source = $view->getContents();

            $this->assertDoesNotMatchRegularExpression(
                '/\son[a-z]+="|\sstyle="|javascript:|<script(?![^>]*src=)|<style/i',
                $source,
                $view->getRelativePathname(),
            );

            // {!! !!} prints without escaping: allowed only for our own QR code SVG.
            preg_match_all('/\{!!\s*(.+?)\s*!!\}/', $source, $raw);
            $this->assertSame([], array_diff($raw[1], ['$qrSvg']), $view->getRelativePathname());
        }
    }

    /** A new route added without protection makes this fail. */
    public function test_every_route_is_protected_unless_listed_as_public(): void
    {
        $public = [
            '/', 'up', 'login', 'register', 'two-factor-challenge', 'forgot-password',
            'reset-password', 'reset-password/{token}', 'invitations/{token}', 'quote/{company}',
            'api/v1/login', 'api/webhooks/leads', 'storage/{path}',
            'cron/run', // guarded by CRON_TOKEN instead of a login
        ];

        foreach (Route::getRoutes() as $route) {
            if (in_array($route->uri(), $public, true) || str_starts_with($route->uri(), 'sanctum/')) {
                continue;
            }

            $this->assertNotEmpty(
                array_intersect(['auth', 'auth:sanctum'], $route->gatherMiddleware()),
                'Unprotected route: '.$route->uri(),
            );
        }
    }

    public function test_typed_text_cannot_put_links_into_emails(): void
    {
        $this->assertStringNotContainsString('](', MailText::plain('[Click](http://evil.test)'));
        $this->assertStringNotContainsString('://', MailText::plain('Visit https://evil.test'));
        $this->assertSame('Asha O\'Brien-Menon & Co.', MailText::plain('Asha O\'Brien-Menon & Co.'));
    }

    public function test_sensitive_actions_reach_the_audit_log(): void
    {
        config(['logging.channels.audit' => ['driver' => 'single', 'path' => $path = storage_path('logs/audit-test.log')]]);
        File::delete($path);

        $this->actingAs(User::factory()->create())->post('/logout');

        $this->assertStringContainsString('logout', File::get($path));
        File::delete($path);
    }
}
