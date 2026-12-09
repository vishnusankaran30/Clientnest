<?php

namespace App\Http\Controllers\Intake;

use App\Enums\LeadSource;
use App\Http\Controllers\Controller;
use App\Http\Requests\Intake\QuoteRequest;
use App\Models\Company;
use App\Services\Intake\LeadIntakeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** The public demo landing page. {company:public_key} looks the company up by key. */
class QuoteController extends Controller
{
    public function create(Company $company): View
    {
        return view('public.quote', ['company' => $company]);
    }

    public function store(QuoteRequest $request, Company $company, LeadIntakeService $intake): RedirectResponse
    {
        $intake->intake($company, LeadSource::Website, $request->validated());

        // Same reply for new and repeat visitors: reveals nothing about our data.
        return redirect()->route('quote.create', $company->public_key)
            ->with('status', 'Thank you! We will contact you shortly.');
    }
}
