<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CompleteGoogleRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'registration_token' => ['required', 'string'],
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+()\-\s]+$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'registration_token.required' => trans('auth.registration_token_required'),
            'name.required' => trans('auth.name_required'),
            'name.min' => trans('auth.name_min'),
            'name.max' => trans('auth.name_max'),
            'phone.required' => trans('auth.phone_required'),
            'phone.max' => trans('auth.phone_max'),
            'phone.regex' => trans('auth.phone_invalid'),
        ];
    }
}
