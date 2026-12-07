<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class IndexAdminFundraiserVerificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'status' => ['nullable', 'in:pending,pending_verification,approved,rejected,revision_needed'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'per_page.integer' => trans('fundraiser.per_page_integer'),
            'per_page.min' => trans('fundraiser.per_page_min'),
            'per_page.max' => trans('fundraiser.per_page_max'),
        ];
    }
}
