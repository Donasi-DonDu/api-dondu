<?php

namespace App\Http\Requests;

use App\Enums\FundraiserStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexAdminFundraiserVerificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'status' => ['nullable', Rule::enum(FundraiserStatus::class)],
        ];
    }

    public function messages(): array
    {
        return [
            'per_page.integer' => trans('fundraiser.per_page_integer'),
            'per_page.min' => trans('fundraiser.per_page_min'),
            'per_page.max' => trans('fundraiser.per_page_max'),
        ];
    }
}
