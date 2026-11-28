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
            'item_category_id' => ['required', 'integer', 'exists:item_categories,id'],
            'item_name' => ['required', 'string', 'max:200'],
            'specification' => ['required', 'string'],
            'accepted_conditions' => ['required', 'array', 'min:1'],
            'accepted_conditions.*' => ['required', 'string', Rule::enum(ItemCondition::class), 'distinct'],
            'unit' => ['required', 'string', 'max:50'],
            'target_quantity' => ['required', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'item_category_id.required' => trans('campaign.item_category_not_found'),
            'item_category_id.exists' => trans('campaign.item_category_not_found'),
            'item_name.required' => trans('campaign.item_name_required'),
            'item_name.max' => trans('campaign.item_name_max'),
            'specification.required' => trans('campaign.item_specification_required'),
            'accepted_conditions.required' => trans('campaign.item_condition_required'),
            'accepted_conditions.min' => trans('campaign.item_condition_required'),
            'unit.required' => trans('campaign.item_unit_required'),
            'unit.max' => trans('campaign.item_unit_max'),
            'target_quantity.required' => trans('campaign.item_quantity_required'),
            'target_quantity.integer' => trans('campaign.item_quantity_integer'),
            'target_quantity.min' => trans('campaign.item_quantity_min'),
        ];
    }
}
