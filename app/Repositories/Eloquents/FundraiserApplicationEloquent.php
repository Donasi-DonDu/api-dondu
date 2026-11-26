<?php

namespace App\Repositories\Eloquents;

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

    public function getPending(int $perPage = 15): LengthAwarePaginator
    {
        return FundraiserApplication::with('user')
            ->where('status', 'menunggu_verifikasi')
            ->latest()
            ->paginate($perPage);
    }

    public function update(FundraiserApplication $application, array $data): FundraiserApplication
    {
        $application->update($data);

        return $application->refresh();
    }
}
