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

    /**
     * @param  array<string, mixed>  $filters
     */
    public function getByUserId(int $userId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->withdrawalRepo->getByUserId($userId, $filters, $perPage);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function getAll(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->withdrawalRepo->getAll($filters, $perPage);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{withdrawal: Withdrawal}
     */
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
                || ! in_array($campaign->donation_type, [DonationType::MONEY, DonationType::BOTH], true)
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

    /**
     * @param  array<string, mixed>  $data
     * @return array{withdrawal: Withdrawal}
     */
    public function verify(int $id, User $admin, array $data): array
    {
        $result = $this->transactionManager->run(function () use ($id, $admin, $data): array {
            $withdrawal = $this->withdrawalRepo->findByIdForUpdate($id);

            if (! $withdrawal) {
                throw new NotFoundHttpException(trans('withdrawal.not_found'));
            }

            if ($withdrawal->status !== WithdrawalStatus::Pending) {
                throw ValidationException::withMessages([
                    'status' => [trans('withdrawal.not_pending')],
                ]);
            }

            $newStatus = $data['status'];
            $isDisbursed = $newStatus === WithdrawalStatus::Disbursed->value;

            $updated = $this->withdrawalRepo->update($withdrawal, [
                'status' => $newStatus,
                'transfer_reference' => $isDisbursed ? ($data['transfer_reference'] ?? null) : null,
                'proof_transfer_url' => $isDisbursed ? ($data['proof_transfer_url'] ?? null) : null,
                'admin_notes' => $data['admin_notes'] ?? null,
                'reviewed_at' => now(),
                'processed_at' => $isDisbursed ? now() : null,
            ]);

            $this->auditLogService->record(
                $admin->id,
                $isDisbursed ? 'disburse' : 'reject',
                Withdrawal::class,
                $updated->id,
                ['status' => WithdrawalStatus::Pending->value],
                [
                    'status' => $newStatus,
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
