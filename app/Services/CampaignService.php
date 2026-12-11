<?php

namespace App\Services;

use App\Contracts\CacheManagerInterface;
use App\Contracts\TransactionManagerInterface;
use App\Enums\CampaignStatus;
use App\Enums\DonationType;
use App\Models\Campaign;
use App\Repositories\Contracts\CampaignInterface;
use App\Repositories\Contracts\CampaignItemRequirementInterface;
use App\Repositories\Contracts\LocationInterface;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class CampaignService
{
    public const PUBLIC_CACHE_NAMESPACE = 'public_campaigns';

    private const PUBLIC_CACHE_TTL_SECONDS = 300;

    public static function detailCacheKeySuffix(int $campaignId): string
    {
        return "detail:{$campaignId}";
    }

    public function __construct(
        private readonly CampaignInterface $campaignRepo,
        private readonly CampaignItemRequirementInterface $requirementRepo,
        private readonly LocationInterface $locationRepo,
        private readonly TransactionManagerInterface $transactionManager,
        private readonly AuditLogService $auditLogService,
        private readonly CacheManagerInterface $cacheManager,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array{campaign: Campaign}
     */
    public function create(array $data): array
    {
        return $this->transactionManager->run(function () use ($data): array {
            $this->ensureTargetAmountMatchesDonationType($data['donation_type'] ?? null, $data['target_amount'] ?? null);

            $data['target_amount'] ??= 0;
            $data['collected_amount'] = 0;
            $data['donor_count'] = 0;
            $data['status'] = CampaignStatus::DRAFT->value;

            return ['campaign' => $this->campaignRepo->create($data)];
        });
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function getAll(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->campaignRepo->getAll($filters, $perPage);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function getPublic(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        if (! empty($filters['user_id'])) {
            return $this->campaignRepo->getPublic($filters, $perPage);
        }

        if (isset($filters['search']) && is_string($filters['search'])) {
            $filters['search'] = trim($filters['search']);
        }

        $cacheFilters = $filters;
        ksort($cacheFilters);
        $page = max(1, (int) request()->integer('page', 1));
        $keySuffix = 'list:'.md5(json_encode([
            'filters' => $cacheFilters,
            'per_page' => $perPage,
            'page' => $page,
        ], JSON_THROW_ON_ERROR));

        return $this->cacheManager->rememberVersioned(
            self::PUBLIC_CACHE_NAMESPACE,
            $keySuffix,
            self::PUBLIC_CACHE_TTL_SECONDS,
            fn (): LengthAwarePaginator => $this->campaignRepo->getPublic($filters, $perPage)
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function getByUserId(int $userId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->campaignRepo->getByUserId($userId, $filters, $perPage);
    }

    /**
     * @return array{campaign: Campaign}
     */
    public function findById(int $id): array
    {
        $campaign = $this->campaignRepo->findById($id);

        if (! $campaign) {
            throw new NotFoundHttpException(trans('campaign.not_found'));
        }

        return ['campaign' => $campaign];
    }

    /**
     * @return array{campaign: Campaign}
     */
    public function findOwnedById(int $id, int $userId): array
    {
        return ['campaign' => $this->findOwnedCampaign($id, $userId)];
    }

    /**
     * @return array{campaign: Campaign}
     */
    public function findPublicById(int $id, ?int $userId = null): array
    {
        if ($userId !== null) {
            $campaign = $this->campaignRepo->findPublicById($id, $userId);
        } else {
            $campaign = $this->cacheManager->rememberVersioned(
                self::PUBLIC_CACHE_NAMESPACE,
                self::detailCacheKeySuffix($id),
                self::PUBLIC_CACHE_TTL_SECONDS,
                fn (): ?Campaign => $this->campaignRepo->findPublicById($id, null)
            );
        }

        if (! $campaign || $campaign->status !== CampaignStatus::ACTIVE) {
            throw new NotFoundHttpException(trans('campaign.not_found'));
        }

        return ['campaign' => $campaign];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{campaign: Campaign}
     */
    public function update(int $id, array $data, int $userId): array
    {
        return $this->transactionManager->run(function () use ($id, $data, $userId): array {
            $campaign = $this->findOwnedCampaign($id, $userId);

            if (! $this->isEditable($campaign)) {
                throw ValidationException::withMessages([
                    'campaign' => trans('campaign.status_not_editable'),
                ]);
            }

            unset($data['status'], $data['collected_amount'], $data['donor_count'], $data['user_id']);

            $this->ensureTargetAmountMatchesDonationType(
                $data['donation_type'] ?? $campaign->donation_type->value,
                array_key_exists('target_amount', $data) ? $data['target_amount'] : $campaign->target_amount,
            );

            $this->ensureDateRangeIsValid(
                $data['start_date'] ?? $campaign->start_date,
                $data['end_date'] ?? $campaign->end_date,
            );

            return ['campaign' => $this->campaignRepo->update($campaign, $data)];
        });
    }

    /**
     * @return array{campaign: Campaign}
     */
    public function submit(int $id, int $userId): array
    {
        $result = $this->transactionManager->run(function () use ($id, $userId): array {
            $campaign = $this->findOwnedCampaign($id, $userId);

            if (! $this->isEditable($campaign)) {
                throw ValidationException::withMessages([
                    'campaign' => trans('campaign.not_submittable'),
                ]);
            }

            if (in_array($campaign->donation_type, [DonationType::ITEM, DonationType::BOTH], true)) {
                if ($this->requirementRepo->countByCampaignId($campaign->id) === 0) {
                    throw ValidationException::withMessages([
                        'item_requirements' => trans('campaign.items_required_before_submit'),
                    ]);
                }

                if ($this->locationRepo->countByCampaign($campaign) === 0) {
                    throw ValidationException::withMessages([
                        'locations' => trans('campaign.locations_required_before_submit'),
                    ]);
                }
            }

            $submitted = $this->campaignRepo->update($campaign, [
                'status' => CampaignStatus::PENDING_VERIFICATION->value,
                'admin_notes' => null,
                'reviewed_at' => null,
            ]);

            return ['campaign' => $submitted];
        });

        $this->cacheManager->forget(AdminDashboardService::CACHE_KEY);

        return $result;
    }

    /**
     * @return array{campaign: Campaign}
     */
    public function review(int $id, string $status, ?string $adminNotes = null, ?int $adminId = null): array
    {
        if (! in_array($status, [CampaignStatus::ACTIVE->value, CampaignStatus::REJECTED->value, CampaignStatus::REVISION_NEEDED->value], true)) {
            throw ValidationException::withMessages([
                'status' => trans('campaign.status_invalid'),
            ]);
        }

        $result = $this->transactionManager->run(function () use ($id, $status, $adminNotes, $adminId): array {
            $campaign = $this->findById($id)['campaign'];

            if ($campaign->status !== CampaignStatus::PENDING_VERIFICATION) {
                throw ValidationException::withMessages([
                    'campaign' => trans('campaign.not_pending'),
                ]);
            }

            $oldStatus = $campaign->status->value;
            $reviewed = $this->campaignRepo->review($campaign, $status, $adminNotes);

            $action = match ($status) {
                CampaignStatus::ACTIVE->value => 'approve',
                CampaignStatus::REJECTED->value => 'reject',
                default => 'revision',
            };

            $this->auditLogService->record(
                $adminId,
                $action,
                Campaign::class,
                $reviewed->id,
                ['status' => $oldStatus],
                ['status' => $status],
                $adminNotes
            );

            return ['campaign' => $reviewed];
        });

        $this->cacheManager->invalidateNamespace(self::PUBLIC_CACHE_NAMESPACE);
        $this->cacheManager->forget(AdminDashboardService::CACHE_KEY);

        return $result;
    }

    /**
     * @return array{message: string}
     */
    public function delete(int $id, int $userId): array
    {
        return $this->transactionManager->run(function () use ($id, $userId): array {
            $campaign = $this->findOwnedCampaign($id, $userId);

            if ($campaign->status !== CampaignStatus::DRAFT) {
                throw ValidationException::withMessages([
                    'campaign' => trans('campaign.only_draft_deletable'),
                ]);
            }

            $this->campaignRepo->delete($campaign);

            return ['message' => trans('campaign.deleted')];
        });
    }

    private function isEditable(Campaign $campaign): bool
    {
        return in_array($campaign->status, [CampaignStatus::DRAFT, CampaignStatus::REVISION_NEEDED], true);
    }

    private function ensureTargetAmountMatchesDonationType(mixed $donationType, mixed $targetAmount): void
    {
        $type = $donationType instanceof DonationType ? $donationType->value : $donationType;

        if (in_array($type, [DonationType::MONEY->value, DonationType::BOTH->value], true) && (float) $targetAmount <= 0) {
            throw ValidationException::withMessages([
                'target_amount' => trans('campaign.target_amount_required'),
            ]);
        }
    }

    private function ensureDateRangeIsValid(mixed $startDate, mixed $endDate): void
    {
        if ($startDate === null || $endDate === null) {
            return;
        }

        $parsedStart = Carbon::parse($startDate)->startOfDay();
        $parsedEnd = Carbon::parse($endDate)->startOfDay();

        if ($parsedEnd->lt($parsedStart)) {
            throw ValidationException::withMessages([
                'end_date' => trans('campaign.end_date_after_start'),
            ]);
        }
    }

    private function findOwnedCampaign(int $id, int $userId): Campaign
    {
        $campaign = $this->campaignRepo->findById($id);

        if (! $campaign) {
            throw new NotFoundHttpException(trans('campaign.not_found'));
        }

        if ($campaign->user_id !== $userId) {
            throw new AccessDeniedHttpException(trans('campaign.unauthorized'));
        }

        return $campaign;
    }
}
