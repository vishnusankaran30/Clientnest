<?php

namespace App\Http\Controllers\Customers;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customers\ConvertLeadRequest;
use App\Models\Lead;
use App\Services\Customers\LeadConversionService;
use Illuminate\Http\RedirectResponse;

class LeadConversionController extends Controller
{
    public function __invoke(ConvertLeadRequest $request, Lead $lead, LeadConversionService $conversion): RedirectResponse
    {
        $customer = $conversion->convert($request->user(), $lead, $request->validated());

        return redirect()->route('customers.show', $customer)->with('status', 'Lead converted to customer.');
    }
}
