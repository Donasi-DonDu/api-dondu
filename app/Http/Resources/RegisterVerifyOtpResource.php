<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RegisterVerifyOtpResource extends JsonResource
{
    public function __construct(mixed $resource, private readonly string $registrationToken)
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
            'registration_token' => $this->registrationToken,
            'expires_at' => now()->addMinutes(config('auth.passwords.users.expire', 60))->toISOString(),
        ];
    }
}
