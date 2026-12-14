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

class UpdateItemDonationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('is_draft') || $this->input('status') === ItemDonationStatus::Draft->value) {
            $this->merge([
                'is_draft' => $this->boolean('is_draft')
                    || $this->input('status') === ItemDonationStatus::Draft->value,
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $uploadRule = new OwnedUploadPath(UploadType::ItemImage, app(FileStorageInterface::class));

        return [
            'is_draft' => ['sometimes', 'boolean'],
            'status' => ['sometimes', 'string', Rule::in([
                ItemDonationStatus::Draft->value,
                ItemDonationStatus::PendingModeration->value,
            ])],
            'item_category_id' => ['sometimes', 'nullable', 'integer', 'exists:item_categories,id'],
            'title' => ['sometimes', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'tags' => ['nullable', 'array', 'max:20'],
            'tags.*' => ['required', 'string', 'max:50'],
            'sku' => ['nullable', 'string', 'max:100'],
            'condition' => ['sometimes', 'nullable', 'string', Rule::enum(ItemCondition::class)],
            'availability_type' => ['sometimes', 'nullable', 'string', Rule::enum(ItemAvailabilityType::class)],
            'quantity' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'pickup_province' => ['nullable', 'string', 'max:100'],
            'pickup_city' => ['sometimes', 'nullable', 'string', 'max:100'],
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
