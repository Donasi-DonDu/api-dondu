<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RejectFundraiserVerificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'rejection_reason' => ['nullable', 'string', 'min:5', 'max:1000', 'required_without:admin_notes'],
            'admin_notes' => ['nullable', 'string', 'min:5', 'max:1000', 'required_without:rejection_reason'],
        ];
    }
}
