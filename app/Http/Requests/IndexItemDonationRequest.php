<?php

namespace App\Http\Requests;

use App\Enums\ItemCondition;
use App\Enums\ItemDonationStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexItemDonationRequest extends FormRequest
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
            'status' => ['nullable', 'string', Rule::in([
                ItemDonationStatus::Available->value,
                ItemDonationStatus::Unavailable->value,
                'all',
            ])],
            'item_category_id' => ['nullable', 'integer', 'min:1'],
            'condition' => ['nullable', 'string', Rule::enum(ItemCondition::class)],
            'province' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'lat' => ['nullable', 'numeric', 'between:-90,90', 'required_with:lng'],
            'lng' => ['nullable', 'numeric', 'between:-180,180', 'required_with:lat'],
            'radius_km' => ['nullable', 'integer', 'min:1', 'max:200'],
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'per_page.integer' => trans('item_donation.per_page_integer'),
            'per_page.min' => trans('item_donation.per_page_min'),
            'per_page.max' => trans('item_donation.per_page_max'),
        ];
    }
}
