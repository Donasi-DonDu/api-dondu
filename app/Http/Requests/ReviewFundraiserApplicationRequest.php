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
                : ['required', 'string', 'min:5', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'admin_notes.max' => trans('fundraiser.admin_notes_max'),
        ];
    }
}
