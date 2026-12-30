<?php

namespace App\Repositories\Contracts;

use App\Models\CampaignComment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface CampaignCommentInterface
{
    public function getPublicByCampaignId(int $campaignId, int $perPage = 10): LengthAwarePaginator;

    public function getPublicRepliesByCommentId(int $commentId, int $perPage = 10): LengthAwarePaginator;

    public function findById(int $id): ?CampaignComment;

    public function create(array $data): CampaignComment;

    public function delete(CampaignComment $comment): bool;
}
