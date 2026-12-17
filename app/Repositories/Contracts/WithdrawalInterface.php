<?php

namespace App\Repositories\Contracts;

use App\Models\Campaign;
use App\Models\Withdrawal;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface WithdrawalInterface
{
    public function create(array $data): Withdrawal;

    public function findById(int $id): ?Withdrawal;

    public function findByIdForUpdate(int $id): ?Withdrawal;

    public function getByUserId(int $userId, array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function getAll(array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function update(Withdrawal $withdrawal, array $data): Withdrawal;

    public function lockCampaignForUpdate(int $campaignId): ?Campaign;

    public function hasPendingForCampaign(int $campaignId): bool;

    public function hasPendingForUser(int $userId): bool;

    public function sumPaidMoneyDonationsForCampaign(int $campaignId): float;

    public function sumReservedWithdrawalsForCampaign(int $campaignId): float;
}
