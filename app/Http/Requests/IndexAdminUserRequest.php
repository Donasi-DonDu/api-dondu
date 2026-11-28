<?php

namespace App\Http\Requests;

use App\Enums\AccountStatus;
use App\Enums\FundraiserStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexAdminUserRequest extends FormRequest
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
            'role' => ['nullable', 'string', Rule::in(['user', 'admin'])],
            'account_status' => ['nullable', 'string', Rule::enum(AccountStatus::class)],
            'fundraiser_status' => ['nullable', 'string', Rule::enum(FundraiserStatus::class)],
            'search' => ['nullable', 'string', 'max:200'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ];
    }
}
