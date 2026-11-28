<?php

namespace App\Repositories\Contracts;

use App\Models\CampaignComment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface CampaignCommentInterface
{
    public function getPublicByCampaignId(int $campaignId, int $perPage = 10): LengthAwarePaginator;

    public function findById(int $id): ?CampaignComment;

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): CampaignComment;

    public function delete(CampaignComment $comment): bool;
}
