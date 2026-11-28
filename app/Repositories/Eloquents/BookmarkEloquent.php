<?php

namespace App\Repositories\Eloquents;

use App\Enums\CampaignStatus;
use App\Models\Bookmark;
use App\Models\Campaign;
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
}
