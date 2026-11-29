<?php

namespace App\Repositories\Eloquents;

use App\Models\CampaignComment;
use App\Repositories\Contracts\CampaignCommentInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class CampaignCommentEloquent implements CampaignCommentInterface
{
    private const MAX_PER_PAGE = 50;

    public function getPublicByCampaignId(int $campaignId, int $perPage = 10): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage, self::MAX_PER_PAGE));

        return CampaignComment::with([
            'user',
            'campaign:id,user_id',
            'replies' => fn ($query) => $query
                ->with(['user', 'campaign:id,user_id'])
                ->orderBy('created_at', 'asc'),
        ])
            ->where('campaign_id', $campaignId)
            ->whereNull('parent_id')
            ->latest()
            ->paginate($perPage);
    }

    public function findById(int $id): ?CampaignComment
    {
        return CampaignComment::with(['user', 'campaign:id,user_id'])->find($id);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): CampaignComment
    {
        $comment = CampaignComment::create($data);

        $relations = ['user', 'campaign:id,user_id'];
        if ($comment->parent_id === null) {
            $relations['replies'] = fn ($query) => $query
                ->with(['user', 'campaign:id,user_id'])
                ->orderBy('created_at', 'asc');
        }

        return $comment->load($relations);
    }

    public function delete(CampaignComment $comment): bool
    {
        return (bool) $comment->delete();
    }
}
