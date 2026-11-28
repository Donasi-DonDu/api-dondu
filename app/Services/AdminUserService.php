<?php

namespace App\Services;

use App\Contracts\TransactionManagerInterface;
use App\Enums\AccountStatus;
use App\Models\User;
use App\Repositories\Contracts\AdminUserInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class AdminUserService
{
    public function __construct(
        private readonly AdminUserInterface $adminUserRepo,
        private readonly AuditLogService $auditLogService,
        private readonly TransactionManagerInterface $transactionManager,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     */
    public function getPaginated(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->adminUserRepo->getPaginated($filters, $perPage);
    }

    /**
     * @return array{user: User}
     */
    public function findDetail(int $id): array
    {
        $user = $this->adminUserRepo->findByIdWithCounts($id);

        if (! $user) {
            throw new NotFoundHttpException(trans('admin.user_not_found'));
        }

        return ['user' => $user];
    }

    /**
     * @return array{user: User}
     */
    public function updateStatus(int $id, string $newStatus, User $admin): array
    {
        return $this->transactionManager->run(function () use ($id, $newStatus, $admin): array {
            $user = $this->adminUserRepo->findByIdWithCounts($id);

            if (! $user) {
                throw new NotFoundHttpException(trans('admin.user_not_found'));
            }

            if ($user->id === $admin->id && $newStatus === AccountStatus::INACTIVE->value) {
                throw ValidationException::withMessages([
                    'account_status' => [trans('admin.cannot_suspend_self')],
                ]);
            }

            $oldStatus = $user->account_status?->value ?? (string) $user->account_status;
            $updated = $this->adminUserRepo->updateAccountStatus($user, $newStatus);

            if ($newStatus === AccountStatus::INACTIVE->value) {
                $this->adminUserRepo->revokeTokens($updated);
            }

            $action = match ($newStatus) {
                AccountStatus::INACTIVE->value => 'suspend',
                AccountStatus::ACTIVE->value => 'activate',
                default => 'update_status',
            };

            $this->auditLogService->record(
                $admin->id,
                $action,
                User::class,
                $updated->id,
                ['account_status' => $oldStatus],
                ['account_status' => $newStatus]
            );

            return ['user' => $updated];
        });
    }
}
