<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCampaignCommentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('content') && is_string($this->input('content'))) {
            $this->merge([
                'content' => trim(strip_tags($this->input('content'))),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'content' => ['required', 'string', 'min:1', 'max:1000'],
            'parent_id' => ['nullable', 'integer', 'exists:campaign_comments,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'content.required' => trans('comment.content_required'),
            'content.string' => trans('comment.content_string'),
            'content.min' => trans('comment.content_min'),
            'content.max' => trans('comment.content_max'),
            'parent_id.integer' => trans('comment.parent_integer'),
            'parent_id.exists' => trans('comment.parent_exists'),
        ];
    }
}
