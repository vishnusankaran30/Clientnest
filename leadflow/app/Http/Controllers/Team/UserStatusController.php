<?php

namespace App\Http\Controllers\Team;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Team\UserStatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class UserStatusController extends Controller
{
    public function __construct(private readonly UserStatusService $status)
    {
    }

    public function deactivate(Request $request, User $user): RedirectResponse
    {
        $this->status->deactivate($user, $request->user());

        return back()->with('status', $user->name.' has been deactivated.');
    }

    public function activate(Request $request, User $user): RedirectResponse
    {
        $this->status->activate($user, $request->user());

        return back()->with('status', $user->name.' has been activated.');
    }
}
