<?php

namespace App\Http\Controllers\Customers;

use App\Http\Controllers\Controller;
use App\Http\Requests\Leads\StoreFollowUpRequest;
use App\Models\Customer;
use App\Models\FollowUp;
use App\Services\Leads\FollowUpService;
use Illuminate\Http\RedirectResponse;

class CustomerFollowUpController extends Controller
{
    public function __construct(private readonly FollowUpService $followUps)
    {
    }

    public function store(StoreFollowUpRequest $request, Customer $customer): RedirectResponse
    {
        $this->followUps->schedule($request->user(), $customer, $request->validated());

        return redirect()->route('customers.show', [$customer, 'tab' => 'activity'])->with('status', 'Follow-up scheduled.');
    }

    public function complete(Customer $customer, FollowUp $followUp): RedirectResponse
    {
        $this->followUps->complete($followUp);

        // back(): this button is also used on the dashboard.
        return back()->with('status', 'Follow-up completed.');
    }

    public function destroy(Customer $customer, FollowUp $followUp): RedirectResponse
    {
        $followUp->delete();

        return redirect()->route('customers.show', [$customer, 'tab' => 'activity'])->with('status', 'Follow-up deleted.');
    }
}
