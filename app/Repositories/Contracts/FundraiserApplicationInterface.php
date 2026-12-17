<?php

namespace App\Repositories\Contracts;

use App\Models\FundraiserApplication;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface FundraiserApplicationInterface
{
    public function create(array $data): FundraiserApplication;

    public function findById(int $id): ?FundraiserApplication;

    public function findByIdForUpdate(int $id): ?FundraiserApplication;

    public function findLatestByUserId(int $userId): ?FundraiserApplication;

    public function findApprovedByUserId(int $userId): ?FundraiserApplication;

    public function getPending(int $perPage = 15): LengthAwarePaginator;

    public function update(FundraiserApplication $application, array $data): FundraiserApplication;

    public function findPendingOrApprovedByUserId(int $userId): ?FundraiserApplication;

    public function paginate(?string $status, int $perPage = 15): LengthAwarePaginator;
}
