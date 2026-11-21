<?php

namespace App\Http\Resources;

use App\Models\Otp;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VerifyOtpResource extends JsonResource
{
    public function __construct(Otp $resource, private readonly string $resetToken)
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
            'expires_at' => now()->addMinutes(config('auth.passwords.users.expire', 60))->toISOString(),
        ];
    }
}
