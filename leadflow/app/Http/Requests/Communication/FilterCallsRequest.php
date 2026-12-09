<?php

namespace App\Http\Requests\Communication;

use App\Enums\CallChannel;
use App\Enums\CallOutcome;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FilterCallsRequest extends FormRequest
{
    // A bad filter value goes back to the unfiltered page.
    protected $redirectRoute = 'communications.index';

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            // Ignored for sales users: visibleTo() already limits them to their own.
            'user_id' => ['nullable', 'integer'],
            'channel' => ['nullable', Rule::enum(CallChannel::class)],
            'outcome' => ['nullable', Rule::enum(CallOutcome::class)],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', ...($this->filled('from') ? ['after_or_equal:from'] : [])],
        ];
    }
}
