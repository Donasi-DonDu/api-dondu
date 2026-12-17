<?php

namespace App\Http\Resources;

use App\Models\FundraiserApplication;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BankAccountResource extends JsonResource
{
    public function __construct(FundraiserApplication $resource)
    {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        return [
            'bank_name' => $this->resource->bank_name,
            'bank_account_holder' => $this->resource->bank_account_holder ?? $this->resource->bank_account_name,
            'account_number_masked' => $this->maskAccountNumber($this->resource->bank_account_number),
        ];
    }

    private function maskAccountNumber(?string $number): ?string
    {
        if ($number === null || $number === '') {
            return null;
        }

        return '**** **** '.substr($number, -4);
    }
}
