<?php

namespace App\Http\Requests;

use App\Contracts\FileStorageInterface;
use App\Helpers\UploadType;
use App\Rules\OwnedUploadPath;
use Illuminate\Foundation\Http\FormRequest;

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
        ];
    }
}
