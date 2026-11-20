<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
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

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'max:150'],
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email:rfc', 'max:150'],
            'phone' => ['string', 'max:20', 'regex:/^[0-9+()\-\s]+$/'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'terms' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'username.required' => trans('auth.username_required'),
            'name.required' => trans('auth.name_required'),
            'email.required' => trans('auth.email_required'),
            'email.email' => trans('auth.email_invalid'),
            'phone.regex' => trans('auth.phone_invalid'),
            'password.required' => trans('auth.password_required'),
            'password.min' => trans('auth.password_min'),
            'password.confirmed' => trans('auth.password_confirmed'),
            'terms.accepted' => trans('auth.terms_required'),
        ];
    }
}
