<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCampaignItemDonationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];

        if (! $this->has('total_quantity') && $this->has('quantity')) {
            $normalized['total_quantity'] = $this->input('quantity');
        }

        if (! $this->has('condition') && $this->has('accepted_condition')) {
            $normalized['condition'] = $this->input('accepted_condition');
        }

        if ($normalized !== []) {
            $this->merge($normalized);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'item_category_id' => ['nullable', 'integer', 'exists:item_categories,id'],
            'item_name' => ['sometimes', 'required', 'string', 'max:200'],
            'total_quantity' => ['sometimes', 'required', 'integer', 'min:1'],
            'unit' => ['sometimes', 'required', 'string', 'max:50'],
            'specifications' => ['nullable', 'string'],
            'condition' => ['sometimes', 'required', 'string', 'max:255'],
            'rejected_condition' => ['nullable', 'string'],
            'description' => ['nullable', 'string'],
            'expired_at' => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'item_category_id.exists' => trans('campaign.item_category_not_found'),
            'item_name.required' => trans('campaign.item_name_required'),
            'item_name.max' => trans('campaign.item_name_max'),
            'total_quantity.required' => trans('campaign.item_quantity_required'),
            'total_quantity.integer' => trans('campaign.item_quantity_integer'),
            'total_quantity.min' => trans('campaign.item_quantity_min'),
            'unit.required' => trans('campaign.item_unit_required'),
            'unit.max' => trans('campaign.item_unit_max'),
            'condition.required' => trans('campaign.item_condition_required'),
            'condition.max' => trans('campaign.item_condition_max'),
            'expired_at.date' => trans('campaign.item_expired_at_invalid'),
        ];
    }
}
