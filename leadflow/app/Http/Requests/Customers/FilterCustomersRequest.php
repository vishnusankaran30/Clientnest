<?php

namespace App\Http\Requests\Customers;

use App\Enums\CustomerStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FilterCustomersRequest extends FormRequest
{
    // Bad filters go back to the unfiltered list (avoids a redirect loop).
    protected $redirectRoute = 'customers.index';

    public function authorize(): bool
    {
        return true; // results are limited by Customer::visibleTo()
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(CustomerStatus::class)],
            'tag' => ['nullable', 'string', 'max:30'],
            'city' => ['nullable', 'string', 'max:100'],
            'owner_id' => ['nullable', 'integer'],
        ];
    }
}
