<?php

namespace App\Http\Requests\Leads;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class StoreNoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Used by both lead and customer routes.
        Gate::authorize('update', $this->route('lead') ?? $this->route('customer'));

        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return ['body' => ['required', 'string', 'max:5000']];
    }
}
