<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Jobs\SendPasswordResetLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ForgotPasswordController extends Controller
{
    /** Shown for every request, whether or not the account exists. */
    public const STATUS = 'If an account exists for that email, we have sent a password reset link.';

    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(ForgotPasswordRequest $request): RedirectResponse
    {
        SendPasswordResetLink::dispatch($request->validated('email'));

        return back()->with('status', self::STATUS);
    }
}
