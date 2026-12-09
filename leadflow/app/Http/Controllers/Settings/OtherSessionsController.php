<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\LogoutOtherDevicesRequest;
use App\Services\Auth\SessionRevoker;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;

class OtherSessionsController extends Controller
{
    public function destroy(LogoutOtherDevicesRequest $request, SessionRevoker $sessions): RedirectResponse
    {
        $sessions->revokeOthers($request->user(), $request);

        Audit::log('sessions.revoked_others');

        return redirect()->route('security.show')->with('status', 'All other devices have been signed out.');
    }
}
