<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Leads\StoreNoteRequest;
use App\Http\Resources\NoteResource;
use App\Models\Lead;
use App\Models\Note;
use App\Services\Leads\NoteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class NoteController extends Controller
{
    public function index(Request $request, Lead $lead): AnonymousResourceCollection
    {
        Gate::authorize('view', $lead);

        return NoteResource::collection(
            $lead->notes()->with('user')->latest('id')->paginate($this->perPage($request))->withQueryString(),
        );
    }

    public function store(StoreNoteRequest $request, Lead $lead, NoteService $notes): JsonResponse
    {
        $note = $notes->add($request->user(), $lead, $request->validated('body'));

        return (new NoteResource($note))->response()->setStatusCode(201);
    }

    public function destroy(Lead $lead, Note $note): Response
    {
        $note->delete();

        return response()->noContent();
    }
}
