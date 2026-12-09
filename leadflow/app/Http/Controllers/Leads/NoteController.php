<?php

namespace App\Http\Controllers\Leads;

use App\Http\Controllers\Controller;
use App\Http\Requests\Leads\StoreNoteRequest;
use App\Models\Lead;
use App\Models\Note;
use App\Services\Leads\NoteService;
use Illuminate\Http\RedirectResponse;

class NoteController extends Controller
{
    public function store(StoreNoteRequest $request, Lead $lead, NoteService $notes): RedirectResponse
    {
        $notes->add($request->user(), $lead, $request->validated('body'));

        return redirect()->route('leads.show', $lead)->with('status', 'Note added.');
    }

    public function destroy(Lead $lead, Note $note): RedirectResponse
    {
        $note->delete();

        return redirect()->route('leads.show', $lead)->with('status', 'Note deleted.');
    }
}
