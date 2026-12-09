<?php

namespace App\Http\Requests\Communication;

use App\Support\SubjectContacts;
use Illuminate\Validation\Rule;

class LogWhatsappRequest extends SubjectRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'phone' => ['required', Rule::in(array_keys(SubjectContacts::phones($this->subject())))],
            'message' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
