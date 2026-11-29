<?php

namespace App\Services;

use App\Contracts\TransactionManagerInterface;
use App\Models\Campaign;
use App\Models\CampaignItemRequirement;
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

        return $requirement;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(Campaign $campaign, int $userId, array $data): CampaignItemRequirement
    {
        $this->editGuard->ensureEditableGoodsCampaign($campaign, $userId);

        return $this->transactionManager->run(fn (): CampaignItemRequirement => $this->requirementRepo->create([
            ...$data,
            'campaign_id' => $campaign->id,
            'collected_quantity' => 0,
        ]));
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

    private function ensureBelongsToCampaign(Campaign $campaign, CampaignItemRequirement $requirement): void
    {
        if ($requirement->campaign_id !== $campaign->id) {
            throw new NotFoundHttpException(trans('campaign.item_not_found'));
        }
    }
}
