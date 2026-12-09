<?php

namespace App\Http\Requests\Leads;

use App\Enums\LeadStatus;
use App\Models\Lead;
use App\Services\Leads\LeadDuplicateFinder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Used for both create and update. */
class SaveLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        if ($lead = $this->route('lead')) {
            Gate::authorize('update', $lead);
        }

        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'required_without:phone', 'string', 'email:rfc', 'max:255'],
            'phone' => ['nullable', 'required_without:email', 'string', 'regex:/^\+?[0-9\s\-().]{7,20}$/'],
            'status' => ['required', Rule::enum(LeadStatus::class)->except(LeadStatus::Converted)],
            'value' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'assigned_to' => $this->assigneeRules(),
        ];
    }

    /**
     * Duplicate check, run after the basic rules pass.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            /** @var Lead|null $lead */
            $lead = $this->route('lead');
            $finder = app(LeadDuplicateFinder::class);

            foreach (['email', 'phone'] as $field) {
                // When editing, only check a value that actually changed.
                if ($lead && $this->input($field) === $lead->{$field}) {
                    continue;
                }

                $duplicate = $finder->find($this->user()->company_id, $field, $this->input($field), $lead?->id);

                if ($duplicate) {
                    // Name the lead only to someone who is allowed to see it.
                    $detail = $this->user()->can('view', $duplicate) ? ' ('.$duplicate->name.')' : '';

                    $validator->errors()->add($field, "A lead with this {$field} already exists{$detail}.");
                }
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.required_without' => 'Enter an email or a phone number.',
            'phone.required_without' => 'Enter a phone number or an email.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => is_string($this->email) ? strtolower(trim($this->email)) : $this->email,
            'value' => $this->input('value') ?? 0,
        ]);
    }

    /**
     * Only admins assign leads. The new owner must be an active user of the same
     * company (or the current owner, so old leads stay editable).
     *
     * @return array<int, mixed>
     */
    private function assigneeRules(): array
    {
        if (! $this->user()->isAdmin()) {
            return ['exclude'];
        }

        $current = $this->route('lead')?->assigned_to;

        return [
            'nullable',
            'integer',
            Rule::exists('users', 'id')
                ->where('company_id', $this->user()->company_id)
                ->where(fn ($query) => $query->where(
                    fn ($query) => $query->whereNull('deactivated_at')->orWhere('id', $current),
                )),
        ];
    }
}
