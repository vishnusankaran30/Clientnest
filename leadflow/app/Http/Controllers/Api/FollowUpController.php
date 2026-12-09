<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Leads\StoreFollowUpRequest;
use App\Http\Resources\FollowUpResource;
use App\Models\FollowUp;
use App\Models\Lead;
use App\Services\Leads\FollowUpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class FollowUpController extends Controller
{
    public function __construct(private readonly FollowUpService $followUps)
    {
    }

    public function index(Request $request, Lead $lead): AnonymousResourceCollection
    {
        Gate::authorize('view', $lead);

        return FollowUpResource::collection(
            $lead->followUps()->orderBy('due_at')->orderBy('id')->paginate($this->perPage($request))->withQueryString(),
        );
    }

    public function store(StoreFollowUpRequest $request, Lead $lead): JsonResponse
    {
        $followUp = $this->followUps->schedule($request->user(), $lead, $request->validated());

        return (new FollowUpResource($followUp))->response()->setStatusCode(201);
    }

    public function complete(Lead $lead, FollowUp $followUp): FollowUpResource
    {
        $this->followUps->complete($followUp);

        return new FollowUpResource($followUp);
    }

    public function destroy(Lead $lead, FollowUp $followUp): Response
    {
        $followUp->delete();

        return response()->noContent();
    }
}
