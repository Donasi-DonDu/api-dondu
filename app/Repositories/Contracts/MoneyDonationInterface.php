<?php

namespace App\Repositories\Contracts;

use App\Models\Campaign;
use App\Models\MoneyDonation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface MoneyDonationInterface
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): MoneyDonation;

    public function findByIdWithRelations(int $id): ?MoneyDonation;

    public function findByTransactionCodeForUpdate(string $transactionCode): ?MoneyDonation;

    public function getByUserId(int $userId, int $perPage = 15): LengthAwarePaginator;

    /**
     * @return Collection<int, MoneyDonation>
     */
    public function getByCampaignId(int $campaignId, int $limit = 50): Collection;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function getByCampaignIdPaginated(int $campaignId, array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function existsByTransactionCode(string $transactionCode): bool;

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(MoneyDonation $moneyDonation, array $data): MoneyDonation;

    public function lockCampaignForUpdate(int $campaignId): ?Campaign;

    public function incrementCampaignCollectedAndDonorCount(Campaign $campaign, float|string $amount): void;
}
