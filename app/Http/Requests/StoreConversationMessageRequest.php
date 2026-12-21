<?php

namespace App\Http\Requests;

use App\Helpers\UploadType;
use Illuminate\Foundation\Http\FormRequest;

class StoreConversationMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('content') && is_string($this->input('content'))) {
            $this->merge(['content' => trim(strip_tags($this->input('content')))]);
        }
    }

    public function rules(): array
    {
        $imageType = UploadType::ChatImage;

        return [
            'content' => ['nullable', 'string', 'min:1', 'max:5000', 'required_without:image'],
            'image' => [
                'nullable',
                'file',
                'mimes:'.implode(',', $imageType->allowedExtensions()),
                'max:'.$imageType->maxSizeKb(),
                'required_without:content',
            ],
        ];
    }
}
