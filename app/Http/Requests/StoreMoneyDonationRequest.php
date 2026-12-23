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

    public function rules(): array
    {
        $minAmount = $this->minAmountForMethod();
        $allowedMethods = config('services.payment_gateway.driver') === 'midtrans'
            ? PaymentMethod::midtransEnabledValues()
            : PaymentMethod::values();

        return [
            'campaign_id' => ['required', 'integer', 'exists:campaigns,id'],
            'amount' => ['required', 'integer', 'min:'.$minAmount],
            'payment_method' => [
                'required',
                'string',
                Rule::in($allowedMethods),
            ],
            'card_token_id' => [
                'nullable',
                'required_if:payment_method,'.PaymentMethod::CreditCard->value,
                'string',
                'max:255',
            ],
            'customer_phone' => ['nullable', 'string', 'max:30'],
            'callback_url' => [
                'nullable',
                'url',
                'max:500',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! is_string($value)) {
                        return;
                    }

                    $callback = parse_url($value);
                    $frontend = parse_url((string) config('services.frontend.url'));
                    $callbackScheme = is_array($callback) ? strtolower((string) ($callback['scheme'] ?? '')) : '';
                    $frontendScheme = is_array($frontend) ? strtolower((string) ($frontend['scheme'] ?? '')) : '';
                    $callbackPort = is_array($callback) ? ($callback['port'] ?? ($callbackScheme === 'https' ? 443 : 80)) : null;
                    $frontendPort = is_array($frontend) ? ($frontend['port'] ?? ($frontendScheme === 'https' ? 443 : 80)) : null;

                    if (
                        ! is_array($callback)
                        || ! is_array($frontend)
                        || ! isset($callback['host'], $frontend['host'])
                        || strcasecmp($callback['host'], $frontend['host']) !== 0
                        || $callbackScheme !== $frontendScheme
                        || $callbackPort !== $frontendPort
                    ) {
                        $fail(trans('money_donation.callback_url_not_allowed'));
                    }
                },
            ],
            'is_anonymous' => ['sometimes', 'boolean'],
            'message' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        $formattedMin = number_format($this->minAmountForMethod(), 0, ',', '.');

        return [
            'campaign_id.required' => trans('money_donation.campaign_id_required'),
            'campaign_id.exists' => trans('money_donation.campaign_id_exists'),
            'amount.required' => trans('money_donation.amount_required'),
            'amount.numeric' => trans('money_donation.amount_numeric'),
            'amount.integer' => trans('money_donation.amount_integer'),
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

        return max(10000, $method?->minAmount() ?? 10000);
    }
}
