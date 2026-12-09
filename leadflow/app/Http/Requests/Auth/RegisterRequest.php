<?php

namespace App\Http\Requests\Auth;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Public endpoint: anyone may attempt to sign up (guests only, via route middleware).
        return true;
    }

    /**
     * Normalise input before validation so "Bob@X.com " and "bob@x.com" are the same email.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => is_string($this->email) ? strtolower(trim($this->email)) : $this->email,
        ]);
    }

    /**
     * @return array<string, array<int, ValidationRule|string|Password>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'company_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email:rfc', 'max:255', 'unique:users,email'],
            // "confirmed" requires a matching password_confirmation field.
            'password' => ['required', 'confirmed', Password::defaults()],
        ];
    }
}
