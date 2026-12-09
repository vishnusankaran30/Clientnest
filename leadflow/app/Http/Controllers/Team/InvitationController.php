<?php

namespace App\Http\Controllers\Team;

use App\Http\Controllers\Controller;
use App\Http\Requests\Team\InviteUserRequest;
use App\Models\Invitation;
use App\Services\Team\InvitationService;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** The admin's side of invitations. */
class InvitationController extends Controller
{
    public function __construct(private readonly InvitationService $invitations)
    {
    }

    public function store(InviteUserRequest $request): RedirectResponse
    {
        $this->invitations->invite($request->user(), $request->validated('email'));

        return redirect()->route('team.index')->with('status', 'Invitation sent.');
    }

    public function resend(Request $request, Invitation $invitation): RedirectResponse
    {
        $this->invitations->resend($invitation, $request->user());

        return redirect()->route('team.index')->with('status', 'Invitation sent again.');
    }

    public function destroy(Invitation $invitation): RedirectResponse
    {
        $invitation->delete();

        Audit::log('invitation.revoked', ['invitation_id' => $invitation->id]);

        return redirect()->route('team.index')->with('status', 'Invitation revoked.');
    }
}
