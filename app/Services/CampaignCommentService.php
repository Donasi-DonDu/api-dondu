<?php

namespace App\Services;

use App\Contracts\CacheManagerInterface;
use App\Models\User;
use App\Repositories\Contracts\CampaignCommentInterface;
use App\Repositories\Contracts\CampaignInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class CampaignCommentService
{
    public function __construct(
        private readonly CampaignCommentInterface $commentRepo,
        private readonly CampaignInterface $campaignRepo,
        private readonly CacheManagerInterface $cacheManager,
    ) {}

    public function getPublicByCampaignId(int $campaignId, int $perPage = 10): LengthAwarePaginator
    {
        $campaign = $this->campaignRepo->findPublicById($campaignId);

        if (! $campaign) {
            throw new NotFoundHttpException(trans('campaign.not_found'));
        }

        return $this->commentRepo->getPublicByCampaignId($campaignId, $perPage);
    }

    public function getPublicRepliesByCommentId(int $commentId, int $perPage = 10): LengthAwarePaginator
    {
        $comment = $this->commentRepo->findById($commentId);

        if (! $comment || $comment->parent_id !== null) {
            throw new NotFoundHttpException(trans('comment.not_found'));
        }

        $campaign = $this->campaignRepo->findPublicById($comment->campaign_id);

        if (! $campaign) {
            throw new NotFoundHttpException(trans('campaign.not_found'));
        }

        return $this->commentRepo->getPublicRepliesByCommentId($commentId, $perPage);
    }

    public function create(int $campaignId, int $userId, array $data): array
    {
        $campaign = $this->campaignRepo->findPublicById($campaignId);

        if (! $campaign) {
            throw new NotFoundHttpException(trans('campaign.not_found'));
        }

        $parentId = isset($data['parent_id']) ? (int) $data['parent_id'] : null;

        if ($parentId !== null) {
            $parent = $this->commentRepo->findById($parentId);

            if (! $parent || $parent->campaign_id !== $campaign->id) {
                throw ValidationException::withMessages([
                    'parent_id' => [trans('comment.parent_invalid_campaign')],
                ]);
            }

            if ($parent->parent_id !== null) {
                throw ValidationException::withMessages([
                    'parent_id' => [trans('comment.parent_nested_not_allowed')],
                ]);
            }
        }

        $comment = $this->commentRepo->create([
            'campaign_id' => $campaign->id,
            'user_id' => $userId,
            'parent_id' => $parentId,
            'content' => $data['content'],
        ]);

        $this->cacheManager->forgetVersioned(
            CampaignService::PUBLIC_CACHE_NAMESPACE,
            CampaignService::detailCacheKeySuffix($campaign->id)
        );

        return ['comment' => $comment];
    }

    public function delete(int $commentId, User $user): void
    {
        $comment = $this->commentRepo->findById($commentId);

        if (! $comment) {
            throw new NotFoundHttpException(trans('comment.not_found'));
        }

        if ($comment->user_id !== $user->id && ! $user->isAdmin()) {
            throw new AccessDeniedHttpException(trans('comment.unauthorized'));
        }

        $campaignId = (int) $comment->campaign_id;
        $this->commentRepo->delete($comment);

        $this->cacheManager->forgetVersioned(
            CampaignService::PUBLIC_CACHE_NAMESPACE,
            CampaignService::detailCacheKeySuffix($campaignId)
        );
    }
}
