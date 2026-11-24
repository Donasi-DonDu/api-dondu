<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCampaignRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'category_id' => ['sometimes', 'integer', 'exists:campaign_categories,id'],
            'title' => ['sometimes', 'string', 'max:200'],
            'description' => ['sometimes', 'string'],
            'poster_url' => ['nullable', 'url', 'max:500'],
            'purpose' => ['nullable', 'string'],
            'beneficiaries' => ['nullable', 'string'],
            'fund_usage_plan' => ['nullable', 'string'],
            'donation_type' => ['sometimes', 'string', Rule::in(['uang', 'barang', 'keduanya'])],
            'target_amount' => ['sometimes', 'numeric', 'min:0'],
            'start_date' => ['sometimes', 'date', 'after_or_equal:today'],
            'end_date' => ['sometimes', 'date', 'after:start_date'],
            'status' => ['sometimes', 'string', Rule::in(['draft', 'menunggu_verifikasi', 'aktif', 'selesai', 'ditolak'])],
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.exists' => trans('campaign.category_not_found'),
            'title.max' => trans('campaign.title_max'),
            'poster_url.url' => trans('campaign.poster_url_invalid'),
            'poster_url.max' => trans('campaign.poster_url_max'),
            'donation_type.in' => trans('campaign.donation_type_invalid'),
            'target_amount.numeric' => trans('campaign.target_amount_numeric'),
            'target_amount.min' => trans('campaign.target_amount_min'),
            'start_date.date' => trans('campaign.start_date_invalid'),
            'start_date.after_or_equal' => trans('campaign.start_date_future'),
            'end_date.date' => trans('campaign.end_date_invalid'),
            'end_date.after' => trans('campaign.end_date_after_start'),
            'status.in' => trans('campaign.status_invalid'),
        ];
    }
}
