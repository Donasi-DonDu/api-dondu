<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreItemDonationBookmarkRequest extends FormRequest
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
            'item_donation_id' => ['required', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'item_donation_id.required' => trans('bookmark.item_donation_id_required'),
            'item_donation_id.integer' => trans('bookmark.item_donation_id_integer'),
            'item_donation_id.min' => trans('bookmark.item_donation_id_integer'),
        ];
    }
}
