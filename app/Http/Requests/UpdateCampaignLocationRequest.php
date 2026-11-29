<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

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
            'name' => ['sometimes', 'string', 'max:150'],
            'address' => ['sometimes', 'string'],
            'city' => ['sometimes', 'string', 'max:100'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'pic_name' => ['sometimes', 'string', 'max:100'],
            'pic_phone' => ['sometimes', 'string', 'max:20'],
            'operational_hours' => ['sometimes', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.max' => trans('campaign.location_name_max'),
            'city.max' => trans('campaign.location_city_max'),
            'latitude.numeric' => trans('campaign.location_latitude_invalid'),
            'latitude.between' => trans('campaign.location_latitude_invalid'),
            'longitude.numeric' => trans('campaign.location_longitude_invalid'),
            'longitude.between' => trans('campaign.location_longitude_invalid'),
            'operational_hours.max' => trans('campaign.location_hours_max'),
            'pic_name.max' => trans('campaign.location_pic_name_max'),
            'pic_phone.max' => trans('campaign.location_pic_phone_max'),
        ];
    }
}
