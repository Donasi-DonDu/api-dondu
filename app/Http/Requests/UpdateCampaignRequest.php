<?php

namespace App\Http\Requests;

use App\Contracts\FileStorageInterface;
use App\Enums\DonationType;
use App\Helpers\UploadType;
use App\Rules\OwnedUploadPath;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCampaignRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['donation_type' => DonationType::MONEY->value]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $endDateRules = ['sometimes', 'date'];

        if ($this->filled('start_date')) {
            $endDateRules[] = 'after_or_equal:start_date';
        }

        return [
            'category_id' => ['sometimes', 'integer', 'exists:campaign_categories,id'],
            'title' => ['sometimes', 'string', 'max:200'],
            'description' => ['sometimes', 'string'],
            'poster_url' => ['nullable', 'string', 'max:255', new OwnedUploadPath(UploadType::Poster, app(FileStorageInterface::class))],
            'purpose' => ['nullable', 'string'],
            'beneficiaries' => ['nullable', 'string'],
            'fund_usage_plan' => ['nullable', 'string'],
            'donation_type' => ['sometimes', 'string', Rule::in([DonationType::MONEY->value])],
            'target_amount' => ['sometimes', 'numeric', 'gt:0'],
            'start_date' => ['sometimes', 'date'],
            'end_date' => $endDateRules,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'category_id.exists' => trans('campaign.category_not_found'),
            'title.max' => trans('campaign.title_max'),
            'poster_url.string' => trans('campaign.poster_url_invalid'),
            'poster_url.max' => trans('campaign.poster_url_max'),
            'donation_type.in' => trans('campaign.donation_type_invalid'),
            'target_amount.required' => trans('campaign.target_amount_required'),
            'target_amount.numeric' => trans('campaign.target_amount_numeric'),
            'target_amount.gt' => trans('campaign.target_amount_required'),
            'target_amount.min' => trans('campaign.target_amount_min'),
            'start_date.date' => trans('campaign.start_date_invalid'),
            'end_date.date' => trans('campaign.end_date_invalid'),
            'end_date.after_or_equal' => trans('campaign.end_date_after_start'),
        ];
    }
}
