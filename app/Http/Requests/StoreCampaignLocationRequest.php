<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCampaignLocationRequest extends FormRequest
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
            'location_id' => [
                'nullable',
                'integer',
                Rule::exists('locations', 'id')
                    ->whereNull('campaign_id')
                    ->where('is_active', true)
                    ->whereNull('deleted_at'),
            ],
            'name' => ['required_without:location_id', 'string', 'max:150'],
            'address' => ['required_without:location_id', 'string'],
            'city' => ['required_without:location_id', 'string', 'max:100'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'pic_name' => ['required_without:location_id', 'string', 'max:100'],
            'pic_phone' => ['required_without:location_id', 'string', 'max:20'],
            'operational_hours' => ['required_without:location_id', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'location_id.exists' => trans('campaign.location_master_invalid'),
            'name.required_without' => trans('campaign.location_name_required'),
            'name.max' => trans('campaign.location_name_max'),
            'address.required_without' => trans('campaign.location_address_required'),
            'city.required_without' => trans('campaign.location_city_required'),
            'city.max' => trans('campaign.location_city_max'),
            'latitude.numeric' => trans('campaign.location_latitude_invalid'),
            'latitude.between' => trans('campaign.location_latitude_invalid'),
            'longitude.numeric' => trans('campaign.location_longitude_invalid'),
            'longitude.between' => trans('campaign.location_longitude_invalid'),
            'operational_hours.required_without' => trans('campaign.location_hours_required'),
            'operational_hours.max' => trans('campaign.location_hours_max'),
            'pic_name.required_without' => trans('campaign.location_pic_name_required'),
            'pic_name.max' => trans('campaign.location_pic_name_max'),
            'pic_phone.required_without' => trans('campaign.location_pic_phone_required'),
            'pic_phone.max' => trans('campaign.location_pic_phone_max'),
        ];
    }
}
