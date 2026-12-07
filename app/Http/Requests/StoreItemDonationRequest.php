<?php

namespace App\Http\Requests;

use App\Contracts\FileStorageInterface;
use App\Enums\ItemCondition;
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

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'requirement_id' => ['required', 'integer', 'exists:campaign_item_requirements,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'condition' => ['required', 'string', Rule::enum(ItemCondition::class)],
            'image_path' => ['nullable', 'string', 'max:255', new OwnedUploadPath(UploadType::ItemImage, app(FileStorageInterface::class))],
            'metadata' => ['nullable', 'array'],
            'metadata.product_name' => ['nullable', 'string', 'max:200'],
            'metadata.brand' => ['nullable', 'string', 'max:100'],
            'metadata.size_volume' => ['nullable', 'string', 'max:100'],
            'metadata.storage_condition' => ['nullable', 'string', 'max:100'],
            'metadata.packaging_condition' => ['nullable', 'string', 'max:100'],
            'metadata.gender' => ['nullable', 'string', 'max:50'],
            'metadata.clothing_size' => ['nullable', 'string', 'max:50'],
            'expired_at' => ['nullable', 'date', 'after:today'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'location_id' => ['required', 'integer', 'exists:locations,id'],
            'dropoff_schedule' => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'requirement_id.required' => trans('item_donation.requirement_required'),
            'requirement_id.exists' => trans('item_donation.requirement_exists'),
            'quantity.required' => trans('item_donation.quantity_required'),
            'quantity.integer' => trans('item_donation.quantity_integer'),
            'quantity.min' => trans('item_donation.quantity_min'),
            'condition.required' => trans('item_donation.condition_required'),
            'condition.enum' => trans('item_donation.condition_invalid'),
            'expired_at.date' => trans('item_donation.expired_at_invalid'),
            'expired_at.after' => trans('item_donation.expired_at_after'),
            'notes.max' => trans('item_donation.notes_max'),
            'location_id.required' => trans('item_donation.location_required'),
            'location_id.exists' => trans('item_donation.location_exists'),
            'dropoff_schedule.date' => trans('item_donation.dropoff_schedule_invalid'),
        ];
    }
}
