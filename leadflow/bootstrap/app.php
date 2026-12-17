<?php

use App\Exceptions\ApiExceptionRenderer;
use App\Http\Controllers\CronController;
use App\Http\Middleware\BlockDemoAccountChanges;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsureAvatarUploadsEnabled;
use App\Http\Middleware\EnsureApiAccountIsUsable;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\Honeypot;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Exception\SuspiciousOperationException;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            // Outside the "web" group on purpose: no session, cookies or CSRF, so an
            // external pinger can call it. Protected by CRON_TOKEN instead.
            Route::get('/cron/run', CronController::class)->middleware('throttle:cron')->name('cron.run');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Short names usable in routes: ->middleware('honeypot')
        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
            'api.account' => EnsureApiAccountIsUsable::class,
            'demo.protect' => BlockDemoAccountChanges::class,
            'avatars.enabled' => EnsureAvatarUploadsEnabled::class,
            'honeypot' => Honeypot::class,
        ]);

        // Every response, web and API.
        $middleware->append(SecurityHeaders::class);

        // Reject forged Host headers, which would otherwise end up in emailed
        // links. Allows APP_URL's host; not enforced locally or in tests.
        // Also trust the hostname the platform assigned (Render sets RENDER_EXTERNAL_HOSTNAME
        // itself), so a mistyped or stale APP_URL cannot lock every visitor out. Any other
        // Host header is still rejected.
        $middleware->trustHosts(at: function (): array {
            $platformHost = trim((string) env('RENDER_EXTERNAL_HOSTNAME'));

            return $platformHost !== '' ? ['^'.preg_quote(strtolower($platformHost), '/').'$'] : [];
        });

        // Added to every web request.
        $middleware->web(append: [EnsureAccountIsActive::class]);

        // Where to send a visitor who is not logged in / is already logged in.
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(new ApiExceptionRenderer());

        // Laravel hides these by default. A rejected Host header is the first thing to check
        // when every page returns 400, so write it to the log ('Untrusted Host "..."').
        $exceptions->stopIgnoring(SuspiciousOperationException::class);

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
