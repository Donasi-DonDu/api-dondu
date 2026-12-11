<?php

namespace App\Services;

use App\Contracts\CacheManagerInterface;
use App\Contracts\TransactionManagerInterface;
use App\Enums\CampaignStatus;
use App\Enums\DonationType;
use App\Enums\ItemCondition;
use App\Enums\ItemDonationStatus;
use App\Enums\MedicineType;
use App\Models\CampaignItemRequirement;
use App\Models\ItemDonation;
use App\Models\ItemDonationLocation;
use App\Models\User;
use App\Repositories\Contracts\CampaignInterface;
use App\Repositories\Contracts\ItemDonationInterface;
use App\Repositories\Contracts\ItemDonationLocationInterface;
use App\Repositories\Contracts\MoneyDonationInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ItemDonationService
{
    public function __construct(
        private readonly ItemDonationInterface $itemDonationRepo,
        private readonly ItemDonationLocationInterface $allocationRepo,
        private readonly MoneyDonationInterface $moneyDonationRepo,
        private readonly CampaignInterface $campaignRepo,
        private readonly TransactionManagerInterface $transactionManager,
        private readonly CacheManagerInterface $cacheManager,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array{item_donation: ItemDonation}
     */
    public function create(int $userId, array $data): array
    {
        return $this->transactionManager->run(function () use ($userId, $data): array {
            $requirement = $this->itemDonationRepo->findRequirementForUpdate((int) $data['requirement_id']);

            if (! $requirement) {
                throw ValidationException::withMessages([
                    'requirement_id' => [trans('item_donation.requirement_exists')],
                ]);
            }

            $campaign = $this->campaignRepo->findById($requirement->campaign_id);

            if (
                ! $campaign
                || $campaign->status !== CampaignStatus::ACTIVE
                || ! in_array($campaign->donation_type, [DonationType::ITEM, DonationType::BOTH], true)
            ) {
                throw ValidationException::withMessages([
                    'requirement_id' => [trans('item_donation.campaign_not_eligible')],
                ]);
            }

            $locationId = (int) $data['location_id'];
            if (! $this->itemDonationRepo->campaignHasLocation($campaign->id, $locationId)) {
                throw ValidationException::withMessages([
                    'location_id' => [trans('item_donation.location_not_in_campaign')],
                ]);
            }

            $quantity = (int) $data['quantity'];
            $this->validateCategoryAndRequirementRules($requirement, $data, $quantity);

            $itemDonation = $this->itemDonationRepo->create([
                'user_id' => $userId,
                'campaign_id' => $requirement->campaign_id,
                'item_category_id' => $requirement->item_category_id,
                'requirement_id' => $requirement->id,
                'item_name' => $requirement->item_name,
                'total_quantity' => $quantity,
                'unit' => $requirement->unit,
                'specifications' => $requirement->specification,
                'condition' => $data['condition'],
                'expired_at' => $data['expired_at'] ?? null,
                'description' => $data['notes'] ?? null,
                'status' => ItemDonationStatus::SCHEDULED->value,
                'donation_code' => $this->generateUniqueDonationCode(),
                'metadata' => $data['metadata'] ?? null,
            ]);

            $this->allocationRepo->create([
                'item_donation_id' => $itemDonation->id,
                'location_id' => $locationId,
                'allocated_quantity' => $quantity,
                'dropoff_schedule' => $data['dropoff_schedule'] ?? null,
                'status' => ItemDonationStatus::WAITING_DELIVERY->value,
            ]);

            if (! empty($data['image_path'])) {
                $this->itemDonationRepo->createImage($itemDonation->id, $data['image_path'], true);
            }

            return [
                'item_donation' => $this->itemDonationRepo->findByIdWithRelations($itemDonation->id),
            ];
        });
    }

    public function getHistory(int $userId, int $perPage = 15): LengthAwarePaginator
    {
        return $this->itemDonationRepo->getByUserId($userId, $perPage);
    }

    /**
     * @return array{item_donation: ItemDonation}
     */
    public function findDetail(int $id, User $user): array
    {
        $itemDonation = $this->itemDonationRepo->findByIdWithRelations($id);

        if (! $itemDonation) {
            throw new NotFoundHttpException(trans('item_donation.not_found'));
        }

        $isOwner = $itemDonation->user_id === $user->id;
        $isCampaignFundraiser = $itemDonation->campaign?->user_id === $user->id;

        if (! $isOwner && ! $isCampaignFundraiser && ! $user->isAdmin()) {
            throw new AccessDeniedHttpException(trans('item_donation.unauthorized'));
        }

        return ['item_donation' => $itemDonation];
    }

    /**
     * @return array{item_donation: ItemDonation}
     */
    public function cancel(int $id, int $userId): array
    {
        return $this->transactionManager->run(function () use ($id, $userId): array {
            $itemDonation = $this->itemDonationRepo->findByIdForUpdate($id);

            if (! $itemDonation) {
                throw new NotFoundHttpException(trans('item_donation.not_found'));
            }

            if ($itemDonation->user_id !== $userId) {
                throw new AccessDeniedHttpException(trans('item_donation.unauthorized'));
            }

            $cancellableStatuses = [
                ItemDonationStatus::SCHEDULED,
                ItemDonationStatus::WAITING_DELIVERY,
            ];

            if (! in_array($itemDonation->status, $cancellableStatuses, true)) {
                throw ValidationException::withMessages([
                    'status' => [trans('item_donation.cannot_cancel')],
                ]);
            }

            $this->allocationRepo->updateStatusByItemDonationId($itemDonation->id, ItemDonationStatus::CANCELLED->value);
            $updated = $this->itemDonationRepo->update($itemDonation, [
                'status' => ItemDonationStatus::CANCELLED->value,
            ]);

            return ['item_donation' => $updated];
        });
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{
     *     money_summary: array{target_amount: float, collected_amount: float},
     *     money_donations: array<int, array<string, mixed>>,
     *     item_progress: array<int, array<string, mixed>>,
     *     allocations: LengthAwarePaginator
     * }
     */
    public function getFundraiserCampaignDonations(int $campaignId, int $fundraiserId, array $filters = [], int $perPage = 15): array
    {
        $campaign = $this->campaignRepo->findById($campaignId);

        if (! $campaign) {
            throw new NotFoundHttpException(trans('campaign.not_found'));
        }

        if ($campaign->user_id !== $fundraiserId) {
            throw new AccessDeniedHttpException(trans('campaign.unauthorized'));
        }

        $moneyDonations = $this->moneyDonationRepo->getByCampaignId($campaign->id)->map(fn ($donation): array => [
            'id' => $donation->id,
            'transaction_code' => $donation->transaction_code,
            'donor_name' => $donation->is_anonymous ? 'Hamba Allah' : ($donation->donor_name ?? $donation->user?->name),
            'amount' => (float) $donation->amount,
            'payment_method' => $donation->payment_method,
            'payment_status' => $donation->payment_status,
            'is_anonymous' => (bool) $donation->is_anonymous,
            'message' => $donation->message,
            'paid_at' => $donation->paid_at?->toISOString(),
            'created_at' => $donation->created_at?->toISOString(),
        ])->values()->all();

        $itemProgress = $campaign->itemRequirements->map(fn ($requirement): array => [
            'id' => $requirement->id,
            'item_name' => $requirement->item_name,
            'unit' => $requirement->unit,
            'target_quantity' => $requirement->target_quantity !== null ? (int) $requirement->target_quantity : null,
            'collected_quantity' => (int) $requirement->collected_quantity,
            'progress_percentage' => $requirement->target_quantity !== null && $requirement->target_quantity > 0
                ? min(100, round(($requirement->collected_quantity / $requirement->target_quantity) * 100, 2))
                : 0,
        ])->values()->all();

        $allocations = $this->allocationRepo->getByCampaignIdPaginated($campaign->id, $filters, $perPage);

        return [
            'money_summary' => [
                'target_amount' => (float) $campaign->target_amount,
                'collected_amount' => (float) $campaign->collected_amount,
            ],
            'money_donations' => $moneyDonations,
            'item_progress' => $itemProgress,
            'allocations' => $allocations,
        ];
    }

    /**
     * @return array{allocation: ItemDonationLocation}
     */
    public function receiveAllocation(int $allocationId, User $fundraiser): array
    {
        $result = $this->transactionManager->run(function () use ($allocationId, $fundraiser): array {
            $allocation = $this->allocationRepo->findByIdForUpdate($allocationId);

            if (! $allocation) {
                throw new NotFoundHttpException(trans('item_donation.allocation_not_found'));
            }

            $itemDonation = $this->itemDonationRepo->findByIdForUpdate($allocation->item_donation_id);
            $campaign = $itemDonation ? $this->itemDonationRepo->lockCampaignForUpdate($itemDonation->campaign_id) : null;

            if (! $itemDonation || ! $campaign) {
                throw new NotFoundHttpException(trans('item_donation.not_found'));
            }

            if ($campaign->user_id !== $fundraiser->id) {
                throw new AccessDeniedHttpException(trans('campaign.unauthorized'));
            }

            $receivableStatuses = [
                ItemDonationStatus::SCHEDULED,
                ItemDonationStatus::WAITING_DELIVERY,
            ];

            if (! in_array($allocation->status, $receivableStatuses, true)) {
                throw ValidationException::withMessages([
                    'status' => [trans('item_donation.invalid_receive_transition')],
                ]);
            }

            $requirement = $itemDonation->requirement_id
                ? $this->itemDonationRepo->findRequirementForUpdate($itemDonation->requirement_id)
                : null;

            $updatedAllocation = $this->allocationRepo->update($allocation, [
                'status' => ItemDonationStatus::RECEIVED->value,
                'received_at' => now(),
                'received_by' => $fundraiser->id,
            ]);

            $this->itemDonationRepo->update($itemDonation, [
                'status' => ItemDonationStatus::RECEIVED->value,
            ]);

            if ($requirement) {
                $this->itemDonationRepo->incrementRequirementCollectedQuantity($requirement, $allocation->allocated_quantity);
            }

            $this->itemDonationRepo->incrementCampaignDonorCount($campaign);

            return ['allocation' => $updatedAllocation];
        });

        $this->cacheManager->invalidateNamespace(CampaignService::PUBLIC_CACHE_NAMESPACE);
        $this->cacheManager->forget(AdminDashboardService::CACHE_KEY);

        return $result;
    }

    /**
     * @return array{allocation: ItemDonationLocation}
     */
    public function updateAllocationStatus(int $allocationId, User $fundraiser, string $newStatus): array
    {
        $result = $this->transactionManager->run(function () use ($allocationId, $fundraiser, $newStatus): array {
            $allocation = $this->allocationRepo->findByIdForUpdate($allocationId);

            if (! $allocation) {
                throw new NotFoundHttpException(trans('item_donation.allocation_not_found'));
            }

            $itemDonation = $this->itemDonationRepo->findByIdForUpdate($allocation->item_donation_id);
            $campaign = $itemDonation ? $this->itemDonationRepo->lockCampaignForUpdate($itemDonation->campaign_id) : null;

            if (! $itemDonation || ! $campaign) {
                throw new NotFoundHttpException(trans('item_donation.not_found'));
            }

            if ($campaign->user_id !== $fundraiser->id) {
                throw new AccessDeniedHttpException(trans('campaign.unauthorized'));
            }

            $allowedNext = match ($allocation->status) {
                ItemDonationStatus::RECEIVED => ItemDonationStatus::InDistribution->value,
                ItemDonationStatus::InDistribution => ItemDonationStatus::Distributed->value,
                default => null,
            };

            if ($allowedNext !== $newStatus) {
                throw ValidationException::withMessages([
                    'status' => [trans('item_donation.invalid_status_transition')],
                ]);
            }

            $updatedAllocation = $this->allocationRepo->update($allocation, [
                'status' => $newStatus,
                'received_by' => $fundraiser->id,
            ]);

            $this->itemDonationRepo->update($itemDonation, [
                'status' => $newStatus,
            ]);

            return ['allocation' => $updatedAllocation];
        });

        $this->cacheManager->invalidateNamespace(CampaignService::PUBLIC_CACHE_NAMESPACE);

        return $result;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function validateCategoryAndRequirementRules(CampaignItemRequirement $requirement, array $data, int $quantity): void
    {
        $category = $requirement->itemCategory;
        $allowedConditions = $category && is_array($category->allowed_conditions) && $category->allowed_conditions !== []
            ? $category->allowed_conditions
            : ($requirement->accepted_conditions ?? []);

        if (! in_array($data['condition'], $allowedConditions, true) || ! in_array($data['condition'], $requirement->accepted_conditions ?? $allowedConditions, true)) {
            throw ValidationException::withMessages([
                'condition' => [trans('item_donation.condition_not_accepted')],
            ]);
        }

        if ($category && $category->requires_medicine_type && ! in_array($data['condition'], [ItemCondition::New->value, ItemCondition::Sealed->value], true)) {
            throw ValidationException::withMessages([
                'condition' => [trans('item_donation.condition_not_accepted')],
            ]);
        }

        $minQuantity = max(1, (int) ($category?->min_quantity ?? 1));
        if ($quantity < $minQuantity) {
            throw ValidationException::withMessages([
                'quantity' => [trans('item_donation.quantity_below_category_min', ['min' => $minQuantity])],
            ]);
        }

        if ($requirement->target_quantity !== null) {
            $pendingQuantity = $this->itemDonationRepo->sumPendingQuantityForRequirement($requirement->id);
            $remainingQuantity = $requirement->target_quantity - $requirement->collected_quantity - $pendingQuantity;

            if ($quantity > $remainingQuantity) {
                throw ValidationException::withMessages([
                    'quantity' => [trans('item_donation.quantity_exceeds_remaining', ['remaining' => max(0, $remainingQuantity)])],
                ]);
            }
        }

        if ($category && $category->requires_expiry) {
            if (empty($data['expired_at'])) {
                throw ValidationException::withMessages([
                    'expired_at' => [trans('item_donation.expired_at_required')],
                ]);
            }

            $minExpiryDays = (int) ($category->min_expiry_days ?? 0);
            $minExpiryDate = now()->startOfDay()->addDays($minExpiryDays);

            if (Carbon::parse((string) $data['expired_at'])->startOfDay()->lt($minExpiryDate)) {
                throw ValidationException::withMessages([
                    'expired_at' => [trans('item_donation.expired_at_min_days', ['days' => $minExpiryDays])],
                ]);
            }
        }

        if ($category && $category->requires_medicine_type) {
            $medicineType = $data['metadata']['medicine_type'] ?? null;

            if (! is_string($medicineType) || MedicineType::tryFrom($medicineType) === null) {
                throw ValidationException::withMessages([
                    'metadata.medicine_type' => [trans('item_donation.medicine_type_required')],
                ]);
            }
        }
    }

    private function generateUniqueDonationCode(): string
    {
        $year = now()->format('y');

        do {
            $code = sprintf('DND-%s-%06d', $year, random_int(0, 999999));
        } while ($this->itemDonationRepo->existsByDonationCode($code));

        return $code;
    }
}
