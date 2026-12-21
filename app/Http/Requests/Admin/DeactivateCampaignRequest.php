<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class DeactivateCampaignRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'admin_notes' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'admin_notes.required' => trans('campaign.admin_notes_required'),
            'admin_notes.min' => trans('campaign.admin_notes_min'),
            'admin_notes.max' => trans('campaign.admin_notes_max'),
        ];
    }
}
