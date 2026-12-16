<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ExchangeGoogleCodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:128'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => trans('auth.google_code_required'),
        ];
    }
}
