<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexAdminDashboardChartRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'period' => ['nullable', 'string', Rule::in(['day', 'month', 'year'])],
            'donation_type' => ['nullable', 'string', Rule::in(['all', 'money', 'item'])],
        ];
    }
}
