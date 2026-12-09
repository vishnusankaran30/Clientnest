<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdateProfileRequest;
use App\Services\Profile\ProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('settings.profile', ['user' => $request->user()]);
    }

    public function update(UpdateProfileRequest $request, ProfileService $profiles): RedirectResponse
    {
        $emailChanged = $profiles->update(
            $request->user(),
            $request->validated('name'),
            $request->validated('email'),
        );

        return $emailChanged
            ? redirect()->route('verification.notice')->with('status', 'Please verify your new email address.')
            : redirect()->route('profile.edit')->with('status', 'Profile saved.');
    }
}
