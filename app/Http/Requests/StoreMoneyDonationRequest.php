<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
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
                'payment_method' => PaymentMethod::normalize($this->input('payment_method')),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $minAmount = $this->minAmountForMethod();

        return [
            'campaign_id' => ['required', 'integer', 'exists:campaigns,id'],
            'amount' => ['required', 'numeric', 'min:'.$minAmount],
            'payment_method' => [
                'required',
                'string',
                Rule::in(PaymentMethod::values()),
            ],
            'card_token_id' => [
                'nullable',
                'required_if:payment_method,'.PaymentMethod::CreditCard->value,
                'string',
                'max:255',
            ],
            'customer_phone' => ['nullable', 'string', 'max:30'],
            'callback_url' => ['nullable', 'url', 'max:500'],
            'is_anonymous' => ['sometimes', 'boolean'],
            'message' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $formattedMin = number_format($this->minAmountForMethod(), 0, ',', '.');

        return [
            'campaign_id.required' => trans('money_donation.campaign_id_required'),
            'campaign_id.exists' => trans('money_donation.campaign_id_exists'),
            'amount.required' => trans('money_donation.amount_required'),
            'amount.numeric' => trans('money_donation.amount_numeric'),
            'amount.min' => trans('money_donation.amount_min', ['min' => $formattedMin]),
            'payment_method.required' => trans('money_donation.payment_method_required'),
            'payment_method.in' => trans('money_donation.payment_method_invalid'),
            'card_token_id.required_if' => trans('money_donation.card_token_id_required'),
            'callback_url.url' => trans('money_donation.callback_url_invalid'),
            'message.max' => trans('money_donation.message_max'),
        ];
    }

    private function minAmountForMethod(): int
    {
        $method = PaymentMethod::tryFrom((string) $this->input('payment_method'));

        return $method?->minAmount() ?? 10000;
    }
}
