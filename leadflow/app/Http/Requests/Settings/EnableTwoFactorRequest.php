<?php

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;

/** Stops someone at an unlocked screen adding their own authenticator and locking the owner out. */
class EnableTwoFactorRequest extends FormRequest
{
    protected $errorBag = 'enableTwoFactor';

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return ['current_password' => ['required', 'string', 'current_password']];
    }
}
