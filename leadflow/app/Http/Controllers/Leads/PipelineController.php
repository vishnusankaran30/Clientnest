<?php

namespace App\Http\Controllers\Leads;

use App\Http\Controllers\Controller;
use App\Services\Leads\PipelineService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PipelineController extends Controller
{
    public function __invoke(Request $request, PipelineService $pipeline): View
    {
        return view('pipeline.index', ['columns' => $pipeline->columns($request->user())]);
    }
}
