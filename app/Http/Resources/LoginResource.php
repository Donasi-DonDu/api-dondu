<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LoginResource extends JsonResource
{
    /**
     * @param  array{
     *     token: string,
     *     token_type?: string,
     *     expires_at?: string,
     *     refresh_token?: string,
     *     refresh_expires_at?: string,
     * }|string  $tokenData
     */
    public function __construct(User $resource, private readonly array|string $tokenData)
    {
        parent::__construct($resource);
    }

    /**
     * @return array<string, bool|int|string|null>
     */
    public function toArray(Request $request): array
    {
        $tokens = is_string($this->tokenData)
            ? [
                'token' => $this->tokenData,
                'token_type' => 'Bearer',
            ]
            : array_filter([
                'token' => $this->tokenData['token'],
                'token_type' => $this->tokenData['token_type'] ?? 'Bearer',
                'expires_at' => $this->tokenData['expires_at'] ?? null,
                'refresh_token' => $this->tokenData['refresh_token'] ?? null,
                'refresh_expires_at' => $this->tokenData['refresh_expires_at'] ?? null,
            ], static fn (mixed $value): bool => $value !== null);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'fundraiser_status' => $this->fundraiser_status?->value ?? $this->fundraiser_status,
            'is_fundraiser' => $this->isFundraiser(),
            ...$tokens,
        ];
    }
}
