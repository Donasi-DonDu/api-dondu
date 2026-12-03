<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RejectFundraiserVerificationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'rejection_reason' => ['nullable', 'string', 'min:5', 'max:1000', 'required_without:admin_notes'],
            'admin_notes' => ['nullable', 'string', 'min:5', 'max:1000', 'required_without:rejection_reason'],
        ];
    }
}
