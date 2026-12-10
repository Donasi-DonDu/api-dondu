<?php

namespace App\Repositories\Eloquents;

use App\Enums\MoneyDonationStatus;
use App\Enums\WithdrawalStatus;
use App\Models\Campaign;
use App\Models\MoneyDonation;
use App\Models\Withdrawal;
use App\Repositories\Contracts\WithdrawalInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class WithdrawalEloquent implements WithdrawalInterface
{
    private const MAX_PER_PAGE = 50;

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Withdrawal
    {
        $withdrawal = Withdrawal::create($data);

        return $withdrawal->load(['campaign:id,title,user_id', 'user:id,name,email']);
    }

    public function findById(int $id): ?Withdrawal
    {
        return Withdrawal::query()
            ->with(['campaign:id,title,user_id', 'user:id,name,email'])
            ->find($id);
    }

    public function findByIdForUpdate(int $id): ?Withdrawal
    {
        return Withdrawal::query()
            ->where('id', $id)
            ->lockForUpdate()
            ->first();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function getByUserId(int $userId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage, self::MAX_PER_PAGE));

        return Withdrawal::query()
            ->with(['campaign:id,title,user_id'])
            ->where('user_id', $userId)
            ->when($filters['campaign_id'] ?? null, fn (Builder $q, mixed $v): Builder => $q->where('campaign_id', $v))
            ->when($filters['status'] ?? null, fn (Builder $q, mixed $v): Builder => $q->where('status', $v))
            ->latest()
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function getAll(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage, self::MAX_PER_PAGE));

        return Withdrawal::query()
            ->with(['campaign:id,title,user_id', 'user:id,name,email'])
            ->when($filters['campaign_id'] ?? null, fn (Builder $q, mixed $v): Builder => $q->where('campaign_id', $v))
            ->when($filters['status'] ?? null, fn (Builder $q, mixed $v): Builder => $q->where('status', $v))
            ->latest()
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Withdrawal $withdrawal, array $data): Withdrawal
    {
        $withdrawal->update($data);

        return $withdrawal->refresh()->load(['campaign:id,title,user_id', 'user:id,name,email']);
    }

    public function lockCampaignForUpdate(int $campaignId): ?Campaign
    {
        return Campaign::query()
            ->where('id', $campaignId)
            ->lockForUpdate()
            ->first();
    }

    public function hasPendingForCampaign(int $campaignId): bool
    {
        return Withdrawal::query()
            ->where('campaign_id', $campaignId)
            ->where('status', WithdrawalStatus::Pending->value)
            ->exists();
    }

    public function sumPaidMoneyDonationsForCampaign(int $campaignId): float
    {
        return (float) MoneyDonation::query()
            ->where('campaign_id', $campaignId)
            ->where('payment_status', MoneyDonationStatus::Paid->value)
            ->sum('amount');
    }

    public function sumReservedWithdrawalsForCampaign(int $campaignId): float
    {
        return (float) Withdrawal::query()
            ->where('campaign_id', $campaignId)
            ->whereIn('status', [
                WithdrawalStatus::Pending->value,
                WithdrawalStatus::Disbursed->value,
            ])
            ->sum('amount');
    }
}
