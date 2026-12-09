<?php

namespace App\Http\Controllers\Leads;

use App\Http\Controllers\Controller;
use App\Http\Requests\Intake\UploadLeadsRequest;
use App\Jobs\ImportLeads;
use App\Models\LeadImport;
use App\Services\Intake\CsvLeadParser;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Upload -> preview -> confirm -> queued job. Admin only (see routes). */
class LeadImportController extends Controller
{
    private const PREVIEW_ROWS = 20;

    private const PREVIEW_ERRORS = 100;

    public function create(Request $request): View
    {
        return view('leads.import', [
            'imports' => LeadImport::where('company_id', $request->user()->company_id)->latest('id')->limit(10)->get(),
        ]);
    }

    public function sample(): BinaryFileResponse
    {
        return response()->download(storage_path('samples/leads.csv'), 'clientnest-sample.csv');
    }

    public function store(UploadLeadsRequest $request, CsvLeadParser $parser): RedirectResponse
    {
        $file = $request->file('file');
        $companyId = $request->user()->company_id;

        $parser->parse((string) $file->get(), $companyId); // rejects unusable files before saving

        $import = new LeadImport();
        $import->company_id = $companyId;
        $import->user_id = $request->user()->id;
        $import->original_name = $file->getClientOriginalName(); // shown only, never used as a path
        $import->path = $file->store('imports', 'local'); // private disk, random name
        $import->save();

        return redirect()->route('leads.import.show', $import);
    }

    public function show(LeadImport $import, CsvLeadParser $parser): View
    {
        Gate::authorize('manage', $import);

        $result = null;

        if ($import->status === LeadImport::PREVIEW) {
            $result = $parser->parse((string) Storage::disk('local')->get($import->path), $import->company_id);
        }

        return view('leads.import-show', [
            'import' => $import,
            'result' => $result,
            'previewRows' => self::PREVIEW_ROWS,
            'previewErrors' => self::PREVIEW_ERRORS,
        ]);
    }

    public function confirm(LeadImport $import): RedirectResponse
    {
        Gate::authorize('manage', $import);

        // A single conditional update: a double click queues only one job.
        $claimed = LeadImport::whereKey($import->id)
            ->where('status', LeadImport::PREVIEW)
            ->update(['status' => LeadImport::QUEUED]);

        if ($claimed) {
            ImportLeads::dispatch($import->refresh());
            Audit::log('leads.import_confirmed', ['import_id' => $import->id]);
        }

        return redirect()->route('leads.import.show', $import)->with('status', 'Import started.');
    }
}
