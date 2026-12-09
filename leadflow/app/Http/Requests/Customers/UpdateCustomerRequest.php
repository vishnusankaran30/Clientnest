<?php

namespace App\Http\Requests\Customers;

use App\Enums\CustomerStatus;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Same field rules as conversion, minus the contact and deal extras. */
class UpdateCustomerRequest extends ConvertLeadRequest
{
    protected $errorBag = 'default';

    public function authorize(): bool
    {
        Gate::authorize('update', $this->route('customer'));

        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $rules = parent::rules();
        unset($rules['designation'], $rules['deal_title']);

        return $rules + [
            'status' => ['required', Rule::enum(CustomerStatus::class)],
            // Only admins reassign; the new owner must be an active colleague (or unchanged).
            'owner_id' => $this->user()->isAdmin() ? [
                'nullable',
                'integer',
                Rule::exists('users', 'id')
                    ->where('company_id', $this->user()->company_id)
                    ->where(fn ($query) => $query->where(fn ($query) => $query
                        ->whereNull('deactivated_at')
                        ->orWhere('id', $this->route('customer')->owner_id))),
            ] : ['exclude'],
        ];
    }
}
