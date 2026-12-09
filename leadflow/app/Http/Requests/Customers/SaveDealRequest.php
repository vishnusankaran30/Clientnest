<?php

namespace App\Http\Requests\Customers;

use App\Enums\DealStatus;
use Illuminate\Validation\Rule;

class SaveDealRequest extends CustomerChildRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'status' => ['required', Rule::enum(DealStatus::class)],
            'expected_close_date' => ['nullable', 'date_format:Y-m-d'],
            'renewal_date' => ['nullable', 'date_format:Y-m-d'],
        ];
    }
}
