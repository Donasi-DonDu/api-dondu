<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentWebhookRequest extends FormRequest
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
            'transaction_code' => ['required', 'string'],
            'gateway_reference' => ['required', 'string'],
            'transaction_status' => [
                'required',
                'string',
                Rule::in(['settlement', 'capture', 'pending', 'expire', 'expired', 'cancel', 'deny', 'failed']),
            ],
            'gross_amount' => ['required', 'numeric'],
            'payment_type' => ['required', 'string'],
            'settlement_time' => ['nullable', 'date'],
        ];
    }
}
