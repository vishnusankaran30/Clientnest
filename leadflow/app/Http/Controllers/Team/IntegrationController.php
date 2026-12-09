<?php

namespace App\Http\Controllers\Team;

use App\Http\Controllers\Controller;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Admin page with the quote form link and webhook credentials. */
class IntegrationController extends Controller
{
    public function show(Request $request): View
    {
        return view('team.integrations', [
            'company' => $request->user()->company,
            'newSecret' => session('webhook_secret'), // only right after generating
        ]);
    }

    /** Create or replace the webhook secret. The old one stops working. */
    public function rotateSecret(Request $request): RedirectResponse
    {
        $company = $request->user()->company;
        $secret = 'whsec_'.Str::random(48);

        $company->webhook_secret = $secret;
        $company->save();

        Audit::log('webhook.secret_rotated', ['company_id' => $company->id]);

        return redirect()->route('integrations.show')
            ->with('status', 'New webhook secret created.')
            ->with('webhook_secret', $secret);
    }
}
