<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterCompleteRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => is_string($this->email) ? strtolower(trim($this->email)) : $this->email,
        ]);
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'email:rfc', 'max:150'],
            'registration_token' => ['required', 'string', 'size:64'],
            'username' => ['required', 'string', 'max:150', 'unique:users,username'],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+()\-\s]+$/'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'terms' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'username.required' => trans('auth.username_required'),
            'username.unique' => trans('auth.username_unique'),
            'username.max' => trans('auth.username_max'),
            'email.required' => trans('auth.email_required'),
            'email.email' => trans('auth.email_invalid'),
            'email.max' => trans('auth.email_max'),
            'registration_token.required' => trans('auth.reset_token_required'),
            'registration_token.size' => trans('auth.reset_token_required'),
            'name.required' => trans('auth.name_required'),
            'phone.regex' => trans('auth.phone_invalid'),
            'password.required' => trans('auth.password_required'),
            'password.min' => trans('auth.password_min'),
            'password.confirmed' => trans('auth.password_confirmed'),
            'terms.accepted' => trans('auth.terms_required'),
        ];
    }
}
