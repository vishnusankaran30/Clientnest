<?php

namespace App\Http\Middleware;

use App\Support\Audit;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bot trap. Forms include a hidden "website_url" input that humans never see
 * (see the x-honeypot component). Bots auto-fill every field, so a non-empty
 * value means the submission is almost certainly automated.
 */
class Honeypot
{
    public const FIELD = 'website_url';

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->filled(self::FIELD)) {
            Audit::log('honeypot.triggered', ['path' => $request->route()?->uri()]);

            // Generic message: do not tell the bot what tripped it.
            throw ValidationException::withMessages([
                'form' => 'We could not process your request. Please try again.',
            ]);
        }

        return $next($request);
    }
}
