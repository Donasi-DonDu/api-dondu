<?php

namespace App\Http\Requests;

use App\Enums\ItemDonationStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexFundraiserDonationRequest extends FormRequest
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
            'status' => ['nullable', 'string', Rule::enum(ItemDonationStatus::class)],
            'code' => ['nullable', 'string', 'max:50'],
            'location_id' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.enum' => trans('item_donation.status_invalid'),
            'per_page.integer' => trans('item_donation.per_page_integer'),
            'per_page.min' => trans('item_donation.per_page_min'),
            'per_page.max' => trans('item_donation.per_page_max'),
        ];
    }
}
