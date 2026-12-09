<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdatePasswordRequest;
use App\Services\Auth\PasswordChangeService;
use Illuminate\Http\RedirectResponse;

class PasswordController extends Controller
{
    public function update(UpdatePasswordRequest $request, PasswordChangeService $passwords): RedirectResponse
    {
        $passwords->change($request->user(), $request->validated('password'), $request);

        return redirect()->route('security.show')
            ->with('status', 'Your password has been changed. Other devices have been signed out.');
    }
}
