<?php

namespace App\Http\Requests;

use App\Contracts\FileStorageInterface;
use App\Helpers\UploadType;
use App\Rules\OwnedUploadPath;
use Illuminate\Foundation\Http\FormRequest;

class StoreFundraiserApplicationRequest extends FormRequest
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
            'name' => ['sometimes', 'string', 'max:150'],
            'phone' => ['sometimes', 'string', 'max:20'],
            'address' => ['sometimes', 'string'],
            'ktp_number' => ['required', 'digits:16'],
            'ktp_image_url' => ['required', 'string', 'max:255', new OwnedUploadPath(UploadType::Ktp, app(FileStorageInterface::class))],
            'bank_name' => ['sometimes', 'nullable', 'string', 'max:100'],
            'bank_account_number' => ['sometimes', 'nullable', 'string', 'max:50'],
            'bank_account_name' => ['sometimes', 'nullable', 'string', 'max:150'],
            'agreed_terms' => ['required', 'accepted'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'ktp_number' => $this->input('ktp_number', $this->input('nik')),
            'ktp_image_url' => $this->input('ktp_image_url', $this->input('identity_card_url', $this->input('ktp_photo_url'))),
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ktp_number.required' => trans('fundraiser.ktp_number_required'),
            'ktp_number.digits' => trans('fundraiser.ktp_number_digits'),
            'ktp_image_url.required' => trans('fundraiser.ktp_image_required'),
            'ktp_image_url.string' => trans('fundraiser.ktp_image_invalid'),
            'bank_name.required' => trans('fundraiser.bank_name_required'),
            'bank_account_number.required' => trans('fundraiser.bank_account_number_required'),
            'bank_account_name.required' => trans('fundraiser.bank_account_name_required'),
            'agreed_terms.required' => trans('fundraiser.terms_required'),
            'agreed_terms.accepted' => trans('fundraiser.terms_required'),
        ];
    }
}
