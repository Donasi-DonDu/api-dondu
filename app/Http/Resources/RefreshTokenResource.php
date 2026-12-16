<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RefreshTokenResource extends JsonResource
{
    public function __construct(private readonly array $tokenData)
    {
        parent::__construct($tokenData);
    }

    public function toArray(Request $request): array
    {
        return [
            'token' => $this->tokenData['token'],
            'token_type' => $this->tokenData['token_type'],
            'expires_at' => $this->tokenData['expires_at'],
            'refresh_token' => $this->tokenData['refresh_token'],
            'refresh_expires_at' => $this->tokenData['refresh_expires_at'],
        ];
    }
}
