<?php

namespace App\Http\Requests\Communication;

use App\Models\Customer;
use App\Models\Lead;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Base for actions on a lead or customer. */
abstract class SubjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::authorize('update', $this->subject());

        return true;
    }

    public function subject(): Lead|Customer
    {
        return $this->route('lead') ?? $this->route('customer');
    }
}
