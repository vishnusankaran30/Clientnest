<?php

namespace App\Http\Requests\Leads;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class StoreFollowUpRequest extends FormRequest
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
        return [
            'title' => ['required', 'string', 'max:255'],
            // The format sent by <input type="datetime-local">.
            'due_at' => ['required', 'date_format:Y-m-d\TH:i', 'after_or_equal:today'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['due_at' => 'due date'];
    }
}
