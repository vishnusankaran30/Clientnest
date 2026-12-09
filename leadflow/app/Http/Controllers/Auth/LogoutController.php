<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LogoutController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        Audit::log('logout');

        Auth::logout();

        $request->session()->invalidate();      // destroy all session data
        $request->session()->regenerateToken(); // new CSRF token

        return redirect()->route('login');
    }
}
