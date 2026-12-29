<?php

namespace App\Http\Resources;

use App\Helpers\AvatarHelper;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LoginResource extends JsonResource
{
    public function __construct(User $resource, private readonly array|string $tokenData)
    {
        parent::__construct($resource);
    }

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
            'avatar' => AvatarHelper::resolveUrl($this->avatar),
            'role' => $this->role,
            'fundraiser_status' => $this->fundraiser_status?->value ?? $this->fundraiser_status,
            'is_fundraiser' => $this->isFundraiser(),
            'requires_registration' => is_array($this->tokenData) ? (bool) ($this->tokenData['requires_registration'] ?? false) : false,
            ...$tokens,
        ];
    }
}
