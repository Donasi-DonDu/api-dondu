<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateNotificationPreferencesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $keys = [
            'fundraiser_status_changes',
            'fundraiser_revision_requests',
            'fundraiser_reminders',
            'money_donation_status',
            'item_donation_status',
            'campaign_updates',
            'saved_campaign_reminders',
            'login_activity',
            'account_data_changes',
            'bank_account_changes',
        ];

        $rules = [];
        foreach ($keys as $key) {
            $rules[$key] = ['sometimes', 'boolean'];
        }

        return $rules;
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $allowedKeys = [
                'fundraiser_status_changes',
                'fundraiser_revision_requests',
                'fundraiser_reminders',
                'money_donation_status',
                'item_donation_status',
                'campaign_updates',
                'saved_campaign_reminders',
                'login_activity',
                'account_data_changes',
                'bank_account_changes',
            ];

            $inputKeys = array_keys($this->all());

            if ($inputKeys === []) {
                $validator->errors()->add('preferences', trans('profile.preferences_invalid_key'));

                return;
            }

            $unknownKeys = array_diff($inputKeys, $allowedKeys);
            if ($unknownKeys !== []) {
                $validator->errors()->add('preferences', trans('profile.preferences_invalid_key'));
            }
        });
    }
}
