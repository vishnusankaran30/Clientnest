<?php

namespace App\Http\Controllers\Communication;

use App\Http\Controllers\Controller;
use App\Http\Requests\Communication\LogWhatsappRequest;
use App\Http\Requests\Communication\StoreCallLogRequest;
use App\Models\Customer;
use App\Models\Lead;
use App\Services\Communication\CallLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

class ContactLogController extends Controller
{
    public function __construct(private readonly CallLogService $calls)
    {
    }

    // Separate lead/customer methods so Laravel can bind the model from the URL.
    public function leadCall(StoreCallLogRequest $request, Lead $lead): RedirectResponse
    {
        return $this->call($request, $lead);
    }

    public function customerCall(StoreCallLogRequest $request, Customer $customer): RedirectResponse
    {
        return $this->call($request, $customer);
    }

    public function leadWhatsapp(LogWhatsappRequest $request, Lead $lead): Response
    {
        return $this->whatsapp($request, $lead);
    }

    public function customerWhatsapp(LogWhatsappRequest $request, Customer $customer): Response
    {
        return $this->whatsapp($request, $customer);
    }

    private function call(StoreCallLogRequest $request, Lead|Customer $subject): RedirectResponse
    {
        $this->calls->logCall($request->user(), $subject, $request->validated());

        return back()->with('status', 'Call logged.');
    }

    private function whatsapp(LogWhatsappRequest $request, Lead|Customer $subject): Response
    {
        $this->calls->logWhatsapp($request->user(), $subject, $request->validated('phone'), $request->validated('message'));

        return response()->noContent();
    }
}
