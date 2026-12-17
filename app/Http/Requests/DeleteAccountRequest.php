<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DeleteAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $user = $this->user();

        if ($user !== null && $user->google_id === null) {
            return [
                'password' => ['required', 'string', 'current_password'],
            ];
        }

        return [
            'confirmation' => ['required', 'string', Rule::in(['HAPUS'])],
        ];
    }

    public function messages(): array
    {
        return [
            'password.required' => trans('profile.password_delete_required'),
            'password.current_password' => trans('profile.password_delete_invalid'),
            'confirmation.required' => trans('profile.confirmation_delete_required'),
            'confirmation.in' => trans('profile.confirmation_delete_invalid'),
        ];
    }
}
