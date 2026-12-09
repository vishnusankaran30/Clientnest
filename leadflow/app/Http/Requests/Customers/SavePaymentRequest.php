<?php

namespace App\Http\Requests\Customers;

use App\Enums\PaymentMethod;
use Illuminate\Validation\Rule;

class SavePaymentRequest extends CustomerChildRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            // Only this customer's deals: another customer's id is rejected.
            'deal_id' => ['required', 'integer', Rule::exists('deals', 'id')->where('customer_id', $this->route('customer')->id)],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999999.99'],
            'paid' => ['required', 'boolean'],
            'due_date' => ['nullable', 'required_if:paid,0', 'date_format:Y-m-d'],
            'paid_on' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'method' => ['nullable', Rule::enum(PaymentMethod::class)],
            'reference' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['due_date.required_if' => 'Enter a due date for an unpaid amount.'];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['deal_id' => 'deal'];
    }
}
