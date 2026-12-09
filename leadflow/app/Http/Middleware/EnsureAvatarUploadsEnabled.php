<?php

namespace App\Http\Middleware;

use App\Support\Demo;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Photos are stored on the server disk, which is temporary on free hosting. */
class EnsureAvatarUploadsEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Demo::avatarUploadsEnabled()) {
            return redirect()->route('profile.edit')->withErrors(['form' => 'Photo uploads are turned off on this server.']);
        }

        return $next($request);
    }
}
