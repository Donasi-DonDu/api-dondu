<?php

namespace App\Http\Requests;

use App\Enums\ItemCategoryType;
use App\Enums\ItemCondition;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreItemCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];

        if (is_string($this->input('name'))) {
            $normalized['name'] = trim($this->input('name'));
        }

        if (is_string($this->input('slug')) && trim($this->input('slug')) !== '') {
            $normalized['slug'] = Str::slug($this->input('slug'));
        }

        if ($normalized !== []) {
            $this->merge($normalized);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'parent_id' => ['nullable', 'integer', Rule::exists('item_categories', 'id')->whereNull('deleted_at')],
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['nullable', 'string', 'max:120', Rule::unique('item_categories', 'slug')],
            'description' => ['nullable', 'string', 'max:1000'],
            'examples' => ['nullable', 'string', 'max:500'],
            'type' => ['required', 'string', Rule::enum(ItemCategoryType::class)],
            'unit' => ['required_without:default_unit', 'nullable', 'string', 'max:50'],
            'default_unit' => ['required_without:unit', 'nullable', 'string', 'max:50'],
            'min_quantity' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'guidelines' => ['nullable', 'array'],
            'guidelines.*' => ['string', 'max:500'],
            'allowed_conditions' => ['nullable', 'array'],
            'allowed_conditions.*' => ['string', Rule::enum(ItemCondition::class)],
            'requires_expiry' => ['nullable', 'boolean'],
            'min_expiry_days' => ['nullable', 'integer', 'min:0', 'max:3650'],
            'requires_medicine_type' => ['nullable', 'boolean'],
            'icon' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
