<?php

namespace App\Http\Controllers\Auth;

use App\Enums\LoginOutcome;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\Auth\LoginService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request, LoginService $login): RedirectResponse
    {
        $outcome = $login->attempt(
            $request->string('email')->toString(),
            $request->string('password')->toString(),
            $request->boolean('remember'),
            $request,
        );

        if ($outcome === LoginOutcome::TwoFactorRequired) {
            return redirect()->route('two-factor.challenge');
        }

        // "intended" = the page the visitor originally asked for before being sent to /login.
        return redirect()->intended(route('dashboard'));
    }
}
