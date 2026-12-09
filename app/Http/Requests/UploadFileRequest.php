<?php

namespace App\Http\Requests;

use App\Helpers\UploadType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UploadFileRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $type = UploadType::tryFrom((string) $this->input('type'));

        if (! $user || ! $user->isActive()) {
            return false;
        }

        return $type === null || $type->isAllowedFor($user);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $type = UploadType::tryFrom((string) $this->input('type'));

        return [
            'type' => ['required', Rule::enum(UploadType::class)],
            'file' => $type === null
                ? ['required', 'file', 'max:5120']
                : [
                    'required',
                    'file',
                    'mimes:'.implode(',', $type->allowedExtensions()),
                    'max:'.$type->maxSizeKb(),
                ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.required' => trans('upload.type_required'),
            'type.enum' => trans('upload.type_invalid'),
            'file.required' => trans('upload.file_required'),
            'file.file' => trans('upload.file_invalid'),
            'file.mimes' => trans('upload.file_type_invalid'),
            'file.max' => trans('upload.file_too_large'),
        ];
    }
}
