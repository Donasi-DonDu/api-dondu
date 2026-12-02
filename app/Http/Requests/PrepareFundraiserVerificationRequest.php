<?php

namespace App\Http\Requests;

use App\Contracts\FileStorageInterface;
use App\Helpers\UploadType;
use App\Rules\OwnedUploadPath;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PrepareFundraiserVerificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'ktp_image_url' => [
                'required',
                'string',
                'max:255',
                new OwnedUploadPath(UploadType::Ktp, app(FileStorageInterface::class)),
            ],
            'ktp_number' => ['sometimes', 'nullable', 'digits:16'],
            'name' => ['sometimes', 'nullable', 'string', 'max:150'],
            'birth_date' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'gender' => ['sometimes', 'nullable', Rule::in(['male', 'female'])],
        ];
    }
}
