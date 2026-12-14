<?php

namespace App\Services;

use App\Contracts\CacheManagerInterface;
use App\Models\ItemCategory;
use App\Repositories\Contracts\MasterDataInterface;
use Illuminate\Support\Collection;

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

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<int, ItemCategory>
     */
    public function getPublicItemCategories(array $filters = []): Collection
    {
        /** @var Collection<int, ItemCategory> $categories */
        $categories = $this->getMasterData()['item_categories'];

        $filtered = $categories
            ->when(
                ! empty($filters['type']),
                static fn (Collection $items): Collection => $items->filter(
                    static fn (ItemCategory $cat): bool => ($cat->type?->value ?? $cat->type) === $filters['type']
                )
            )
            ->when(
                isset($filters['parent_id']),
                static fn (Collection $items): Collection => $items->filter(
                    static fn (ItemCategory $cat): bool => $cat->parent_id === (int) $filters['parent_id']
                )
            )
            ->when(
                ! empty($filters['only_roots']) || ! empty($filters['tree']),
                static fn (Collection $items): Collection => $items->filter(
                    static fn (ItemCategory $cat): bool => $cat->parent_id === null
                )
            )
            ->when(
                ! empty($filters['search']),
                static function (Collection $items) use ($filters): Collection {
                    $term = mb_strtolower(trim((string) $filters['search']));

                    return $items->filter(static function (ItemCategory $cat) use ($term): bool {
                        $haystack = mb_strtolower(implode(' ', array_filter([
                            $cat->name,
                            $cat->slug,
                            $cat->examples,
                            $cat->description,
                        ])));

                        return str_contains($haystack, $term);
                    });
                }
            );

        return $filtered->values();
    }
}
