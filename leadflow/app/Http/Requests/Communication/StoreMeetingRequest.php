<?php

namespace App\Http\Requests\Communication;

class StoreMeetingRequest extends SubjectRequest
{
    protected $errorBag = 'meeting';

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'meeting_title' => ['required', 'string', 'max:255'],
            'scheduled_at' => ['required', 'date_format:Y-m-d\TH:i', 'after:now'],
            'duration_minutes' => ['required', 'integer', 'between:5,480'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['meeting_title' => 'title', 'scheduled_at' => 'date and time', 'duration_minutes' => 'duration'];
    }
}
