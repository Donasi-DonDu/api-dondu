<?php

namespace App\Http\Requests;

use App\Enums\ItemCondition;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCampaignItemRequirementRequest extends FormRequest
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
            'item_category_id' => ['required_without:item_category_ids', 'integer', 'exists:item_categories,id'],
            'item_category_ids' => ['required_without:item_category_id', 'array', 'min:1'],
            'item_category_ids.*' => ['required', 'integer', 'distinct', 'exists:item_categories,id'],
            'item_name' => ['sometimes', 'nullable', 'string', 'max:200'],
            'specification' => ['sometimes', 'nullable', 'string'],
            'accepted_conditions' => ['sometimes', 'nullable', 'array', 'min:1'],
            'accepted_conditions.*' => ['required', 'string', Rule::enum(ItemCondition::class), 'distinct'],
            'unit' => ['sometimes', 'nullable', 'string', 'max:50'],
            'target_quantity' => ['sometimes', 'nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'item_category_id.required_without' => trans('campaign.item_category_not_found'),
            'item_category_id.exists' => trans('campaign.item_category_not_found'),
            'item_category_ids.required_without' => trans('campaign.item_category_not_found'),
            'item_category_ids.*.exists' => trans('campaign.item_category_not_found'),
            'item_name.max' => trans('campaign.item_name_max'),
            'accepted_conditions.min' => trans('campaign.item_condition_required'),
            'unit.max' => trans('campaign.item_unit_max'),
            'target_quantity.integer' => trans('campaign.item_quantity_integer'),
            'target_quantity.min' => trans('campaign.item_quantity_min'),
        ];
    }
}
