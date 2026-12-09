<?php

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    protected $errorBag = 'updateProfile';

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Changing the email needs the current password: whoever controls the email
     * can reset the password, so this protects against a hijacked session.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $emailChanged = $this->input('email') !== $this->user()->email;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required', 'string', 'email:rfc', 'max:255',
                Rule::unique('users', 'email')->ignore($this->user()->id),
            ],
            'current_password' => $emailChanged ? ['required', 'string', 'current_password'] : ['exclude'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => is_string($this->email) ? strtolower(trim($this->email)) : $this->email,
        ]);
    }
}
