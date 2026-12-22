<?php

namespace App\Services;

use App\Contracts\CacheManagerInterface;
use App\Contracts\TransactionManagerInterface;
use App\Enums\CampaignStatus;
use App\Enums\DonationType;
use App\Enums\WithdrawalStatus;
use App\Models\User;
use App\Models\Withdrawal;
use App\Repositories\Contracts\WithdrawalInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class WithdrawalService
{
    public function __construct(
        private readonly WithdrawalInterface $withdrawalRepo,
        private readonly AuditLogService $auditLogService,
        private readonly TransactionManagerInterface $transactionManager,
        private readonly CacheManagerInterface $cacheManager,
    ) {}

    public function getByUserId(int $userId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->withdrawalRepo->getByUserId($userId, $filters, $perPage);
    }

    public function getAll(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->withdrawalRepo->getAll($filters, $perPage);
    }

    public function create(User $fundraiser, array $data): array
    {
        return $this->transactionManager->run(function () use ($fundraiser, $data): array {
            $campaign = $this->withdrawalRepo->lockCampaignForUpdate((int) $data['campaign_id']);

            if (! $campaign) {
                throw new NotFoundHttpException(trans('campaign.not_found'));
            }

            if ($campaign->user_id !== $fundraiser->id) {
                throw new AccessDeniedHttpException(trans('campaign.unauthorized'));
            }

            if (
                ! in_array($campaign->status, [CampaignStatus::ACTIVE, CampaignStatus::COMPLETED], true)
                || $campaign->donation_type !== DonationType::MONEY
            ) {
                throw ValidationException::withMessages([
                    'campaign_id' => [trans('withdrawal.campaign_not_eligible')],
                ]);
            }

            if ($this->withdrawalRepo->hasPendingForCampaign($campaign->id)) {
                throw ValidationException::withMessages([
                    'campaign_id' => [trans('withdrawal.pending_exists')],
                ]);
            }

            $paidTotalCents = (int) round($this->withdrawalRepo->sumPaidMoneyDonationsForCampaign($campaign->id) * 100);
            $reservedTotalCents = (int) round($this->withdrawalRepo->sumReservedWithdrawalsForCampaign($campaign->id) * 100);
            $availableBalanceCents = $paidTotalCents - $reservedTotalCents;
            $requestedAmountCents = (int) round((float) $data['amount'] * 100);

            if ($requestedAmountCents > $availableBalanceCents) {
                throw ValidationException::withMessages([
                    'amount' => [trans('withdrawal.insufficient_balance')],
                ]);
            }

            $withdrawal = $this->withdrawalRepo->create([
                'campaign_id' => $campaign->id,
                'user_id' => $fundraiser->id,
                'amount' => $data['amount'],
                'bank_name' => $data['bank_name'],
                'bank_account_number' => $data['bank_account_number'],
                'bank_account_name' => $data['bank_account_name'],
                'purpose_note' => $data['purpose_note'],
                'status' => WithdrawalStatus::Pending->value,
            ]);

            $this->auditLogService->record(
                $fundraiser->id,
                'create_withdrawal',
                Withdrawal::class,
                $withdrawal->id,
                null,
                [
                    'campaign_id' => $campaign->id,
                    'amount' => (float) $withdrawal->amount,
                    'status' => WithdrawalStatus::Pending->value,
                ]
            );

            return ['withdrawal' => $withdrawal];
        });
    }

    public function verify(int $id, User $admin, array $data): array
    {
        $result = $this->transactionManager->run(function () use ($id, $admin, $data): array {
            $withdrawal = $this->withdrawalRepo->findByIdForUpdate($id);

            if (! $withdrawal) {
                throw new NotFoundHttpException(trans('withdrawal.not_found'));
            }

            $oldStatus = $withdrawal->status;
            $nextStatus = WithdrawalStatus::from($data['status']);

            if (! $oldStatus->canTransitionTo($nextStatus)) {
                throw ValidationException::withMessages([
                    'status' => [trans('withdrawal.invalid_transition')],
                ]);
            }

            $isDisbursed = $nextStatus === WithdrawalStatus::Disbursed;

            $updated = $this->withdrawalRepo->update($withdrawal, [
                'status' => $nextStatus->value,
                'transfer_reference' => $isDisbursed ? ($data['transfer_reference'] ?? null) : $withdrawal->transfer_reference,
                'proof_transfer_url' => $isDisbursed ? ($data['proof_transfer_url'] ?? null) : $withdrawal->proof_transfer_url,
                'admin_notes' => array_key_exists('admin_notes', $data) ? $data['admin_notes'] : $withdrawal->admin_notes,
                'reviewed_at' => $withdrawal->reviewed_at ?? now(),
                'processed_at' => $isDisbursed ? now() : $withdrawal->processed_at,
            ]);

            $auditAction = match ($nextStatus) {
                WithdrawalStatus::Approved => 'approve',
                WithdrawalStatus::Processing => 'process',
                WithdrawalStatus::Disbursed => 'disburse',
                WithdrawalStatus::Rejected => 'reject',
                WithdrawalStatus::Pending => 'pending',
            };

            $this->auditLogService->record(
                $admin->id,
                $auditAction,
                Withdrawal::class,
                $updated->id,
                ['status' => $oldStatus->value],
                [
                    'status' => $nextStatus->value,
                    'transfer_reference' => $updated->transfer_reference,
                ],
                $data['admin_notes'] ?? null
            );

            return ['withdrawal' => $updated];
        });

        if ($result['withdrawal']->status === WithdrawalStatus::Disbursed) {
            $this->cacheManager->forgetVersioned(
                CampaignService::PUBLIC_CACHE_NAMESPACE,
                CampaignService::detailCacheKeySuffix((int) $result['withdrawal']->campaign_id)
            );
        }

        return $result;
    }
}
