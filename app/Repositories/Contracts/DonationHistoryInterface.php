<?php

namespace App\Repositories\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface DonationHistoryInterface
{
    /**
     * @param  array{
     *     type?: string|null,
     *     status?: string|null,
     *     search?: string|null,
     *     per_page?: int,
     *     page?: int|null
     * }  $filters
     */
    public function getHistoryByUserId(int $userId, array $filters): LengthAwarePaginator;
}
