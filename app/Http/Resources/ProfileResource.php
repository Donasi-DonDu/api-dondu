<?php

namespace App\Http\Resources;

use App\Contracts\FileStorageInterface;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProfileResource extends JsonResource
{
    public function __construct(User $resource)
    {
        parent::__construct($resource);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // This resource is used for the authenticated user's own profile (GET /profile).
        // Fields like role, fundraiser_status, account_status are intentionally included
        // so users can view their own permissions and verification status.
        // If this resource is reused for public profiles, create a separate PublicProfileResource.
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'address' => $this->address,
            'avatar' => $this->avatarUrl(),
            'role' => $this->role,
            'fundraiser_status' => $this->fundraiser_status,
            'account_status' => $this->account_status,
            'email_verified_at' => $this->email_verified_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }

    private function avatarUrl(): ?string
    {
        if (empty($this->avatar) || preg_match('/^https?:\/\//i', $this->avatar) === 1) {
            return $this->avatar;
        }

        return app(FileStorageInterface::class)->url($this->avatar, 'public');
    }
}
