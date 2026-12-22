<?php

namespace App\Http\Requests;

use App\Contracts\FileStorageInterface;
use App\Enums\WithdrawalStatus;
use App\Helpers\UploadType;
use App\Rules\OwnedUploadPath;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VerifyWithdrawalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => [
                'required',
                'string',
                Rule::in([
                    WithdrawalStatus::Approved->value,
                    WithdrawalStatus::Processing->value,
                    WithdrawalStatus::Disbursed->value,
                    WithdrawalStatus::Rejected->value,
                ]),
            ],
            'transfer_reference' => ['required_if:status,disbursed', 'nullable', 'string', 'max:100'],
            'proof_transfer_url' => [
                'required_if:status,disbursed',
                'nullable',
                'string',
                'max:255',
                new OwnedUploadPath(UploadType::TransferProof, app(FileStorageInterface::class)),
            ],
            'admin_notes' => ['required_if:status,rejected', 'nullable', 'string', 'min:5', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.in' => trans('withdrawal.status_invalid'),
            'transfer_reference.required_if' => trans('withdrawal.transfer_reference_required'),
            'proof_transfer_url.required_if' => trans('withdrawal.proof_transfer_required'),
            'admin_notes.required_if' => trans('withdrawal.admin_notes_required'),
            'admin_notes.min' => trans('withdrawal.admin_notes_min'),
        ];
    }
}
