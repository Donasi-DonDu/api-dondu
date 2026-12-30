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

        $comments = CampaignComment::with(['user', 'campaign:id,user_id'])
            ->withCount('replies')
            ->where('campaign_id', $campaignId)
            ->whereNull('parent_id')
            ->latest()
            ->paginate($perPage);

        $comments->getCollection()->each(function (CampaignComment $comment): void {
            $comment->setRelation('replies', $comment->replies()
                ->with(['user', 'campaign:id,user_id'])
                ->orderBy('created_at', 'asc')
                ->orderBy('id', 'asc')
                ->limit(10)
                ->get());
        });

        return $comments;
    }

    public function getPublicRepliesByCommentId(int $commentId, int $perPage = 10): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage, self::MAX_PER_PAGE));

        return CampaignComment::with(['user', 'campaign:id,user_id'])
            ->where('parent_id', $commentId)
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->paginate($perPage);
    }

    public function findById(int $id): ?CampaignComment
    {
        return CampaignComment::with(['user', 'campaign:id,user_id'])->find($id);
    }

    public function create(array $data): CampaignComment
    {
        $comment = CampaignComment::create($data);

        $relations = ['user', 'campaign:id,user_id'];
        $comment->load($relations);

        if ($comment->parent_id === null) {
            $comment->setRelation('replies', $comment->replies()
                ->with(['user', 'campaign:id,user_id'])
                ->orderBy('created_at', 'asc')
                ->orderBy('id', 'asc')
                ->limit(10)
                ->get());
            $comment->setAttribute('replies_count', $comment->replies()->count());
        }

        return $comment;
    }

    public function delete(CampaignComment $comment): bool
    {
        return (bool) $comment->delete();
    }
}
