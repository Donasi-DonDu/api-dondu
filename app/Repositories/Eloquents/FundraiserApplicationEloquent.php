<?php

namespace App\Repositories\Eloquents;

use App\Enums\FundraiserStatus;
use App\Models\FundraiserApplication;
use App\Repositories\Contracts\FundraiserApplicationInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class FundraiserApplicationEloquent implements FundraiserApplicationInterface
{
    public function create(array $data): FundraiserApplication
    {
        return FundraiserApplication::create($data);
    }

    public function findById(int $id): ?FundraiserApplication
    {
        return FundraiserApplication::with('user')->find($id);
    }

    public function findLatestByUserId(int $userId): ?FundraiserApplication
    {
        return FundraiserApplication::where('user_id', $userId)->latest()->first();
    }

    private const MAX_PER_PAGE = 50;

    public function getPending(int $perPage = 15): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage, self::MAX_PER_PAGE));

        return FundraiserApplication::with('user')
            ->where('status', FundraiserStatus::PENDING_VERIFICATION->value)
            ->where('verification_stage', 'pending_review')
            ->latest()
            ->paginate($perPage);
    }

    public function update(FundraiserApplication $application, array $data): FundraiserApplication
    {
        $application->update($data);

        return $application->refresh();
    }
}
