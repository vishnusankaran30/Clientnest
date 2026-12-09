<?php

namespace App\Http\Requests\Customers;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class ConvertLeadRequest extends FormRequest
{
    /** Errors go to their own bag, so the modal can reopen and show them. */
    protected $errorBag = 'convert';

    public function authorize(): bool
    {
        // "view", not "update": a second attempt should get a clear message, not a 403.
        // LeadConversionService checks the lead's state.
        Gate::authorize('view', $this->route('lead'));

        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'designation' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'string', 'email:rfc', 'max:255'],
            'phone' => ['nullable', 'string', 'regex:/^\+?[0-9\s\-().]{7,20}$/'],
            // Indian GSTIN: state code, PAN, entity number, "Z", check character.
            'gst_number' => ['nullable', 'string', 'regex:/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/'],
            'address' => ['nullable', 'string', 'max:1000'],
            'city' => ['nullable', 'string', 'max:100'],
            'tags' => ['array', 'max:10'],
            'tags.*' => ['string', 'max:30'],
            'deal_title' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'gst_number.regex' => 'Enter a valid 15-character GST number.',
            'tags.max' => 'Use at most 10 tags.',
            'tags.*.max' => 'Each tag can be at most 30 characters.',
        ];
    }

    protected function prepareForValidation(): void
    {
        // The form sends tags as "retail, vip"; store them as a clean list.
        $tags = is_string($this->input('tags'))
            ? Str::of($this->input('tags'))->explode(',')->map(fn ($tag) => trim($tag))->filter()->unique()->values()->all()
            : [];

        $this->merge([
            'tags' => $tags,
            'gst_number' => is_string($this->gst_number) ? Str::upper(trim($this->gst_number)) : $this->gst_number,
            'email' => is_string($this->email) ? Str::lower(trim($this->email)) : $this->email,
        ]);
    }
}
