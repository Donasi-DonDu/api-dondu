<?php

namespace App\Services;

use App\Enums\CampaignStatus;
use App\Repositories\Contracts\BookmarkInterface;
use App\Repositories\Contracts\CampaignInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class BookmarkService
{
    public function __construct(
        private readonly BookmarkInterface $bookmarkRepo,
        private readonly CampaignInterface $campaignRepo,
    ) {}

    public function getBookmarkedCampaigns(int $userId, int $perPage = 15): LengthAwarePaginator
    {
        return $this->bookmarkRepo->getBookmarkedCampaigns($userId, $perPage);
    }

    /**
     * @return array{campaign_id: int, is_bookmarked: bool}
     */
    public function store(int $userId, int $campaignId): array
    {
        $campaign = $this->campaignRepo->findById($campaignId);

        if (! $campaign) {
            throw new NotFoundHttpException(trans('campaign.not_found'));
        }

        if ($campaign->status !== CampaignStatus::ACTIVE) {
            throw ValidationException::withMessages([
                'campaign_id' => [trans('bookmark.campaign_not_active')],
            ]);
        }

        $this->bookmarkRepo->upsertBookmark($userId, $campaignId);

        return [
            'campaign_id' => $campaignId,
            'is_bookmarked' => true,
        ];
    }

    /**
     * @return array{campaign_id: int, is_bookmarked: bool}
     */
    public function destroy(int $userId, int $campaignId): array
    {
        $this->bookmarkRepo->deleteBookmark($userId, $campaignId);

        return [
            'campaign_id' => $campaignId,
            'is_bookmarked' => false,
        ];
    }
}
