<?php

namespace App\Services;

use App\Repositories\Contracts\DonationHistoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class DonationHistoryService
{
    public function __construct(
        private readonly DonationHistoryInterface $donationHistoryRepo,
    ) {}

    public function getHistory(int $userId, array $filters): LengthAwarePaginator
    {
        return $this->donationHistoryRepo->getHistoryByUserId($userId, $filters);
    }
}
