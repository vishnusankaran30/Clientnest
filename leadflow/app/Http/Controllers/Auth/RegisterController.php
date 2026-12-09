<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Services\Auth\RegistrationService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request, RegistrationService $registration): RedirectResponse
    {
        // validated() returns ONLY the fields that passed validation.
        $user = $registration->register($request->validated());

        // Fires the "Registered" event; Laravel's built-in listener sends the
        // verification email because User implements MustVerifyEmail.
        event(new Registered($user));

        Auth::login($user);
        $request->session()->regenerate(); // prevents session fixation

        return redirect()->route('verification.notice');
    }
}
