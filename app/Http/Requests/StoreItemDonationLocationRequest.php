<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreItemDonationLocationRequest extends FormRequest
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
            'item_donation_id' => ['required', 'integer'],
            'allocated_quantity' => ['required', 'integer', 'min:1'],
            'dropoff_schedule' => ['nullable', 'date'],
            'status' => ['sometimes', 'string', Rule::in(['pending', 'received', 'cancelled'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'item_donation_id.required' => trans('campaign.allocation_item_required'),
            'allocated_quantity.required' => trans('campaign.allocation_quantity_required'),
            'allocated_quantity.integer' => trans('campaign.allocation_quantity_integer'),
            'allocated_quantity.min' => trans('campaign.allocation_quantity_min'),
            'dropoff_schedule.date' => trans('campaign.allocation_schedule_invalid'),
            'status.in' => trans('campaign.allocation_status_invalid'),
        ];
    }
}
