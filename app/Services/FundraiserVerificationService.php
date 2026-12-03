<?php

namespace App\Services;

use App\Contracts\TransactionManagerInterface;
use App\Enums\FundraiserStatus;
use App\Models\FundraiserApplication;
use App\Models\User;
use App\Repositories\Contracts\FundraiserApplicationInterface;
use App\Repositories\Contracts\UserInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class FundraiserVerificationService
{
    public function __construct(
        private readonly FundraiserApplicationInterface $applicationRepository,
        private readonly UserInterface $userRepository,
        private readonly TransactionManagerInterface $transactionManager,
        private readonly AuditLogService $auditLogService,
    ) {}

    public function getStatus(User $user): ?FundraiserApplication
    {
        return $this->applicationRepository->findLatestByUserId($user->id);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function submit(User $user, array $data): FundraiserApplication
    {
        if ($user->isAdmin()) {
            throw ValidationException::withMessages([
                'fundraiser' => trans('fundraiser.admin_cannot_submit'),
            ]);
        }

        if ($user->fundraiser_status === FundraiserStatus::APPROVED) {
            throw ValidationException::withMessages([
                'fundraiser' => trans('fundraiser.already_approved'),
            ]);
        }

        if ($user->fundraiser_status === FundraiserStatus::PENDING_VERIFICATION) {
            throw ValidationException::withMessages([
                'fundraiser' => trans('fundraiser.already_submitted'),
            ]);
        }

        return $this->transactionManager->run(function () use ($user, $data): FundraiserApplication {
            $userData = array_intersect_key($data, array_flip(['name', 'phone', 'address']));
            $applicationData = array_diff_key($data, array_flip(['name', 'phone', 'address']));
            $application = $this->applicationRepository->findLatestByUserId($user->id);

            if (in_array($application?->status, [FundraiserStatus::REJECTED, FundraiserStatus::REVISION_NEEDED], true)) {
                $application = $this->applicationRepository->update($application, [
                    ...$applicationData,
                    'status' => FundraiserStatus::PENDING_VERIFICATION->value,
                    'admin_notes' => null,
                    'reviewed_at' => null,
                ]);
            } else {
                $application = $this->applicationRepository->create([
                    ...$applicationData,
                    'user_id' => $user->id,
                    'status' => FundraiserStatus::PENDING_VERIFICATION->value,
                ]);
            }

            if ($userData !== []) {
                $this->userRepository->updateProfile($user, $userData);
            }

            $this->userRepository->updateFundraiserStatus($user, FundraiserStatus::PENDING_VERIFICATION->value);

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
            throw new NotFoundHttpException(trans('fundraiser.not_found'));
        }

        return $application;
    }

    public function review(int $id, string $status, ?string $adminNotes = null, ?int $adminId = null): FundraiserApplication
    {
        if (! in_array($status, [
            FundraiserStatus::APPROVED->value,
            FundraiserStatus::REJECTED->value,
            FundraiserStatus::REVISION_NEEDED->value,
        ], true)) {
            throw ValidationException::withMessages([
                'status' => trans('fundraiser.status_invalid'),
            ]);
        }

        return $this->transactionManager->run(function () use ($id, $status, $adminNotes, $adminId): FundraiserApplication {
            $application = $this->find($id);

            if ($application->status !== FundraiserStatus::PENDING_VERIFICATION) {
                throw ValidationException::withMessages([
                    'fundraiser' => trans('fundraiser.not_pending'),
                ]);
            }

            $oldStatus = $application->status->value;

            $application = $this->applicationRepository->update($application, [
                'status' => $status,
                'admin_notes' => $adminNotes,
                'reviewed_at' => now(),
            ]);

            $this->userRepository->updateFundraiserStatus($application->user, $status);

            $action = match ($status) {
                FundraiserStatus::APPROVED->value => 'approve',
                FundraiserStatus::REJECTED->value => 'reject',
                default => 'revision',
            };

            $this->auditLogService->record(
                $adminId,
                $action,
                FundraiserApplication::class,
                $application->id,
                ['status' => $oldStatus],
                ['status' => $status],
                $adminNotes
            );

            return $application;
        });
    }
}
