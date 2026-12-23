<?php

namespace App\Http\Requests;

use App\Enums\DonationType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexPublicCampaignRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function prepareForValidation(): void
    {
        if ($this->has('include_filters') && is_string($this->input('include_filters'))) {
            $value = strtolower($this->input('include_filters'));

            if (in_array($value, ['true', 'false'], true)) {
                $this->merge(['include_filters' => $value === 'true']);
            }
        }
    }

    public function rules(): array
    {
        return [
            'category_id' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', 'string', Rule::in(['active'])],
            'donation_type' => ['nullable', 'string', Rule::in([DonationType::MONEY->value])],
            'search' => ['nullable', 'string', 'max:200'],
            'exclude_id' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'sort' => ['nullable', 'string', Rule::in(['latest', 'ending_soon', 'most_funded', 'most_donors'])],
            'include_filters' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.in' => trans('campaign.public_status_invalid'),
            'per_page.integer' => trans('campaign.per_page_integer'),
            'per_page.min' => trans('campaign.per_page_min'),
            'per_page.max' => trans('campaign.per_page_max'),
        ];
    }
}
