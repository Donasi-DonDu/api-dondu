<?php

namespace App\Services;

use App\Repositories\Contracts\DonationHistoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class DonationHistoryService
{
    public function __construct(
        private readonly DonationHistoryInterface $donationHistoryRepo,
    ) {}

    /**
     * @param  array{
     *     type?: string|null,
     *     status?: string|null,
     *     search?: string|null,
     *     per_page?: int,
     *     page?: int|null
     * }  $filters
     */
    public function getHistory(int $userId, array $filters): LengthAwarePaginator
    {
        return $this->donationHistoryRepo->getHistoryByUserId($userId, $filters);
    }
}
