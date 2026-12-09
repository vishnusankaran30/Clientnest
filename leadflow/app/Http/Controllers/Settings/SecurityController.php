<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\UserSession;
use App\Services\Auth\TwoFactorService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The security page: password, 2FA, active sessions and login history. */
class SecurityController extends Controller
{
    public function show(Request $request, TwoFactorService $twoFactor): View
    {
        $user = $request->user();
        $setupPending = $user->two_factor_secret !== null && ! $user->hasTwoFactorEnabled();

        return view('settings.security', [
            'user' => $user,
            'setupPending' => $setupPending,
            'qrSvg' => $setupPending ? $twoFactor->qrCodeSvg($user) : null,
            'secret' => $setupPending ? $user->two_factor_secret : null,
            'recoveryCodes' => session('recovery_codes'), // only present right after confirming
            'recoveryCodesRemaining' => $twoFactor->recoveryCodesRemaining($user),
            'sessions' => UserSession::query()->activeFor($user)->get(),
            'currentSessionId' => $request->session()->getId(),
            'loginHistory' => $user->loginHistories()->latest('created_at')->latest('id')->paginate(10),
        ]);
    }
}
