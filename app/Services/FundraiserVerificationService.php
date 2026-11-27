<?php

namespace App\Services;

use App\Contracts\TransactionManagerInterface;
use App\Models\FundraiserApplication;
use App\Models\User;
use App\Repositories\Contracts\FundraiserApplicationInterface;
use App\Repositories\Contracts\UserInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class FundraiserVerificationService
{
    public function __construct(
        private readonly FundraiserApplicationInterface $applicationRepository,
        private readonly UserInterface $userRepository,
        private readonly TransactionManagerInterface $transactionManager,
    ) {}

    public function getStatus(User $user): ?FundraiserApplication
    {
        return $this->applicationRepository->findLatestByUserId($user->id);
    }

    public function submit(User $user, array $data): FundraiserApplication
    {
        if ($user->isAdmin()) {
            throw ValidationException::withMessages([
                'fundraiser' => trans('fundraiser.admin_cannot_submit'),
            ]);
        }

        if ($user->fundraiser_status === 'approved') {
            throw ValidationException::withMessages([
                'fundraiser' => trans('fundraiser.already_approved'),
            ]);
        }

        if ($user->fundraiser_status === 'menunggu_verifikasi') {
            throw ValidationException::withMessages([
                'fundraiser' => trans('fundraiser.already_submitted'),
            ]);
        }

        return $this->transactionManager->run(function () use ($user, $data): FundraiserApplication {
            $userData = array_intersect_key($data, array_flip(['name', 'phone', 'address']));
            $applicationData = array_diff_key($data, array_flip(['name', 'phone', 'address']));
            $application = $this->applicationRepository->findLatestByUserId($user->id);

            if ($application?->status === 'ditolak') {
                $application = $this->applicationRepository->update($application, [
                    ...$applicationData,
                    'status' => 'menunggu_verifikasi',
                    'admin_notes' => null,
                    'reviewed_at' => null,
                ]);
            } else {
                $application = $this->applicationRepository->create([
                    ...$applicationData,
                    'user_id' => $user->id,
                    'status' => 'menunggu_verifikasi',
                ]);
            }

            if ($userData !== []) {
                $this->userRepository->updateProfile($user, $userData);
            }

            $this->userRepository->updateFundraiserStatus($user, 'menunggu_verifikasi');

            return $application;
        });
    }

    public function getPending(int $perPage = 15): LengthAwarePaginator
    {
        return $this->applicationRepository->getPending($perPage);
    }

    public function find(int $id): FundraiserApplication
    {
        $application = $this->applicationRepository->findById($id);

        if (! $application) {
            throw ValidationException::withMessages([
                'fundraiser' => trans('fundraiser.not_found'),
            ]);
        }

        return $application;
    }

    public function review(int $id, string $status, ?string $adminNotes = null): FundraiserApplication
    {
        if (! in_array($status, ['approved', 'ditolak'], true)) {
            throw ValidationException::withMessages([
                'status' => trans('fundraiser.status_invalid'),
            ]);
        }

        return $this->transactionManager->run(function () use ($id, $status, $adminNotes): FundraiserApplication {
            $application = $this->find($id);

            if ($application->status !== 'menunggu_verifikasi') {
                throw ValidationException::withMessages([
                    'fundraiser' => trans('fundraiser.not_pending'),
                ]);
            }

            $application = $this->applicationRepository->update($application, [
                'status' => $status,
                'admin_notes' => $adminNotes,
                'reviewed_at' => now(),
            ]);

            $this->userRepository->updateFundraiserStatus($application->user, $status);

            return $application;
        });
    }
}
