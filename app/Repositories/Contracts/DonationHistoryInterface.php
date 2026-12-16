<?php

namespace App\Repositories\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface DonationHistoryInterface
{
    public function getHistoryByUserId(int $userId, array $filters): LengthAwarePaginator;
}
