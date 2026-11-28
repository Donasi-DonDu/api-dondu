<?php

namespace App\Http\Requests;

use App\Enums\ItemCategoryType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreItemCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', 'string', Rule::enum(ItemCategoryType::class)],
            'unit' => ['required', 'string', 'max:50'],
            'icon' => ['nullable', 'string', 'max:100'],
        ];
    }
}
