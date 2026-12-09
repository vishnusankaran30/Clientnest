<?php

namespace App\Http\Requests\Intake;

use App\Services\Intake\LeadFields;
use Illuminate\Foundation\Http\FormRequest;

class QuoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // public form
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        // Visitors cannot set a value or status.
        $rules = LeadFields::rules();
        unset($rules['value']);

        return $rules + ['message' => ['nullable', 'string', 'max:2000']];
    }
}
