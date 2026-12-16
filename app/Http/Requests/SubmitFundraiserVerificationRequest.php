<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SubmitFundraiserVerificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:150'],
            'nik' => ['required', 'digits:16'],
            'birth_place' => ['required', 'string', 'max:100'],
            'birth_date' => ['required', 'date', 'before:today'],
            'phone' => ['required', 'string', 'max:25'],
            'ktp_address' => ['required', 'string', 'max:500'],
            'gender' => ['required', 'in:male,female'],
            'bank_name' => ['required', 'string', 'max:100'],
            'bank_account_number' => ['required', 'string', 'max:50'],
            'bank_account_holder' => ['required', 'string', 'max:150'],
            'agreed_terms' => ['required', 'accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'nik.required' => trans('fundraiser.ktp_number_required'),
            'nik.digits' => trans('fundraiser.ktp_number_digits'),
            'bank_name.required' => trans('fundraiser.bank_name_required'),
            'bank_account_number.required' => trans('fundraiser.bank_account_number_required'),
            'bank_account_holder.required' => trans('fundraiser.bank_account_name_required'),
            'agreed_terms.required' => trans('fundraiser.terms_required'),
            'agreed_terms.accepted' => trans('fundraiser.terms_required'),
        ];
    }
}
