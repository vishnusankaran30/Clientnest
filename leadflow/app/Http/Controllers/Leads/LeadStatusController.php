<?php

namespace App\Http\Controllers\Leads;

use App\Enums\LeadStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Leads\ChangeLeadStatusRequest;
use App\Models\Lead;
use App\Services\Leads\LeadService;
use App\Services\Leads\PipelineService;
use Illuminate\Http\JsonResponse;

/** JSON endpoint called by the board when a card is dropped. */
class LeadStatusController extends Controller
{
    public function __invoke(
        ChangeLeadStatusRequest $request,
        Lead $lead,
        LeadService $leads,
        PipelineService $pipeline,
    ): JsonResponse {
        $leads->changeStatus($request->user(), $lead, LeadStatus::from($request->validated('status')));

        return response()->json([
            'status' => $lead->status->value,
            'columns' => $pipeline->summaries($request->user()), // fresh headers
        ]);
    }
}
