<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LoginResource extends JsonResource
{
    public function __construct(User $resource, private readonly string $token)
    {
        parent::__construct($resource);
    }

    /**
     * @return array<string, bool|int|string|null>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'fundraiser_status' => $this->fundraiser_status?->value ?? $this->fundraiser_status,
            'is_fundraiser' => $this->isFundraiser(),
            'token' => $this->token,
            'token_type' => 'Bearer',
        ];
    }
}
