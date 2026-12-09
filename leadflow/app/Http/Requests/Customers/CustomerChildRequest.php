<?php

namespace App\Http\Requests\Customers;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Contacts, deals and payments: whoever may update the customer may save them. */
abstract class CustomerChildRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::authorize('update', $this->route('customer'));

        return true;
    }
}
