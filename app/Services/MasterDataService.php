<?php

namespace App\Services;

use App\Repositories\Contracts\MasterDataInterface;

class MasterDataService
{
    public function __construct(private readonly MasterDataInterface $masterDataRepo) {}

    /**
     * @return array<string, mixed>
     */
    public function getMasterData(): array
    {
        $locations = $this->masterDataRepo->getActiveMasterLocations();

        $cities = $locations
            ->pluck('city')
            ->filter(fn (?string $city): bool => is_string($city) && trim($city) !== '')
            ->unique()
            ->values();

        return [
            'campaign_categories' => $this->masterDataRepo->getCampaignCategories(),
            'item_categories' => $this->masterDataRepo->getItemCategories(),
            'locations' => $locations,
            'cities' => $cities,
        ];
    }
}
