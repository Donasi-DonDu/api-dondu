<?php

namespace App\Http\Requests;

use App\Contracts\FileStorageInterface;
use App\Enums\ItemAvailabilityType;
use App\Enums\ItemCondition;
use App\Enums\ItemDonationStatus;
use App\Enums\ItemMeetupPreference;
use App\Helpers\UploadType;
use App\Rules\OwnedUploadPath;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreItemDonationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $isDraft = $this->boolean('is_draft')
            || $this->input('status') === ItemDonationStatus::Draft->value;

        $merged = [
            'is_draft' => $isDraft,
        ];

        if ($isDraft && ! $this->filled('title')) {
            $merged['title'] = 'Draf Donasi Barang';
        }

        if (
            $this->input('availability_type') === ItemAvailabilityType::SingleItem->value
            && ! $this->filled('quantity')
        ) {
            $merged['quantity'] = 1;
        }

        $this->merge($merged);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $isDraft = $this->boolean('is_draft');
        $uploadRule = new OwnedUploadPath(UploadType::ItemImage, app(FileStorageInterface::class));

        return [
            'is_draft' => ['nullable', 'boolean'],
            'status' => ['nullable', 'string', Rule::in([
                ItemDonationStatus::Draft->value,
                ItemDonationStatus::PendingModeration->value,
            ])],
            'item_category_id' => [
                $isDraft ? 'nullable' : 'required',
                'integer',
                'exists:item_categories,id',
            ],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'tags' => ['nullable', 'array', 'max:20'],
            'tags.*' => ['required', 'string', 'max:50'],
            'sku' => ['nullable', 'string', 'max:100'],
            'condition' => [
                $isDraft ? 'nullable' : 'required',
                'string',
                Rule::enum(ItemCondition::class),
            ],
            'availability_type' => ['nullable', 'string', Rule::enum(ItemAvailabilityType::class)],
            'quantity' => [
                $isDraft ? 'nullable' : 'required',
                'integer',
                'min:1',
            ],
            'pickup_province' => ['nullable', 'string', 'max:100'],
            'pickup_city' => [
                $isDraft ? 'nullable' : 'required',
                'string',
                'max:100',
            ],
            'pickup_district' => ['nullable', 'string', 'max:100'],
            'pickup_latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:pickup_longitude'],
            'pickup_longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:pickup_latitude'],
            'pickup_radius_km' => ['nullable', 'integer', 'min:1', 'max:50'],
            'meetup_preferences' => ['nullable', 'array', 'max:3'],
            'meetup_preferences.*' => ['required', 'string', 'distinct', Rule::enum(ItemMeetupPreference::class)],
            'image_paths' => ['nullable', 'array', 'max:10'],
            'image_paths.*' => ['required', 'string', 'max:255', $uploadRule],
            'image_path' => ['nullable', 'string', 'max:255', $uploadRule],
            'expired_at' => ['nullable', 'date'],
            'metadata' => ['nullable', 'array'],
        ];
    }
}
