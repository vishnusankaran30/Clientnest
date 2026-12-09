<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** A token alone is not enough: the account must still be active and verified. */
class EnsureApiAccountIsUsable
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_unless($user->isActive() && $user->hasVerifiedEmail(), 403);

        return $next($request);
    }
}
