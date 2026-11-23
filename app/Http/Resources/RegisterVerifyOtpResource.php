<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RegisterVerifyOtpResource extends JsonResource
{
    public function __construct(
        private readonly string $email,
        private readonly string $registrationToken,
        private readonly string $expiresAt,
    ) {
        parent::__construct(null);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'email' => $this->email,
            'registration_token' => $this->registrationToken,
            'expires_at' => $this->expiresAt,
        ];
    }
}
