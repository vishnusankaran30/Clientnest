<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Services\Auth\PasswordResetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ResetPasswordController extends Controller
{
    /** The page the emailed link opens. The token is checked on submit. */
    public function create(Request $request, string $token): Response
    {
        $email = $request->query('email');

        return response()
            ->view('auth.reset-password', ['token' => $token, 'email' => is_string($email) ? $email : ''])
            // The token is in this page's URL: never leak it in a Referer header.
            ->header('Referrer-Policy', 'no-referrer');
    }

    public function store(ResetPasswordRequest $request, PasswordResetService $passwords): RedirectResponse
    {
        $passwords->reset(
            $request->validated('email'),
            $request->validated('token'),
            $request->validated('password'),
            (string) $request->ip(),
        );

        // No automatic login: they sign in normally, so 2FA still applies.
        return redirect()->route('login')->with('status', 'Your password has been reset. Please sign in.');
    }
}
