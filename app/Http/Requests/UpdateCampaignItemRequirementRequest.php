<?php

namespace App\Http\Requests;

use App\Enums\ItemCondition;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCampaignItemRequirementRequest extends FormRequest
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
            'item_category_id' => ['sometimes', 'integer', 'exists:item_categories,id'],
            'item_name' => ['sometimes', 'string', 'max:200'],
            'specification' => ['sometimes', 'string'],
            'accepted_conditions' => ['sometimes', 'array', 'min:1'],
            'accepted_conditions.*' => ['required', 'string', Rule::enum(ItemCondition::class), 'distinct'],
            'unit' => ['sometimes', 'string', 'max:50'],
            'target_quantity' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'item_category_id.exists' => trans('campaign.item_category_not_found'),
            'item_name.max' => trans('campaign.item_name_max'),
            'accepted_conditions.min' => trans('campaign.item_condition_required'),
            'unit.max' => trans('campaign.item_unit_max'),
            'target_quantity.integer' => trans('campaign.item_quantity_integer'),
            'target_quantity.min' => trans('campaign.item_quantity_min'),
        ];
    }
}
