<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->email)) {
            $this->merge([
                'email' => strtolower(trim($this->email)),
            ]);
        }
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'registration_token' => ['required', 'string'],
            'email' => ['nullable', 'email:rfc', 'max:150', Rule::unique('users', 'email')],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+()\-\s]+$/'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'terms' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'registration_token.required' => trans('auth.registration_token_required'),
            'email.email' => trans('auth.email_invalid'),
            'email.max' => trans('auth.email_max'),
            'email.unique' => trans('auth.email_already_used'),
            'name.required' => trans('auth.name_required'),
            'phone.required' => trans('auth.phone_required'),
            'phone.regex' => trans('auth.phone_invalid'),
            'password.required' => trans('auth.password_required'),
            'password.min' => trans('auth.password_min'),
            'password.confirmed' => trans('auth.password_confirmed'),
            'terms.accepted' => trans('auth.terms_required'),
        ];
    }
}
