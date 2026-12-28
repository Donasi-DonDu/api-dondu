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
        $excludeStatuses = $this->parseExcludeStatuses($filters['exclude_status'] ?? null);

        $moneyQuery = $this->buildMoneyQuery($userId, $status, $search, $excludeStatuses);
        $itemQuery = $this->buildItemQuery($userId, $status, $search, $excludeStatuses);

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

    /**
     * @param  string|array<int, string>|null  $excludeStatus
     * @return array<int, string>
     */
    private function parseExcludeStatuses(string|array|null $excludeStatus): array
    {
        if ($excludeStatus === null || $excludeStatus === '' || $excludeStatus === []) {
            return [];
        }

        $items = is_array($excludeStatus) ? $excludeStatus : explode(',', $excludeStatus);

        return array_values(array_unique(array_filter(
            array_map(
                static fn (mixed $item): string => strtolower(trim((string) $item)),
                $items
            ),
            static fn (string $item): bool => $item !== ''
        )));
    }

    /**
     * @param  array<int, string>  $excludeStatuses
     */
    private function buildMoneyQuery(int $userId, ?string $status, ?string $search, array $excludeStatuses = []): Builder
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
            ->when($excludeStatuses !== [], fn (Builder $q): Builder => $q->whereNotIn('money_donations.payment_status', $excludeStatuses))
            ->when($search, fn (Builder $q): Builder => $q->where(function (Builder $sub) use ($search): void {
                $sub->where('money_donations.transaction_code', 'like', "%{$search}%")
                    ->orWhere('money_donations.payment_method', 'like', "%{$search}%");
            }));
    }

    /**
     * @param  array<int, string>  $excludeStatuses
     */
    private function buildItemQuery(int $userId, ?string $status, ?string $search, array $excludeStatuses = []): Builder
    {
        return ItemDonation::query()
            ->select([
                'item_donations.id',
                'item_donations.user_id',
                DB::raw('NULL as campaign_id'),
                DB::raw('NULL as campaign_title'),
                'item_donations.title as reference_code',
                'item_donations.quantity as amount',
                'item_donations.unit as method',
                'item_donations.status',
                DB::raw('NULL as paid_at'),
                DB::raw("'item' as type"),
                'item_donations.created_at',
            ])
            ->where('item_donations.user_id', $userId)
            ->whereNull('item_donations.deleted_at')
            ->when($status, fn (Builder $q): Builder => $q->where('item_donations.status', $status))
            ->when($excludeStatuses !== [], fn (Builder $q): Builder => $q->whereNotIn('item_donations.status', $excludeStatuses))
            ->when($search, fn (Builder $q): Builder => $q->where(function (Builder $sub) use ($search): void {
                $sub->where('item_donations.title', 'like', "%{$search}%")
                    ->orWhere('item_donations.pickup_city', 'like', "%{$search}%")
                    ->orWhere('item_donations.pickup_district', 'like', "%{$search}%");
            }));
    }
}
