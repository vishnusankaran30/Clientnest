<?php

namespace App\Http\Requests\Leads;

use App\Enums\LeadSource;
use App\Enums\LeadStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FilterLeadsRequest extends FormRequest
{
    // Bad filters go back to the unfiltered list (avoids a redirect loop).
    protected $redirectRoute = 'leads.index';

    public function authorize(): bool
    {
        return true; // results are limited by Lead::visibleTo()
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(LeadStatus::class)],
            'source' => ['nullable', Rule::enum(LeadSource::class)],
            'assigned_to' => ['nullable', 'string', 'regex:/^(unassigned|\d+)$/'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => array_merge(
                ['nullable', 'date_format:Y-m-d'],
                $this->filled('from') ? ['after_or_equal:from'] : [],
            ),
        ];
    }
}
