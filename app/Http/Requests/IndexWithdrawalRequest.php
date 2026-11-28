<?php

namespace App\Http\Requests;

use App\Enums\WithdrawalStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexWithdrawalRequest extends FormRequest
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
            'campaign_id' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', 'string', Rule::enum(WithdrawalStatus::class)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.enum' => trans('withdrawal.status_invalid'),
            'per_page.integer' => trans('withdrawal.per_page_integer'),
            'per_page.min' => trans('withdrawal.per_page_min'),
            'per_page.max' => trans('withdrawal.per_page_max'),
        ];
    }
}
