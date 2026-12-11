<?php

namespace App\Services;

use App\Contracts\TransactionManagerInterface;
use App\Enums\ItemCondition;
use App\Models\Campaign;
use App\Models\CampaignItemRequirement;
use App\Models\ItemCategory;
use App\Repositories\Contracts\CampaignItemRequirementInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class CampaignItemRequirementService
{
    public function __construct(
        private readonly CampaignItemRequirementInterface $requirementRepo,
        private readonly CampaignEditGuard $editGuard,
        private readonly TransactionManagerInterface $transactionManager,
    ) {}

    /**
     * @return Collection<int, CampaignItemRequirement>
     */
    public function list(Campaign $campaign, int $userId): Collection
    {
        $this->editGuard->ensureOwned($campaign, $userId);

        return $this->requirementRepo->getByCampaignId($campaign->id);
    }

    public function find(Campaign $campaign, CampaignItemRequirement $requirement, int $userId): CampaignItemRequirement
    {
        $this->editGuard->ensureOwned($campaign, $userId);
        $this->ensureBelongsToCampaign($campaign, $requirement);

        return $requirement->loadMissing('itemCategory');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(Campaign $campaign, int $userId, array $data): CampaignItemRequirement
    {
        $this->editGuard->ensureEditableGoodsCampaign($campaign, $userId);

        $categoryId = (int) $data['item_category_id'];

        if ($this->requirementRepo->existsByCampaignAndCategory($campaign->id, $categoryId)) {
            throw ValidationException::withMessages([
                'item_category_id' => [trans('campaign.item_category_duplicate')],
            ]);
        }

        $category = $this->requirementRepo->findCategoryById($categoryId);
        if (! $category) {
            throw ValidationException::withMessages([
                'item_category_id' => [trans('campaign.item_category_not_found')],
            ]);
        }

        $payload = $this->buildRequirementPayload($campaign->id, $category, $data);

        return $this->transactionManager->run(fn (): CampaignItemRequirement => $this->requirementRepo->create($payload));
    }

    /**
     * @param  array<int, int|string>  $categoryIds
     * @return Collection<int, CampaignItemRequirement>
     */
    public function createBulk(Campaign $campaign, int $userId, array $categoryIds): Collection
    {
        $this->editGuard->ensureEditableGoodsCampaign($campaign, $userId);

        $normalizedIds = array_values(array_unique(array_map('intval', $categoryIds)));

        return $this->transactionManager->run(function () use ($campaign, $normalizedIds): Collection {
            $created = new Collection;

            foreach ($normalizedIds as $categoryId) {
                if ($this->requirementRepo->existsByCampaignAndCategory($campaign->id, $categoryId)) {
                    throw ValidationException::withMessages([
                        'item_category_ids' => [trans('campaign.item_category_duplicate')],
                    ]);
                }

                $category = $this->requirementRepo->findCategoryById($categoryId);
                if (! $category) {
                    throw ValidationException::withMessages([
                        'item_category_ids' => [trans('campaign.item_category_not_found')],
                    ]);
                }

                $created->push($this->requirementRepo->create(
                    $this->buildRequirementPayload($campaign->id, $category)
                ));
            }

            return $created;
        });
    }

    /**
     * @param  array<int, int|string>  $categoryIds
     * @return Collection<int, CampaignItemRequirement>
     */
    public function sync(Campaign $campaign, int $userId, array $categoryIds): Collection
    {
        $this->editGuard->ensureEditableGoodsCampaign($campaign, $userId);

        $normalizedIds = array_values(array_unique(array_map('intval', $categoryIds)));

        return $this->transactionManager->run(function () use ($campaign, $normalizedIds): Collection {
            $existing = $this->requirementRepo->getByCampaignId($campaign->id);
            $existingByCategory = $existing->keyBy('item_category_id');

            foreach ($existing as $requirement) {
                if (! in_array($requirement->item_category_id, $normalizedIds, true)) {
                    if ($requirement->collected_quantity > 0) {
                        throw ValidationException::withMessages([
                            'item_category_ids' => [trans('campaign.item_category_has_donations')],
                        ]);
                    }

                    $this->requirementRepo->delete($requirement);
                }
            }

            foreach ($normalizedIds as $categoryId) {
                if ($existingByCategory->has($categoryId)) {
                    continue;
                }

                $category = $this->requirementRepo->findCategoryById($categoryId);
                if (! $category) {
                    throw ValidationException::withMessages([
                        'item_category_ids' => [trans('campaign.item_category_not_found')],
                    ]);
                }

                $this->requirementRepo->create($this->buildRequirementPayload($campaign->id, $category));
            }

            return $this->requirementRepo->getByCampaignId($campaign->id);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Campaign $campaign, CampaignItemRequirement $requirement, int $userId, array $data): CampaignItemRequirement
    {
        $this->editGuard->ensureEditableGoodsCampaign($campaign, $userId);
        $this->ensureBelongsToCampaign($campaign, $requirement);

        unset($data['collected_quantity'], $data['campaign_id']);

        if (isset($data['target_quantity']) && (int) $data['target_quantity'] < $requirement->collected_quantity) {
            throw ValidationException::withMessages([
                'target_quantity' => trans('campaign.item_quantity_below_collected'),
            ]);
        }

        return $this->transactionManager->run(fn (): CampaignItemRequirement => $this->requirementRepo->update($requirement, $data));
    }

    public function delete(Campaign $campaign, CampaignItemRequirement $requirement, int $userId): void
    {
        $this->editGuard->ensureEditableGoodsCampaign($campaign, $userId);
        $this->ensureBelongsToCampaign($campaign, $requirement);

        $this->transactionManager->run(fn (): bool => $this->requirementRepo->delete($requirement));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function buildRequirementPayload(int $campaignId, ItemCategory $category, array $overrides = []): array
    {
        $defaultConditions = $category->allowed_conditions;
        if (! is_array($defaultConditions) || $defaultConditions === []) {
            $defaultConditions = [ItemCondition::New->value];
        }

        return [
            'campaign_id' => $campaignId,
            'item_category_id' => $category->id,
            'item_name' => $overrides['item_name'] ?? $category->name,
            'specification' => $overrides['specification'] ?? $category->description ?? $category->name,
            'accepted_conditions' => $overrides['accepted_conditions'] ?? $defaultConditions,
            'unit' => $overrides['unit'] ?? $category->default_unit ?? $category->unit ?? 'pcs',
            'target_quantity' => $overrides['target_quantity'] ?? null,
            'collected_quantity' => 0,
        ];
    }

    private function ensureBelongsToCampaign(Campaign $campaign, CampaignItemRequirement $requirement): void
    {
        if ($requirement->campaign_id !== $campaign->id) {
            throw new NotFoundHttpException(trans('campaign.item_not_found'));
        }
    }
}
