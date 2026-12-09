<?php

namespace App\Http\Controllers\Customers;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customers\FilterCustomersRequest;
use App\Services\Customers\CustomerCsvExporter;
use App\Support\Audit;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CustomerExportController extends Controller
{
    public function __invoke(FilterCustomersRequest $request, CustomerCsvExporter $exporter): StreamedResponse
    {
        $user = $request->user();
        $filters = $request->validated();

        Audit::log('customers.exported'); // bulk data leaving the app

        return response()->streamDownload(function () use ($exporter, $user, $filters) {
            $handle = fopen('php://output', 'w');
            $exporter->write($user, $filters, $handle);
            fclose($handle);
        }, 'customers-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
