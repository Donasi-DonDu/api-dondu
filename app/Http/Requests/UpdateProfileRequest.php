<?php

namespace App\Http\Requests;

use App\Contracts\FileStorageInterface;
use App\Helpers\UploadType;
use App\Rules\OwnedUploadPath;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['prohibited'],
            'name' => ['sometimes', 'string', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:20'],
            'address' => ['sometimes', 'nullable', 'string', 'max:500'],
            'avatar' => ['sometimes', 'nullable', 'string', 'max:255', new OwnedUploadPath(UploadType::Avatar, app(FileStorageInterface::class))],
            'current_password' => ['required_with:new_password', 'string', 'current_password'],
            'new_password' => ['sometimes', 'required_with:current_password', 'string', 'min:8'],
        ];
    }
}
