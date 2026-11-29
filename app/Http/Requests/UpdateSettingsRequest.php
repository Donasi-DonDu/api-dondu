<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'settings' => ['required', 'array', 'min:1'],
            'settings.support_email' => ['sometimes', 'nullable', 'email', 'max:150'],
            'settings.support_phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'settings.donation_guide' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'settings.terms_and_conditions' => ['sometimes', 'nullable', 'string', 'max:20000'],
            'settings.maintenance_mode' => ['sometimes', 'nullable', 'string', 'in:true,false,0,1'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $allowedKeys = ['support_email', 'support_phone', 'donation_guide', 'terms_and_conditions', 'maintenance_mode'];
            $settings = $this->input('settings', []);

            if (is_array($settings)) {
                $unknownKeys = array_diff(array_keys($settings), $allowedKeys);
                if ($unknownKeys !== []) {
                    $validator->errors()->add('settings', trans('admin.settings_invalid_key'));
                }
            }
        });
    }
}
