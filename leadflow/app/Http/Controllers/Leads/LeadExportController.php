<?php

namespace App\Http\Controllers\Leads;

use App\Http\Controllers\Controller;
use App\Http\Requests\Leads\FilterLeadsRequest;
use App\Services\Leads\LeadCsvExporter;
use App\Support\Audit;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LeadExportController extends Controller
{
    public function __invoke(FilterLeadsRequest $request, LeadCsvExporter $exporter): StreamedResponse
    {
        $user = $request->user();
        $filters = $request->validated();

        Audit::log('leads.exported'); // bulk data leaving the app

        return response()->streamDownload(function () use ($exporter, $user, $filters) {
            $handle = fopen('php://output', 'w');
            $exporter->write($user, $filters, $handle);
            fclose($handle);
        }, 'leads-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
