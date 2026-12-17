<?php

namespace App\Http\Requests;

use App\Enums\ItemCategoryType;
use App\Enums\ItemCondition;
use App\Enums\ItemDonationStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class IndexItemDonationRequest extends FormRequest
{
    public const POSTED_WITHIN_OPTIONS = ['24h', '7d', '30d'];

    public const SORT_OPTIONS = ['latest', 'oldest', 'nearest', 'quantity_desc', 'quantity_asc'];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];

        if (! $this->filled('lat') && $this->filled('latitude')) {
            $normalized['lat'] = $this->input('latitude');
        }

        if (! $this->filled('lng') && $this->filled('longitude')) {
            $normalized['lng'] = $this->input('longitude');
        }

        if (is_string($this->input('category_ids'))) {
            $normalized['category_ids'] = $this->splitCsv($this->input('category_ids'));
        }

        if (is_string($this->input('conditions'))) {
            $normalized['conditions'] = $this->splitCsv($this->input('conditions'));
        }

        if (is_string($this->input('category_slug'))) {
            $normalized['category_slug'] = mb_strtolower(trim($this->input('category_slug')));
        }

        if ($normalized !== []) {
            $this->merge($normalized);
        }
    }

    public function rules(): array
    {
        $maxQuantityRules = ['nullable', 'integer', 'min:1'];

        if ($this->filled('min_quantity')) {
            $maxQuantityRules[] = 'gte:min_quantity';
        }

        return [
            'status' => ['nullable', 'string', Rule::in([
                ItemDonationStatus::Available->value,
                ItemDonationStatus::Unavailable->value,
                'all',
            ])],
            'item_category_id' => ['nullable', 'integer', 'min:1'],
            'category_slug' => ['nullable', 'string', 'max:120'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'min:1'],
            'category_type' => ['nullable', 'string', Rule::enum(ItemCategoryType::class)],
            'condition' => ['nullable', 'string', Rule::enum(ItemCondition::class)],
            'conditions' => ['nullable', 'array'],
            'conditions.*' => ['string', Rule::enum(ItemCondition::class)],
            'min_quantity' => ['nullable', 'integer', 'min:1'],
            'max_quantity' => $maxQuantityRules,
            'posted_within' => ['nullable', 'string', Rule::in(self::POSTED_WITHIN_OPTIONS)],
            'sort' => ['nullable', 'string', Rule::in(self::SORT_OPTIONS)],
            'province' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'lat' => ['nullable', 'numeric', 'between:-90,90', 'required_with:lng', 'required_if:sort,nearest'],
            'lng' => ['nullable', 'numeric', 'between:-180,180', 'required_with:lat', 'required_if:sort,nearest'],
            'radius_km' => ['nullable', 'integer', 'min:1', 'max:200'],
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $latFilled = $this->filled('lat');
                $lngFilled = $this->filled('lng');

                if ($latFilled !== $lngFilled) {
                    $validator->errors()->add(
                        $latFilled ? 'lng' : 'lat',
                        trans('item_donation.coordinates_required_together')
                    );
                }

                if ($this->filled('radius_km') && ! $latFilled && ! $lngFilled) {
                    $validator->errors()->add(
                        'radius_km',
                        trans('item_donation.radius_requires_coordinates')
                    );
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'per_page.integer' => trans('item_donation.per_page_integer'),
            'per_page.min' => trans('item_donation.per_page_min'),
            'per_page.max' => trans('item_donation.per_page_max'),
            'sort.in' => trans('item_donation.sort_invalid'),
            'posted_within.in' => trans('item_donation.posted_within_invalid'),
            'lat.required_if' => trans('item_donation.lat_required_for_nearest'),
            'lng.required_if' => trans('item_donation.lng_required_for_nearest'),
            'max_quantity.gte' => trans('item_donation.max_quantity_gte'),
        ];
    }

    private function splitCsv(string $value): array
    {
        return array_values(array_filter(
            array_map('trim', explode(',', $value)),
            static fn (string $item): bool => $item !== ''
        ));
    }
}
