<?php

namespace App\Http\Controllers\Communication;

use App\Http\Controllers\Controller;
use App\Enums\MeetingStatus;
use App\Http\Requests\Communication\StoreMeetingRequest;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\Meeting;
use App\Services\Communication\MeetingService;
use App\Support\SubjectContacts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class MeetingController extends Controller
{
    public function __construct(private readonly MeetingService $meetings)
    {
    }

    public function storeForLead(StoreMeetingRequest $request, Lead $lead): RedirectResponse
    {
        return $this->store($request, $lead);
    }

    public function storeForCustomer(StoreMeetingRequest $request, Customer $customer): RedirectResponse
    {
        return $this->store($request, $customer);
    }

    public function show(Meeting $meeting): View
    {
        Gate::authorize('view', $meeting);

        $subject = $meeting->meetable;

        return view('communications.meeting', [
            'meeting' => $meeting,
            'subject' => $subject,
            'phones' => SubjectContacts::phones($subject),
            'emails' => SubjectContacts::emails($subject),
            'isOpen' => $meeting->status === MeetingStatus::Scheduled,
        ]);
    }

    public function email(Request $request, Meeting $meeting): RedirectResponse
    {
        Gate::authorize('update', $meeting);
        abort_unless($meeting->status === MeetingStatus::Scheduled, 403, 'This meeting is not open.');

        // Only addresses saved on the record: this must not become a way to email anyone.
        $data = $request->validate([
            'email' => ['required', Rule::in(array_keys(SubjectContacts::emails($meeting->meetable)))],
        ]);

        try {
            $this->meetings->sendInvitation($request->user(), $meeting, $data['email']);
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors(['form' => 'The email could not be sent. Check the mail settings.']);
        }

        return back()->with('status', "Invitation sent to {$data['email']}.");
    }

    public function cancel(Request $request, Meeting $meeting): RedirectResponse
    {
        Gate::authorize('update', $meeting);

        $this->meetings->cancel($request->user(), $meeting);

        return back()->with('status', 'Meeting cancelled.');
    }

    private function store(StoreMeetingRequest $request, Lead|Customer $subject): RedirectResponse
    {
        $meeting = $this->meetings->schedule($request->user(), $subject, $request->validated());

        return redirect()->route('meetings.show', $meeting)->with('status', 'Meeting scheduled.');
    }
}
