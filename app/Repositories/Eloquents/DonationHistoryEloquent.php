<?php

namespace App\Repositories\Eloquents;

use App\Models\ItemDonation;
use App\Models\MoneyDonation;
use App\Repositories\Contracts\DonationHistoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class DonationHistoryEloquent implements DonationHistoryInterface
{
    private const MAX_PER_PAGE = 50;

    public function getHistoryByUserId(int $userId, array $filters): LengthAwarePaginator
    {
        $perPage = (int) ($filters['per_page'] ?? 15);
        $perPage = max(1, min($perPage, self::MAX_PER_PAGE));
        $page = (int) ($filters['page'] ?? 1);
        $page = max(1, $page);

        $type = $filters['type'] ?? null;
        $status = $filters['status'] ?? null;
        $search = $filters['search'] ?? null;

        $moneyQuery = $this->buildMoneyQuery($userId, $status, $search);
        $itemQuery = $this->buildItemQuery($userId, $status, $search);

        $baseQuery = match ($type) {
            'money' => $moneyQuery,
            'item' => $itemQuery,
            default => DB::query()->fromSub($moneyQuery->unionAll($itemQuery), 'donations'),
        };

        return $baseQuery
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage, ['*'], 'page', $page);
    }

    private function buildMoneyQuery(int $userId, ?string $status, ?string $search): Builder
    {
        return MoneyDonation::query()
            ->leftJoin('campaigns', 'campaigns.id', '=', 'money_donations.campaign_id')
            ->select([
                'money_donations.id',
                'money_donations.user_id',
                'money_donations.campaign_id',
                'campaigns.title as campaign_title',
                'money_donations.transaction_code as reference_code',
                'money_donations.amount',
                'money_donations.payment_method as method',
                'money_donations.payment_status as status',
                'money_donations.paid_at',
                DB::raw("'money' as type"),
                'money_donations.created_at',
            ])
            ->where('money_donations.user_id', $userId)
            ->whereNull('money_donations.deleted_at')
            ->when($status, fn (Builder $q): Builder => $q->where('money_donations.payment_status', $status))
            ->when($search, fn (Builder $q): Builder => $q->where(function (Builder $sub) use ($search): void {
                $sub->where('money_donations.transaction_code', 'like', "%{$search}%")
                    ->orWhere('money_donations.payment_method', 'like', "%{$search}%");
            }));
    }

    private function buildItemQuery(int $userId, ?string $status, ?string $search): Builder
    {
        return ItemDonation::query()
            ->leftJoin('campaigns', 'campaigns.id', '=', 'item_donations.campaign_id')
            ->select([
                'item_donations.id',
                'item_donations.user_id',
                'item_donations.campaign_id',
                'campaigns.title as campaign_title',
                'item_donations.donation_code as reference_code',
                'item_donations.total_quantity as amount',
                'item_donations.unit as method',
                'item_donations.status',
                DB::raw('NULL as paid_at'),
                DB::raw("'item' as type"),
                'item_donations.created_at',
            ])
            ->where('item_donations.user_id', $userId)
            ->whereNull('item_donations.deleted_at')
            ->when($status, fn (Builder $q): Builder => $q->where('item_donations.status', $status))
            ->when($search, fn (Builder $q): Builder => $q->where(function (Builder $sub) use ($search): void {
                $sub->where('item_donations.donation_code', 'like', "%{$search}%")
                    ->orWhere('item_donations.item_name', 'like', "%{$search}%");
            }));
    }
}
