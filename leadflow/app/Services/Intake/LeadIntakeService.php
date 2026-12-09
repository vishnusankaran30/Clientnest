<?php

namespace App\Services\Intake;

use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use App\Models\Company;
use App\Models\Lead;
use App\Services\Leads\LeadDuplicateFinder;
use App\Services\Leads\NoteService;
use Illuminate\Support\Str;

/**
 * Creates leads that arrive from outside. They start unassigned, so an admin
 * can hand them out. A matching email or phone never creates a second lead.
 */
class LeadIntakeService
{
    public function __construct(
        private readonly LeadDuplicateFinder $duplicates,
        private readonly NoteService $notes,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data  validated against LeadFields (plus optional status, message)
     */
    public function intake(Company $company, LeadSource $source, array $data): IntakeResult
    {
        $email = filled($data['email'] ?? null) ? Str::lower(trim($data['email'])) : null;
        $phone = $data['phone'] ?? null;

        $existing = $this->duplicates->find($company->id, 'email', $email)
            ?? $this->duplicates->find($company->id, 'phone', $phone);

        $lead = $existing ?? new Lead();

        if ($existing === null) {
            $lead->fill([
                'name' => $data['name'],
                'email' => $email,
                'phone' => $phone,
                'value' => $data['value'] ?? 0,
                'status' => $data['status'] ?? LeadStatus::New,
            ]);
            $lead->company_id = $company->id;
            $lead->source = $source;
            $lead->save();
        }

        // Keep a repeat enquiry's message instead of losing it.
        if (filled($data['message'] ?? null)) {
            $this->notes->add(null, $lead, $source->label().' enquiry: '.$data['message']);
        }

        return new IntakeResult($lead, $existing === null);
    }
}
