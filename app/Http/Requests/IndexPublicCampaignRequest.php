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

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'category_id' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', 'string', Rule::in(['active'])],
            'donation_type' => ['nullable', 'string', Rule::in(array_column(DonationType::cases(), 'value'))],
            'city' => ['nullable', 'string', 'max:100'],
            'location_id' => ['nullable', 'integer', 'min:1'],
            'search' => ['nullable', 'string', 'max:200'],
            'exclude_id' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'sort' => ['nullable', 'string', Rule::in(['latest', 'ending_soon', 'most_funded', 'most_donors'])],
        ];
    }

    /**
     * @return array<string, string>
     */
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
