<?php

namespace App\Http\Requests\Communication;

use App\Enums\CallOutcome;
use App\Support\SubjectContacts;
use Illuminate\Validation\Rule;

class StoreCallLogRequest extends SubjectRequest
{
    protected $errorBag = 'call';

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            // Only a number that belongs to this record.
            'phone' => ['required', Rule::in(array_keys(SubjectContacts::phones($this->subject())))],
            'outcome' => ['required', Rule::enum(CallOutcome::class)],
            'minutes' => ['nullable', 'integer', 'between:0,600'],
            'seconds' => ['nullable', 'integer', 'between:0,59'],
            'call_notes' => ['nullable', 'string', 'max:5000'],
            'follow_up_at' => ['nullable', 'date_format:Y-m-d\TH:i', 'after_or_equal:today'],
            'follow_up_title' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['call_notes' => 'notes', 'follow_up_at' => 'follow-up date'];
    }
}
