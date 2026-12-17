<?php

namespace App\Repositories\Eloquents;

use App\Enums\FundraiserStatus;
use App\Models\FundraiserApplication;
use App\Repositories\Contracts\FundraiserApplicationInterface;
use App\Repositories\Contracts\FundraiserVerificationRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class FundraiserApplicationEloquent implements FundraiserApplicationInterface, FundraiserVerificationRepositoryInterface
{
    public function create(array $data): FundraiserApplication
    {
        return FundraiserApplication::create($data);
    }

    public function findById(int $id): ?FundraiserApplication
    {
        return FundraiserApplication::with('user')->find($id);
    }

    public function findByIdForUpdate(int $id): ?FundraiserApplication
    {
        return FundraiserApplication::with('user')->lockForUpdate()->find($id);
    }

    public function findLatestByUserId(int $userId): ?FundraiserApplication
    {
        return FundraiserApplication::where('user_id', $userId)->latest()->first();
    }

    public function findApprovedByUserId(int $userId): ?FundraiserApplication
    {
        return FundraiserApplication::where('user_id', $userId)
            ->where('status', FundraiserStatus::APPROVED->value)
            ->latest('id')
            ->first();
    }

    public function findPendingOrApprovedByUserId(int $userId): ?FundraiserApplication
    {
        return FundraiserApplication::where('user_id', $userId)
            ->whereIn('status', [
                FundraiserStatus::Pending->value,
                FundraiserStatus::PENDING_VERIFICATION->value,
                FundraiserStatus::APPROVED->value,
            ])
            ->latest()
            ->first();
    }

    public function paginate(?string $status, int $perPage = 15): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage, self::MAX_PER_PAGE));
        $query = FundraiserApplication::with('user')->latest();

        if ($status !== null) {
            if ($status === FundraiserStatus::Pending->value) {
                $query->whereIn('status', [FundraiserStatus::Pending->value, FundraiserStatus::PENDING_VERIFICATION->value]);
            } else {
                $query->where('status', $status);
            }
        }

        return $query->paginate($perPage);
    }

    private const MAX_PER_PAGE = 50;

    public function getPending(int $perPage = 15): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage, self::MAX_PER_PAGE));

        return FundraiserApplication::with('user')
            ->whereIn('status', [
                FundraiserStatus::Pending->value,
                FundraiserStatus::PENDING_VERIFICATION->value,
            ])
            ->latest()
            ->paginate($perPage);
    }

    public function update(FundraiserApplication $application, array $data): FundraiserApplication
    {
        $application->update($data);

        return $application->refresh();
    }
}
