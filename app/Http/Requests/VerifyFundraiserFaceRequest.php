<?php

namespace App\Http\Requests;

use App\Contracts\FileStorageInterface;
use App\Helpers\UploadType;
use App\Rules\OwnedUploadPath;
use Illuminate\Foundation\Http\FormRequest;

class VerifyFundraiserFaceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'selfie_image_path' => [
                'required',
                'string',
                'max:255',
                new OwnedUploadPath(UploadType::Selfie, app(FileStorageInterface::class)),
            ],
        ];
    }
}
