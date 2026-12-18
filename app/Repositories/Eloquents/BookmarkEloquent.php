<?php

namespace App\Repositories\Eloquents;

use App\Enums\CampaignStatus;
use App\Enums\ItemDonationStatus;
use App\Models\Bookmark;
use App\Models\Campaign;
use App\Models\ItemDonation;
use App\Repositories\Contracts\BookmarkInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class BookmarkEloquent implements BookmarkInterface
{
    private const MAX_PER_PAGE = 50;

    public function getBookmarkedCampaigns(int $userId, int $perPage = 15): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage, self::MAX_PER_PAGE));

        return Campaign::with(['category', 'user'])
            ->withExists([
                'bookmarks as is_bookmarked' => fn ($query) => $query->where('user_id', $userId),
            ])
            ->where('status', CampaignStatus::ACTIVE->value)
            ->whereHas('bookmarks', fn ($query) => $query->where('user_id', $userId))
            ->orderByDesc(
                Bookmark::select('created_at')
                    ->whereColumn('campaign_id', 'campaigns.id')
                    ->where('user_id', $userId)
                    ->limit(1)
            )
            ->paginate($perPage);
    }

    public function upsertBookmark(int $userId, int $campaignId): Bookmark
    {
        $bookmark = Bookmark::withTrashed()
            ->where('user_id', $userId)
            ->where('campaign_id', $campaignId)
            ->first();

        if ($bookmark) {
            if ($bookmark->trashed()) {
                $bookmark->restore();
            }

            return $bookmark;
        }

        return Bookmark::create([
            'user_id' => $userId,
            'campaign_id' => $campaignId,
        ]);
    }

    public function deleteBookmark(int $userId, int $campaignId): void
    {
        Bookmark::where('user_id', $userId)
            ->where('campaign_id', $campaignId)
            ->delete();
    }

    public function getBookmarkedItemDonations(int $userId, int $perPage = 15): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage, self::MAX_PER_PAGE));

        return ItemDonation::query()
            ->with(['itemCategory', 'images', 'user:id,name,avatar'])
            ->withExists([
                'bookmarks as is_bookmarked' => fn ($query) => $query->where('user_id', $userId),
            ])
            ->where('status', ItemDonationStatus::Available->value)
            ->whereHas('bookmarks', fn ($query) => $query->where('user_id', $userId))
            ->orderByDesc(
                Bookmark::select('created_at')
                    ->whereColumn('item_donation_id', 'item_donations.id')
                    ->where('user_id', $userId)
                    ->limit(1)
            )
            ->paginate($perPage);
    }

    public function upsertItemDonationBookmark(int $userId, int $itemDonationId): Bookmark
    {
        $bookmark = Bookmark::withTrashed()
            ->where('user_id', $userId)
            ->where('item_donation_id', $itemDonationId)
            ->first();

        if ($bookmark) {
            if ($bookmark->trashed()) {
                $bookmark->restore();
            }

            return $bookmark;
        }

        return Bookmark::create([
            'user_id' => $userId,
            'item_donation_id' => $itemDonationId,
        ]);
    }

    public function deleteItemDonationBookmark(int $userId, int $itemDonationId): void
    {
        Bookmark::query()
            ->where('user_id', $userId)
            ->where('item_donation_id', $itemDonationId)
            ->delete();
    }
}
