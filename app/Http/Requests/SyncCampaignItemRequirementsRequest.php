<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SyncCampaignItemRequirementsRequest extends FormRequest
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
            'item_category_ids' => ['required', 'array', 'min:1'],
            'item_category_ids.*' => ['required', 'integer', 'distinct', 'exists:item_categories,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'item_category_ids.required' => trans('campaign.item_category_not_found'),
            'item_category_ids.*.exists' => trans('campaign.item_category_not_found'),
        ];
    }
}
