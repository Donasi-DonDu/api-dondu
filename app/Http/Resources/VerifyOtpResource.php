<?php

namespace App\Http\Resources;

use App\Models\PasswordOtp;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VerifyOtpResource extends JsonResource
{
    public function __construct(PasswordOtp $resource, private readonly string $resetToken)
    {
        parent::__construct($resource);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'email' => $this->email,
            'reset_token' => $this->resetToken,
            'expires_at' => $this->reset_token_expires_at,
        ];
    }
}
