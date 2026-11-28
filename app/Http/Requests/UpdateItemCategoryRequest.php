<?php

namespace App\Http\Requests;

use App\Enums\ItemCategoryType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateItemCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:100'],
            'type' => ['sometimes', 'string', Rule::enum(ItemCategoryType::class)],
            'unit' => ['sometimes', 'string', 'max:50'],
            'icon' => ['nullable', 'string', 'max:100'],
        ];
    }
}
