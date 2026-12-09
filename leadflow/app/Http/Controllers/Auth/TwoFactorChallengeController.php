<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\TwoFactorChallengeRequest;
use App\Services\Auth\LoginService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TwoFactorChallengeController extends Controller
{
    public function create(Request $request, LoginService $login): View|RedirectResponse
    {
        return $login->pendingUser($request)
            ? view('auth.two-factor-challenge')
            : redirect()->route('login');
    }

    public function store(TwoFactorChallengeRequest $request, LoginService $login): RedirectResponse
    {
        $user = $login->pendingUser($request);

        if ($user === null) {
            return redirect()->route('login')
                ->withErrors(['email' => 'Your sign-in session expired. Please sign in again.']);
        }

        $login->completeChallenge(
            $request,
            $user,
            $request->input('code'),
            $request->input('recovery_code'),
        );

        return redirect()->intended(route('dashboard'));
    }
}
