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
        $uploadRule = new OwnedUploadPath(UploadType::ItemImage, app(FileStorageInterface::class));

        return [
            'item_category_id' => ['required', 'integer', 'exists:item_categories,id'],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'condition' => ['required', 'string', Rule::enum(ItemCondition::class)],
            'quantity' => ['required', 'integer', 'min:1'],
            'pickup_province' => ['nullable', 'string', 'max:100'],
            'pickup_city' => ['required', 'string', 'max:100'],
            'pickup_district' => ['required', 'string', 'max:100'],
            'pickup_latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:pickup_longitude'],
            'pickup_longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:pickup_latitude'],
            'pickup_radius_km' => ['nullable', 'integer', 'min:1', 'max:50'],
            'image_paths' => ['nullable', 'array', 'max:5'],
            'image_paths.*' => ['required', 'string', 'max:255', $uploadRule],
            'image_path' => ['nullable', 'string', 'max:255', $uploadRule],
            'expired_at' => ['nullable', 'date'],
            'metadata' => ['nullable', 'array'],
        ];
    }
}
