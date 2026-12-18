<?php

namespace App\Repositories\Contracts;

use App\Models\Bookmark;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface BookmarkInterface
{
    public function getBookmarkedCampaigns(int $userId, int $perPage = 15): LengthAwarePaginator;

    public function upsertBookmark(int $userId, int $campaignId): Bookmark;

    public function deleteBookmark(int $userId, int $campaignId): void;

    public function getBookmarkedItemDonations(int $userId, int $perPage = 15): LengthAwarePaginator;

    public function upsertItemDonationBookmark(int $userId, int $itemDonationId): Bookmark;

    public function deleteItemDonationBookmark(int $userId, int $itemDonationId): void;
}
