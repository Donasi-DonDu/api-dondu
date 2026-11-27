<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCampaignLocationRequest extends FormRequest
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
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'address' => ['sometimes', 'required', 'string'],
            'city' => ['nullable', 'string', 'max:100'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'operational_hours' => ['sometimes', 'required', 'string', 'max:100'],
            'pic_name' => ['sometimes', 'required', 'string', 'max:100'],
            'pic_phone' => ['sometimes', 'required', 'string', 'max:20'],
            'is_active' => ['sometimes', 'boolean'],
            'allocations' => ['sometimes', 'array'],
            'allocations.*.item_donation_id' => ['required', 'integer', 'distinct'],
            'allocations.*.allocated_quantity' => ['required', 'integer', 'min:1'],
            'allocations.*.dropoff_schedule' => ['nullable', 'date'],
            'allocations.*.status' => ['sometimes', 'string', Rule::in(['pending', 'received', 'cancelled'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => trans('campaign.location_name_required'),
            'name.max' => trans('campaign.location_name_max'),
            'address.required' => trans('campaign.location_address_required'),
            'city.max' => trans('campaign.location_city_max'),
            'latitude.numeric' => trans('campaign.location_latitude_invalid'),
            'latitude.between' => trans('campaign.location_latitude_invalid'),
            'longitude.numeric' => trans('campaign.location_longitude_invalid'),
            'longitude.between' => trans('campaign.location_longitude_invalid'),
            'operational_hours.required' => trans('campaign.location_hours_required'),
            'operational_hours.max' => trans('campaign.location_hours_max'),
            'pic_name.required' => trans('campaign.location_pic_name_required'),
            'pic_name.max' => trans('campaign.location_pic_name_max'),
            'pic_phone.required' => trans('campaign.location_pic_phone_required'),
            'pic_phone.max' => trans('campaign.location_pic_phone_max'),
            'allocations.*.item_donation_id.required' => trans('campaign.allocation_item_required'),
            'allocations.*.item_donation_id.distinct' => trans('campaign.allocation_item_duplicate'),
            'allocations.*.allocated_quantity.required' => trans('campaign.allocation_quantity_required'),
            'allocations.*.allocated_quantity.min' => trans('campaign.allocation_quantity_min'),
            'allocations.*.dropoff_schedule.date' => trans('campaign.allocation_schedule_invalid'),
            'allocations.*.status.in' => trans('campaign.allocation_status_invalid'),
        ];
    }
}
