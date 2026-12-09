<?php

namespace App\Providers;

use App\Models\Customer;
use App\Models\Lead;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->enforceProductionSafety();

        // Behind a TLS-terminating proxy, make every generated link and asset https.
        if (config('app.force_https')) {
            URL::forceScheme('https');
        }
        $this->configurePasswordRules();

        // Polymorphic columns store "lead"/"customer", not PHP class names.
        // Not "enforced": API tokens already store App\Models\User.
        Relation::morphMap(['lead' => Lead::class, 'customer' => Customer::class]);
        $this->configureRateLimiters();

        // A non-numeric id (/leads/abc) must be a 404 on every database. MySQL quietly
        // treats it as 0, but PostgreSQL throws an error, which would be a 500.
        foreach (['customer', 'followUp', 'import', 'lead', 'meeting', 'note', 'template', 'user'] as $name) {
            Route::pattern($name, '[0-9]+');
        }
    }

    /**
     * Safety net for a misconfigured deployment.
     */
    private function enforceProductionSafety(): void
    {
        if (! $this->app->isProduction()) {
            return;
        }

        // Debug pages show source code and environment values to visitors.
        if (config('app.debug')) {
            config(['app.debug' => false]);
            Log::critical('APP_DEBUG was true in production and has been forced off.');
        }

    }

    /**
     * One place that defines "a strong password" for the whole app.
     * Anywhere we write Password::defaults() gets this rule set.
     */
    private function configurePasswordRules(): void
    {
        Password::defaults(function () {
            $rule = Password::min(8)->mixedCase()->numbers()->symbols();

            // uncompromised() asks the HaveIBeenPwned API (k-anonymity: only the
            // first 5 chars of a hash are sent). Skipped in tests: no network calls.
            return app()->runningUnitTests() ? $rule : $rule->uncompromised();
        });
    }

    /**
     * Named rate limiters, referenced in routes as "throttle:<name>".
     */
    private function configureRateLimiters(): void
    {
        // Signup: 3 per minute and 10 per hour per IP.
        RateLimiter::for('register', fn (Request $request) => [
            Limit::perMinute(3)->by($request->ip()),
            Limit::perHour(10)->by($request->ip()),
        ]);

        // Coarse per-IP cap on login submissions (stops one machine spraying many emails).
        // The precise 5-per-minute-per-email+IP rule lives in LoginAttemptGuard.
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(20)->by($request->ip()));

        // "Forgot password" requests: 3 per minute and 10 per hour per IP.
        // (PasswordResetService also limits emails per address.)
        RateLimiter::for('password-email', fn (Request $request) => [
            Limit::perMinute(3)->by('pw-email:'.$request->ip()),
            Limit::perHour(10)->by('pw-email-h:'.$request->ip()),
        ]);

        // Submitting a new password with a token.
        RateLimiter::for('password-reset', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));

        // Forms asking for the current password: stops guessing from a hijacked session.
        RateLimiter::for('password-confirm', fn (Request $request) => Limit::perMinute(5)->by(
            'pw-confirm:'.($request->user()?->id ?: $request->ip()),
        ));

        // Profile saves. The hourly cap stops email changes being used to mail strangers.
        RateLimiter::for('profile', fn (Request $request) => [
            Limit::perMinute(5)->by('profile:'.$request->user()?->id),
            Limit::perHour(20)->by('profile-h:'.$request->user()?->id),
        ]);

        // Invitations send email to any address, so cap them per admin.
        RateLimiter::for('invitations', fn (Request $request) => [
            Limit::perMinute(10)->by('invite:'.$request->user()?->id),
            Limit::perDay(50)->by('invite-d:'.$request->user()?->id),
        ]);

        RateLimiter::for('accept-invitation', fn (Request $request) => Limit::perMinute(10)->by('accept:'.$request->ip()));

        // Drag and drop on the pipeline board.
        RateLimiter::for('lead-status', fn (Request $request) => Limit::perMinute(60)->by('status:'.$request->user()?->id));

        // Public quote form: strict, one visitor rarely needs more.
        RateLimiter::for('quote', fn (Request $request) => [
            Limit::perMinute(3)->by('quote:'.$request->ip()),
            Limit::perDay(20)->by('quote-d:'.$request->ip()),
        ]);

        // External scheduler ping: generous (once a minute is normal), per IP.
        RateLimiter::for('cron', fn (Request $request) => Limit::perMinute(30)->by('cron:'.$request->ip()));

        RateLimiter::for('webhook', fn (Request $request) => Limit::perMinute(60)->by('webhook:'.$request->ip()));

        // Logging calls and scheduling meetings.
        RateLimiter::for('contact-log', fn (Request $request) => Limit::perMinute(30)->by('contact:'.$request->user()?->id));

        // Meeting invitations leave the system, so they are capped.
        RateLimiter::for('meeting-email', fn (Request $request) => [
            Limit::perMinute(5)->by('meet-mail:'.$request->user()?->id),
            Limit::perDay(50)->by('meet-mail-d:'.$request->user()?->id),
        ]);

        // Parsing files and exporting are comparatively expensive.
        RateLimiter::for('bulk', fn (Request $request) => Limit::perMinute(10)->by('bulk:'.$request->user()?->id));

        // REST API: 60 requests per minute per user.
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(60)->by('api:'.($request->user()?->id ?: $request->ip())));

        // Resend verification email: 1 per minute and 6 per hour per user.
        RateLimiter::for('verification', fn (Request $request) => [
            Limit::perMinute(1)->by('verify:'.($request->user()?->id ?: $request->ip())),
            Limit::perHour(6)->by('verify-h:'.($request->user()?->id ?: $request->ip())),
        ]);
    }
}
