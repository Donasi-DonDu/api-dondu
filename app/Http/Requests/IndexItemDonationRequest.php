<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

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
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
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
