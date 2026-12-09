<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmailVerificationController extends Controller
{
    /** "Check your inbox" page. */
    public function notice(Request $request): View|RedirectResponse
    {
        return $request->user()->hasVerifiedEmail()
            ? redirect()->route('dashboard')
            : view('auth.verify-email');
    }

    /**
     * Handles the link in the email. The "signed" route middleware has already
     * rejected tampered or expired URLs; EmailVerificationRequest also checks
     * that the id/hash match the logged-in user.
     */
    public function verify(EmailVerificationRequest $request): RedirectResponse
    {
        $request->fulfill(); // sets email_verified_at and fires the Verified event

        return redirect()->route('dashboard')->with('status', 'Your email is verified. Welcome to '.config('app.name').'!');
    }

    public function resend(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('dashboard');
        }

        $request->user()->sendEmailVerificationNotification();

        return back()->with('status', 'A new verification link has been sent to your email address.');
    }
}
