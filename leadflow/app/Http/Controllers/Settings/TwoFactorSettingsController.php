<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ConfirmTwoFactorRequest;
use App\Http\Requests\Settings\DisableTwoFactorRequest;
use App\Http\Requests\Settings\EnableTwoFactorRequest;
use App\Services\Auth\TwoFactorService;
use Illuminate\Http\RedirectResponse;

/** Enable, confirm and disable 2FA. The page itself is SecurityController. */
class TwoFactorSettingsController extends Controller
{
    public function __construct(private readonly TwoFactorService $twoFactor)
    {
    }

    /** Start (or restart) setup: creates a new secret and shows the QR code. */
    public function enable(EnableTwoFactorRequest $request): RedirectResponse
    {
        if (! $request->user()->hasTwoFactorEnabled()) {
            $this->twoFactor->beginSetup($request->user());
        }

        return redirect()->route('security.show');
    }

    public function confirm(ConfirmTwoFactorRequest $request): RedirectResponse
    {
        $codes = $this->twoFactor->confirmSetup($request->user(), $request->string('code')->toString());

        if ($codes === null) {
            return back()->withErrors(['code' => 'That code is not valid. Check your app and try again.']);
        }

        return redirect()->route('security.show')
            ->with('status', 'Two-factor authentication is now enabled.')
            ->with('recovery_codes', $codes);
    }

    public function disable(DisableTwoFactorRequest $request): RedirectResponse
    {
        $this->twoFactor->disable($request->user());

        return redirect()->route('security.show')->with('status', 'Two-factor authentication has been disabled.');
    }
}
