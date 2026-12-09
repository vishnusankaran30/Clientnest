<?php

namespace App\Http\Controllers\Leads;

use App\Http\Controllers\Controller;
use App\Http\Requests\Leads\StoreFollowUpRequest;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Services\Leads\FollowUpService;
use Illuminate\Http\RedirectResponse;

class FollowUpController extends Controller
{
    public function __construct(private readonly FollowUpService $followUps)
    {
    }

    public function store(StoreFollowUpRequest $request, Lead $lead): RedirectResponse
    {
        $this->followUps->schedule($request->user(), $lead, $request->validated());

        return redirect()->route('leads.show', $lead)->with('status', 'Follow-up scheduled.');
    }

    public function complete(Lead $lead, FollowUp $followUp): RedirectResponse
    {
        $this->followUps->complete($followUp);

        // back(): this button is also used on the dashboard.
        return back()->with('status', 'Follow-up completed.');
    }

    public function destroy(Lead $lead, FollowUp $followUp): RedirectResponse
    {
        $followUp->delete();

        return redirect()->route('leads.show', $lead)->with('status', 'Follow-up deleted.');
    }
}
