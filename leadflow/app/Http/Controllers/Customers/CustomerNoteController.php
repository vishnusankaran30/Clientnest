<?php

namespace App\Http\Controllers\Customers;

use App\Http\Controllers\Controller;
use App\Http\Requests\Leads\StoreNoteRequest;
use App\Models\Customer;
use App\Models\Note;
use App\Services\Leads\NoteService;
use Illuminate\Http\RedirectResponse;

class CustomerNoteController extends Controller
{
    public function store(StoreNoteRequest $request, Customer $customer, NoteService $notes): RedirectResponse
    {
        $notes->add($request->user(), $customer, $request->validated('body'));

        return redirect()->route('customers.show', [$customer, 'tab' => 'activity'])->with('status', 'Note added.');
    }

    public function destroy(Customer $customer, Note $note): RedirectResponse
    {
        $note->delete(); // authorised by NotePolicy on the route

        return redirect()->route('customers.show', [$customer, 'tab' => 'activity'])->with('status', 'Note deleted.');
    }
}
