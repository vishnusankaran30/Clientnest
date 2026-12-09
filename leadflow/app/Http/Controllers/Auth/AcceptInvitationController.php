<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Team\AcceptInvitationRequest;
use App\Services\Team\InvitationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

/** The invited person's side: open the emailed link, set a password. */
class AcceptInvitationController extends Controller
{
    public function __construct(private readonly InvitationService $invitations)
    {
    }

    public function show(Request $request, string $token): Response
    {
        $invitation = $this->invitations->findUsable($token);

        return response()
            ->view('auth.accept-invitation', [
                'token' => $token,
                'invitation' => $invitation,
                'signedIn' => $request->user() !== null,
            ], $invitation ? 200 : 404)
            ->header('Referrer-Policy', 'no-referrer'); // the token is in the URL
    }

    public function store(AcceptInvitationRequest $request, string $token): RedirectResponse
    {
        // Someone already signed in must log out first.
        if ($request->user() !== null) {
            return redirect()->route('invitations.show', $token);
        }

        $user = $this->invitations->accept($token, $request->validated('name'), $request->validated('password'));

        Auth::login($user);
        $request->session()->regenerate(); // prevents session fixation

        return redirect()->route('dashboard')->with('status', 'Welcome to '.config('app.name').'!');
    }
}
