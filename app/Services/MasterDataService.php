<?php

namespace App\Services;

use App\Contracts\CacheManagerInterface;
use App\Repositories\Contracts\MasterDataInterface;

class MasterDataService
{
    public const CACHE_KEY = 'master_data:all';

    private const CACHE_TTL_SECONDS = 3600;

    public function __construct(
        private readonly MasterDataInterface $masterDataRepo,
        private readonly CacheManagerInterface $cacheManager,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function getMasterData(): array
    {
        return $this->cacheManager->remember(self::CACHE_KEY, self::CACHE_TTL_SECONDS, function (): array {
            return [
                'campaign_categories' => $this->masterDataRepo->getCampaignCategories(),
                'item_categories' => $this->masterDataRepo->getItemCategories(),
            ];
        });
    }
}
