<?php

namespace App\Http\Middleware;

use App\Support\Demo;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * In demo mode the shared demo login cannot change its email, password or 2FA,
 * otherwise one visitor could lock everyone else out. Renaming is still allowed.
 */
class BlockDemoAccountChanges
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Demo::isDemoAccount($request->user())) {
            return $next($request);
        }

        // The profile form carries the name too: only an email change is blocked.
        if ($request->routeIs('profile.update')
            && strtolower((string) $request->input('email')) === strtolower($request->user()->email)) {
            return $next($request);
        }

        return back()->withErrors(['form' => 'The shared demo account cannot change its email, password or two-factor settings.']);
    }
}
