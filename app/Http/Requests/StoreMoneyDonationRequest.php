<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMoneyDonationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('payment_method') && is_string($this->input('payment_method'))) {
            $this->merge([
                'payment_method' => strtolower(trim($this->input('payment_method'))),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'campaign_id' => ['required', 'integer', 'exists:campaigns,id'],
            'amount' => ['required', 'numeric', 'min:10000'],
            'payment_method' => [
                'required',
                'string',
                Rule::in(['qris', 'va_bri', 'va_bca', 'va_mandiri', 'va_bni', 'gopay', 'ovo', 'dana', 'credit_card']),
            ],
            'is_anonymous' => ['sometimes', 'boolean'],
            'message' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'campaign_id.required' => trans('money_donation.campaign_id_required'),
            'campaign_id.exists' => trans('money_donation.campaign_id_exists'),
            'amount.required' => trans('money_donation.amount_required'),
            'amount.numeric' => trans('money_donation.amount_numeric'),
            'amount.min' => trans('money_donation.amount_min'),
            'payment_method.required' => trans('money_donation.payment_method_required'),
            'payment_method.in' => trans('money_donation.payment_method_invalid'),
            'message.max' => trans('money_donation.message_max'),
        ];
    }
}
