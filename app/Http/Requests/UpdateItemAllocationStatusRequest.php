<?php

namespace App\Http\Requests;

use App\Enums\ItemDonationStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateItemAllocationStatusRequest extends FormRequest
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
            'status' => [
                'required',
                'string',
                Rule::in([
                    ItemDonationStatus::InDistribution->value,
                    ItemDonationStatus::Distributed->value,
                ]),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => trans('item_donation.status_invalid'),
            'status.in' => trans('item_donation.status_invalid'),
        ];
    }
}
