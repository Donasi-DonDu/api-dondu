<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBookmarkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'campaign_id' => ['required', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'campaign_id.required' => trans('bookmark.campaign_id_required'),
            'campaign_id.integer' => trans('bookmark.campaign_id_integer'),
            'campaign_id.min' => trans('bookmark.campaign_id_integer'),
        ];
    }
}
