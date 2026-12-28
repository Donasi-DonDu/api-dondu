<?php

namespace App\Http\Requests;

use App\Enums\ItemDonationStatus;
use App\Enums\MoneyDonationStatus;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class IndexDonationHistoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => ['nullable', 'in:money,item'],
            'status' => ['nullable', 'string'],
            'exclude_status' => [
                'nullable',
                'bail',
                'string',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value) || trim($value) === '') {
                        return;
                    }

                    $allowedStatuses = array_merge(
                        array_column(MoneyDonationStatus::cases(), 'value'),
                        array_column(ItemDonationStatus::cases(), 'value'),
                    );

                    $statuses = array_filter(
                        array_map(
                            static fn (string $item): string => strtolower(trim($item)),
                            explode(',', $value)
                        ),
                        static fn (string $item): bool => $item !== ''
                    );

                    if (array_diff($statuses, $allowedStatuses) !== []) {
                        $fail(trans('donation_history.exclude_status_invalid'));
                    }
                },
            ],
            'search' => ['nullable', 'string'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'type.in' => trans('donation_history.type_invalid'),
            'per_page.integer' => trans('donation_history.per_page_integer'),
            'per_page.min' => trans('donation_history.per_page_min'),
            'per_page.max' => trans('donation_history.per_page_max'),
        ];
    }
}
