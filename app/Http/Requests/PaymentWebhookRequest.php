<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentWebhookRequest extends FormRequest
{
    /**
     * Normalisasi payload Midtrans agar kompatibel dengan kontrak internal.
     * - `order_id` dari Midtrans di-map ke `transaction_code`.
     * - `transaction_id` di-map ke `gateway_reference`.
     * - `payment_type` dari Midtrans di-normalisasi sesuai enum internal.
     */
    protected function prepareForValidation(): void
    {
        $body = $this->isJson() ? $this->json()->all() : $this->post();
        $isMidtrans = config('services.payment_gateway.driver') === 'midtrans';
        $merged = [];

        if (isset($body['order_id']) && is_string($body['order_id']) && ($isMidtrans || ! isset($body['transaction_code']))) {
            $merged['transaction_code'] = $body['order_id'];
        }

        if (isset($body['transaction_id']) && is_string($body['transaction_id']) && ($isMidtrans || ! isset($body['gateway_reference']))) {
            $merged['gateway_reference'] = $body['transaction_id'];
        }

        if (isset($body['payment_type']) && is_string($body['payment_type'])) {
            $normalizedPaymentType = $this->normalizeMidtransPaymentType($body);
            if ($normalizedPaymentType !== null) {
                $merged['payment_type'] = $normalizedPaymentType;
            }
        }

        if ($merged !== []) {
            $this->merge($merged);
        }
    }

    /**
     * @param  array<string, mixed>  $body
     */
    private function normalizeMidtransPaymentType(array $body): ?string
    {
        $method = mb_strtolower((string) $body['payment_type']);

        if ($method === 'bank_transfer') {
            $rawBank = data_get($body['va_numbers'] ?? null, '0.bank');
            if (is_string($rawBank) && $rawBank !== '') {
                $bankMap = [
                    'bri' => PaymentMethod::BriVa->value,
                    'bca' => PaymentMethod::BcaVa->value,
                    'bni' => PaymentMethod::BniVa->value,
                    'permata' => PaymentMethod::PermataVa->value,
                    'cimb' => PaymentMethod::CimbVa->value,
                    'danamon' => PaymentMethod::DanamonVa->value,
                ];
                $bankKey = mb_strtolower($rawBank);

                return $bankMap[$bankKey] ?? null;
            }

            if (isset($body['permata_va_number']) && is_string($body['permata_va_number']) && $body['permata_va_number'] !== '') {
                return PaymentMethod::PermataVa->value;
            }

            return null;
        }

        if ($method === 'cstore') {
            $store = isset($body['store']) && is_string($body['store'])
                ? mb_strtolower($body['store'])
                : '';

            return match ($store) {
                'indomaret' => PaymentMethod::Indomaret->value,
                'alfamart' => PaymentMethod::Alfamart->value,
                default => null,
            };
        }

        $methodMap = [
            'qris' => PaymentMethod::Qris->value,
            'echannel' => PaymentMethod::MandiriVa->value,
            'permata' => PaymentMethod::PermataVa->value,
            'gopay' => PaymentMethod::Gopay->value,
            'shopeepay' => PaymentMethod::Shopeepay->value,
            'ovo' => PaymentMethod::Ovo->value,
            'dana' => PaymentMethod::Dana->value,
            'akulaku' => PaymentMethod::Akulaku->value,
            'kredivo' => PaymentMethod::Kredivo->value,
            'bca_klikpay' => PaymentMethod::BcaKlikpay->value,
            'credit_card' => PaymentMethod::CreditCard->value,
        ];

        return $methodMap[$method] ?? null;
    }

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
            'transaction_code' => ['required', 'string', 'max:100'],
            'gateway_reference' => ['required', 'string', 'max:150'],
            'order_id' => ['nullable', 'string', 'max:100'],
            'transaction_id' => ['nullable', 'string', 'max:150'],
            'status_code' => ['nullable', 'string', 'max:10'],
            'transaction_status' => [
                'required',
                'string',
                Rule::in(['settlement', 'capture', 'pending', 'expire', 'expired', 'cancel', 'deny', 'failed', 'failure']),
            ],
            'gross_amount' => ['required', 'numeric', 'gt:0'],
            'payment_type' => ['required', 'string', 'max:50'],
            'fraud_status' => ['nullable', 'string', 'max:50'],
            'settlement_time' => ['nullable', 'date'],
        ];
    }
}
