<?php

namespace App\Http\Resources;

use App\Contracts\FileStorageInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CampaignCommentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'campaign_id' => $this->campaign_id,
            'user_id' => $this->user_id,
            'user_name' => $this->whenLoaded('user', fn (): ?string => $this->user?->name),
            'user_avatar' => $this->whenLoaded('user', fn (): ?string => $this->userAvatarUrl()),
            'is_fundraiser' => $this->campaign ? $this->user_id === $this->campaign->user_id : false,
            'parent_id' => $this->parent_id,
            'content' => $this->content,
            'replies_count' => $this->when(
                $this->parent_id === null && $this->relationLoaded('replies'),
                fn (): int => (int) ($this->replies_count ?? $this->replies->count())
            ),
            'replies_endpoint' => $this->when(
                $this->parent_id === null && $this->relationLoaded('replies') && (int) ($this->replies_count ?? 0) > $this->replies->count(),
                fn (): string => url("/api/comments/{$this->id}/replies")
            ),
            'replies' => $this->when(
                $this->parent_id === null,
                fn () => $this->whenLoaded('replies', fn () => self::collection($this->replies))
            ),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }

    private function userAvatarUrl(): ?string
    {
        $avatar = $this->user?->avatar;

        if (empty($avatar) || preg_match('/^https?:\/\//i', $avatar) === 1) {
            return $avatar;
        }

        return app(FileStorageInterface::class)->url($avatar, 'public');
    }
}
