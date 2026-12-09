<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/** Adds browser security headers to every response. */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $headers = $response->headers;

        header_remove('X-Powered-By'); // do not advertise the PHP version
        $headers->set('X-Content-Type-Options', 'nosniff'); // never guess a file's type
        $headers->set('X-Frame-Options', 'DENY'); // no framing: stops clickjacking
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        if (! $headers->has('Referrer-Policy')) {
            $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        }

        // Laravel's local debug page needs inline scripts.
        if (! (config('app.debug') && $response->getStatusCode() >= 500)) {
            $headers->set('Content-Security-Policy', $this->policy());
        }

        // HTTPS only, for a year. Not locally, where the app runs on plain http.
        if (app()->isProduction() && $request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        // Pages of signed-in users must not be kept by browser or proxy caches.
        if ($request->user() && ! $request->routeIs('users.avatar')) {
            $headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }

    private function policy(): string
    {
        $directives = [
            'default-src' => ["'self'"],
            'script-src' => ["'self'"], // no inline scripts, no eval
            // Google Fonts: the stylesheet and the font files come from two hosts.
            'style-src' => ["'self'", 'https://fonts.googleapis.com'],
            'font-src' => ["'self'", 'https://fonts.gstatic.com'],
            'img-src' => ["'self'", 'data:'],
            'connect-src' => ["'self'"],
            'object-src' => ["'none'"],
            'base-uri' => ["'self'"],
            'form-action' => ["'self'"],
            'frame-ancestors' => ["'none'"],
        ];

        // While "npm run dev" is running, assets come from the Vite server, which
        // injects CSS as <style> tags. This never applies to a built deployment.
        if (! app()->isProduction() && Vite::isRunningHot()) {
            $dev = rtrim(trim((string) file_get_contents(Vite::hotFile())), '/');
            $socket = (string) preg_replace('/^http/', 'ws', $dev);

            $directives['script-src'][] = $dev;
            array_push($directives['style-src'], "'unsafe-inline'", $dev);
            $directives['font-src'][] = $dev;
            $directives['img-src'][] = $dev;
            $directives['connect-src'] = ["'self'", $dev, $socket];
        }

        return implode('; ', array_map(
            fn (string $name, array $sources) => $name.' '.implode(' ', $sources),
            array_keys($directives),
            $directives,
        ));
    }
}
