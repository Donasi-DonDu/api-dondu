<?php

namespace App\Services;

use App\Contracts\TransactionManagerInterface;
use App\Models\Campaign;
use App\Models\Location;
use App\Repositories\Contracts\LocationInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class CampaignLocationService
{
    public function __construct(
        private readonly LocationInterface $locationRepo,
        private readonly CampaignEditGuard $editGuard,
        private readonly TransactionManagerInterface $transactionManager,
    ) {}

    /**
     * @return Collection<int, Location>
     */
    public function list(Campaign $campaign, int $userId): Collection
    {
        $this->editGuard->ensureOwned($campaign, $userId);

        return $this->locationRepo->getByCampaign($campaign);
    }

    public function find(Campaign $campaign, Location $location, int $userId): Location
    {
        $this->editGuard->ensureOwned($campaign, $userId);

        return $location;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function attachOrCreate(Campaign $campaign, int $userId, array $data): Location
    {
        $this->editGuard->ensureEditableGoodsCampaign($campaign, $userId);

        return $this->transactionManager->run(function () use ($campaign, $data): Location {
            if (! empty($data['location_id'])) {
                $location = $this->locationRepo->findActiveMasterById((int) $data['location_id']);

                if (! $location) {
                    throw ValidationException::withMessages([
                        'location_id' => trans('campaign.location_master_invalid'),
                    ]);
                }
            } else {
                $location = $this->locationRepo->create([
                    ...array_diff_key($data, array_flip(['location_id', 'campaign_id'])),
                    'campaign_id' => $campaign->id,
                    'is_active' => true,
                ]);
            }

            $this->locationRepo->attachToCampaign($campaign, $location->id);

            return $location;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Campaign $campaign, Location $location, int $userId, array $data): Location
    {
        $this->editGuard->ensureEditableGoodsCampaign($campaign, $userId);
        $this->ensureCustomLocationOwnedByCampaign($campaign, $location);

        $payload = array_diff_key($data, array_flip(['location_id', 'campaign_id', 'is_active']));

        return $this->transactionManager->run(fn (): Location => $this->locationRepo->update($location, $payload));
    }

    public function delete(Campaign $campaign, Location $location, int $userId): void
    {
        $this->editGuard->ensureEditableGoodsCampaign($campaign, $userId);

        $this->transactionManager->run(function () use ($campaign, $location): void {
            $this->locationRepo->detachFromCampaign($campaign, $location->id);

            if ($location->campaign_id === $campaign->id) {
                $this->locationRepo->delete($location);
            }
        });
    }

    private function ensureCustomLocationOwnedByCampaign(Campaign $campaign, Location $location): void
    {
        if ($location->campaign_id === null) {
            throw new AccessDeniedHttpException(trans('campaign.location_master_readonly'));
        }

        if ($location->campaign_id !== $campaign->id) {
            throw new NotFoundHttpException(trans('campaign.location_not_found'));
        }
    }
}
