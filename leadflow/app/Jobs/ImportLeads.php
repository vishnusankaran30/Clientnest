<?php

namespace App\Jobs;

use App\Enums\LeadSource;
use App\Models\Company;
use App\Models\LeadImport;
use App\Services\Intake\CsvLeadParser;
use App\Services\Intake\LeadIntakeService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ImportLeads implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly LeadImport $import)
    {
    }

    public function handle(CsvLeadParser $parser, LeadIntakeService $intake): void
    {
        if ($this->import->status !== LeadImport::QUEUED) {
            return; // already handled
        }

        $company = Company::findOrFail($this->import->company_id);
        $result = $parser->parse((string) Storage::disk('local')->get($this->import->path), $company->id);

        // All or nothing: a crash half way leaves no partial import.
        DB::transaction(function () use ($company, $result, $intake) {
            $imported = 0;

            foreach ($result['valid'] as $row) {
                $imported += $intake->intake($company, LeadSource::Import, $row)->created ? 1 : 0;
            }

            $this->import->imported_count = $imported;
            $this->import->skipped_count = count($result['errors']) + count($result['valid']) - $imported;
            $this->import->status = LeadImport::COMPLETED;
            $this->import->save();
        });

        Storage::disk('local')->delete($this->import->path); // holds personal data
    }

    /** Called by the queue if the job throws. */
    public function failed(?Throwable $exception): void
    {
        $this->import->status = LeadImport::FAILED;
        $this->import->save();
    }
}
