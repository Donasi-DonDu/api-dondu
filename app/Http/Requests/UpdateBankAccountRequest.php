<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBankAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'bank_name' => ['required', 'string', 'max:100'],
            'bank_account_number' => ['required', 'string', 'max:50'],
            'bank_account_holder' => ['required', 'string', 'max:150'],
        ];
    }

    public function messages(): array
    {
        return [
            'bank_name.required' => trans('fundraiser.bank_name_required'),
            'bank_account_number.required' => trans('fundraiser.bank_account_number_required'),
            'bank_account_holder.required' => trans('fundraiser.bank_account_name_required'),
        ];
    }
}
