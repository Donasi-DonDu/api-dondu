<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReviewFundraiserApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isApprove = str_ends_with($this->path(), '/approve');

        return [
            'admin_notes' => $isApprove
                ? ['nullable', 'string', 'max:1000']
                : ['nullable', 'string', 'min:5', 'max:1000', 'required_without_all:rejection_reason'],
            'rejection_reason' => $isApprove
                ? ['nullable', 'string', 'max:1000']
                : ['nullable', 'string', 'min:5', 'max:1000', 'required_without_all:admin_notes'],
        ];
    }

    public function messages(): array
    {
        return [
            'admin_notes.max' => trans('fundraiser.admin_notes_max'),
        ];
    }
}
