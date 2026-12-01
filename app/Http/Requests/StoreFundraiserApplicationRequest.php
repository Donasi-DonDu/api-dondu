<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreFundraiserApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'phone' => ['sometimes', 'string', 'max:20'],
            'bank_name' => ['sometimes', 'nullable', 'string', 'max:100'],
            'bank_account_number' => ['sometimes', 'nullable', 'string', 'max:50'],
            'bank_account_name' => ['sometimes', 'nullable', 'string', 'max:150'],
            'agreed_terms' => ['required', 'accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'bank_name.required' => trans('fundraiser.bank_name_required'),
            'bank_account_number.required' => trans('fundraiser.bank_account_number_required'),
            'bank_account_name.required' => trans('fundraiser.bank_account_name_required'),
            'agreed_terms.accepted' => trans('fundraiser.terms_required'),
        ];
    }
}
