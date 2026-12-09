<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Leads\FilterLeadsRequest;
use App\Http\Requests\Leads\SaveLeadRequest;
use App\Http\Resources\LeadResource;
use App\Models\Lead;
use App\Services\Leads\LeadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/** Same requests, policies and service as the web pages; only the output differs. */
class LeadController extends Controller
{
    public function __construct(private readonly LeadService $leads)
    {
    }

    public function index(FilterLeadsRequest $request): AnonymousResourceCollection
    {
        $leads = Lead::query()
            ->visibleTo($request->user())
            ->filter($request->validated())
            ->with('assignee')
            ->latest()
            ->latest('id')
            ->paginate($this->perPage($request))
            ->withQueryString();

        return LeadResource::collection($leads); // adds "links" and "meta" for paging
    }

    public function store(SaveLeadRequest $request): JsonResponse
    {
        $lead = $this->leads->create($request->user(), $request->validated());

        return (new LeadResource($lead->load('assignee')))->response()->setStatusCode(201);
    }

    public function show(Lead $lead): LeadResource
    {
        Gate::authorize('view', $lead);

        return new LeadResource($lead->load('assignee'));
    }

    public function update(SaveLeadRequest $request, Lead $lead): LeadResource
    {
        $this->leads->update($request->user(), $lead, $request->validated());

        return new LeadResource($lead->load('assignee'));
    }

    public function destroy(Request $request, Lead $lead): Response
    {
        Gate::authorize('delete', $lead);

        $this->leads->delete($request->user(), $lead);

        return response()->noContent();
    }
}
