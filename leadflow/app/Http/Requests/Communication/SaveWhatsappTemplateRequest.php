<?php

namespace App\Http\Requests\Communication;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SaveWhatsappTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        // An existing template must also belong to our company.
        if ($this->route('template')) {
            Gate::authorize('manage', $this->route('template'));
        }

        return $this->user()->isAdmin();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('whatsapp_templates')
                ->where('company_id', $this->user()->company_id)
                ->ignore($this->route('template'))],
            'body' => ['required', 'string', 'max:1000'],
        ];
    }
}
