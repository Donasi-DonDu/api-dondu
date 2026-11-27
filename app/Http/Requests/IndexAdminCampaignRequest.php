<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexAdminCampaignRequest extends FormRequest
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
            'status' => ['nullable', 'string', Rule::in(['draft', 'menunggu_verifikasi', 'perlu_perbaikan', 'aktif', 'selesai', 'ditolak'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.in' => trans('campaign.status_invalid'),
            'per_page.integer' => trans('campaign.per_page_integer'),
            'per_page.min' => trans('campaign.per_page_min'),
            'per_page.max' => trans('campaign.per_page_max'),
        ];
    }
}
