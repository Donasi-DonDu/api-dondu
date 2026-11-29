<?php

namespace App\Http\Requests;

use App\Contracts\FileStorageInterface;
use App\Enums\UsageReportType;
use App\Helpers\UploadType;
use App\Rules\OwnedUploadPath;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUsageReportRequest extends FormRequest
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
            'report_type' => ['required', 'string', Rule::enum(UsageReportType::class)],
            'withdrawal_id' => ['nullable', 'integer', 'exists:withdrawals,id'],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string', 'max:2000'],
            'amount_used' => ['required_if:report_type,money', 'nullable', 'numeric', 'min:1'],
            'items_distributed' => ['required_if:report_type,item', 'nullable', 'integer', 'min:1'],
            'receipt_image_url' => [
                'nullable',
                'string',
                'max:255',
                new OwnedUploadPath(UploadType::UsageReport, app(FileStorageInterface::class)),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'report_type.required' => trans('usage_report.report_type_required'),
            'report_type.enum' => trans('usage_report.report_type_invalid'),
            'withdrawal_id.exists' => trans('usage_report.withdrawal_exists'),
            'title.required' => trans('usage_report.title_required'),
            'description.required' => trans('usage_report.description_required'),
            'amount_used.required_if' => trans('usage_report.amount_used_required'),
            'items_distributed.required_if' => trans('usage_report.items_distributed_required'),
        ];
    }
}
