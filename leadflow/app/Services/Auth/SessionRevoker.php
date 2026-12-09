<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Models\UserSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class SessionRevoker
{
    /** Sign out every other device, keeping the browser that sent this request. */
    public function revokeOthers(User $user, Request $request): void
    {
        $remembered = $request->cookies->has(Auth::guard('web')->getRecallerName());

        $this->revoke($user);

        // Keep THIS browser signed in: new session ID, and a new remember cookie if it had one.
        Auth::login($user, $remembered);
        $request->session()->regenerate(destroy: true);
    }

    /**
     * Sign the user out everywhere, optionally keeping one session (the current one).
     *
     * Two things keep a browser signed in, so we remove both:
     *  - its row in the sessions table (needs SESSION_DRIVER=database);
     *  - its "remember me" cookie, which stops working once remember_token changes.
     */
    public function revoke(User $user, ?string $exceptSessionId = null): void
    {
        $user->setRememberToken(Str::random(60));
        $user->save();

        $user->tokens()->delete(); // API tokens

        UserSession::query()
            ->where('user_id', $user->id)
            ->when($exceptSessionId, fn ($query) => $query->whereKeyNot($exceptSessionId))
            ->delete();
    }
}
