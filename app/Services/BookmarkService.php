<?php

namespace App\Services;

use App\Enums\CampaignStatus;
use App\Enums\ItemDonationStatus;
use App\Repositories\Contracts\BookmarkInterface;
use App\Repositories\Contracts\CampaignInterface;
use App\Repositories\Contracts\ItemDonationInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class BookmarkService
{
    public function __construct(
        private readonly BookmarkInterface $bookmarkRepo,
        private readonly CampaignInterface $campaignRepo,
        private readonly ItemDonationInterface $itemDonationRepo,
    ) {}

    public function getBookmarkedCampaigns(int $userId, int $perPage = 15): LengthAwarePaginator
    {
        return $this->bookmarkRepo->getBookmarkedCampaigns($userId, $perPage);
    }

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

    public function destroy(int $userId, int $campaignId): array
    {
        $this->bookmarkRepo->deleteBookmark($userId, $campaignId);

        return [
            'campaign_id' => $campaignId,
            'is_bookmarked' => false,
        ];
    }

    public function getBookmarkedItemDonations(int $userId, int $perPage = 15): LengthAwarePaginator
    {
        return $this->bookmarkRepo->getBookmarkedItemDonations($userId, $perPage);
    }

    public function storeItemDonation(int $userId, int $itemDonationId): array
    {
        $itemDonation = $this->itemDonationRepo->findById($itemDonationId);

        if (! $itemDonation) {
            throw new NotFoundHttpException(trans('item_donation.not_found'));
        }

        if ($itemDonation->status !== ItemDonationStatus::Available) {
            throw ValidationException::withMessages([
                'item_donation_id' => [trans('bookmark.item_donation_not_available')],
            ]);
        }

        $this->bookmarkRepo->upsertItemDonationBookmark($userId, $itemDonationId);

        return [
            'item_donation_id' => $itemDonationId,
            'is_bookmarked' => true,
        ];
    }

    public function destroyItemDonation(int $userId, int $itemDonationId): array
    {
        $this->bookmarkRepo->deleteItemDonationBookmark($userId, $itemDonationId);

        return [
            'item_donation_id' => $itemDonationId,
            'is_bookmarked' => false,
        ];
    }
}
