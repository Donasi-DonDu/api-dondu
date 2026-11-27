<?php

namespace App\Http\Requests;

use App\Contracts\FileStorageInterface;
use App\Helpers\UploadType;
use App\Rules\OwnedUploadPath;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCampaignRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->has('description') && $this->has('story')) {
            $this->merge(['description' => $this->input('story')]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', 'exists:campaign_categories,id'],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string'],
            'poster_url' => ['nullable', 'string', 'max:255', new OwnedUploadPath(UploadType::CampaignPoster, app(FileStorageInterface::class))],
            'purpose' => ['nullable', 'string'],
            'beneficiaries' => ['nullable', 'string'],
            'fund_usage_plan' => ['nullable', 'string'],
            'donation_type' => ['required', 'string', Rule::in(['uang', 'barang', 'keduanya'])],
            'target_amount' => [
                Rule::requiredIf(fn (): bool => in_array($this->input('donation_type'), ['uang', 'keduanya'], true)),
                'nullable',
                'numeric',
                'min:0',
            ],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'after:start_date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'category_id.required' => trans('campaign.category_id_required'),
            'category_id.exists' => trans('campaign.category_not_found'),
            'title.required' => trans('campaign.title_required'),
            'title.max' => trans('campaign.title_max'),
            'description.required' => trans('campaign.description_required'),
            'poster_url.string' => trans('campaign.poster_url_invalid'),
            'poster_url.max' => trans('campaign.poster_url_max'),
            'donation_type.required' => trans('campaign.donation_type_required'),
            'donation_type.in' => trans('campaign.donation_type_invalid'),
            'target_amount.required' => trans('campaign.target_amount_required'),
            'target_amount.numeric' => trans('campaign.target_amount_numeric'),
            'target_amount.min' => trans('campaign.target_amount_min'),
            'start_date.required' => trans('campaign.start_date_required'),
            'start_date.date' => trans('campaign.start_date_invalid'),
            'start_date.after_or_equal' => trans('campaign.start_date_future'),
            'end_date.required' => trans('campaign.end_date_required'),
            'end_date.date' => trans('campaign.end_date_invalid'),
            'end_date.after' => trans('campaign.end_date_after_start'),
            'status.in' => trans('campaign.status_invalid'),
        ];
    }
}
