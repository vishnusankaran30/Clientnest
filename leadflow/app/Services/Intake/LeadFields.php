<?php

namespace App\Services\Intake;

/** Validation shared by every outside source: website, CSV and webhook. */
class LeadFields
{
    /**
     * @return array<string, array<int, string>>
     */
    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'required_without:phone', 'string', 'email:rfc', 'max:255'],
            'phone' => ['nullable', 'required_without:email', 'string', 'regex:/^\+?[0-9\s\-().]{7,20}$/'],
            'value' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
        ];
    }
}
