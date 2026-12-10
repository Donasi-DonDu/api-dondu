<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateFaqRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'question' => ['sometimes', 'required', 'string', 'max:255'],
            'answer' => ['sometimes', 'required', 'string'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'question.required' => trans('faq.question_required'),
            'question.max' => trans('faq.question_max'),
            'answer.required' => trans('faq.answer_required'),
            'sort_order.integer' => trans('faq.sort_order_integer'),
            'sort_order.min' => trans('faq.sort_order_min'),
            'is_active.boolean' => trans('faq.is_active_boolean'),
        ];
    }
}
