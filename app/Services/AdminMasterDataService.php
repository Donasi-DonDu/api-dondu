<?php

namespace App\Services;

use App\Contracts\CacheManagerInterface;
use App\Models\CampaignCategory;
use App\Models\ItemCategory;
use App\Models\Location;
use App\Repositories\Contracts\AdminMasterDataInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class AdminMasterDataService
{
    public function __construct(
        private readonly AdminMasterDataInterface $masterDataRepo,
        private readonly AuditLogService $auditLogService,
        private readonly CacheManagerInterface $cacheManager,
    ) {}

    /** @return Collection<int, CampaignCategory> */
    public function getCampaignCategories(): Collection
    {
        return $this->masterDataRepo->getCampaignCategories();
    }

    /** @param array<string, mixed> $data */
    public function createCampaignCategory(array $data): CampaignCategory
    {
        $data['slug'] = ! empty($data['slug']) ? Str::slug($data['slug']) : Str::slug($data['name']);

        $created = $this->masterDataRepo->createCampaignCategory($data);
        $this->invalidateMasterDataCache();

        return $created;
    }

    /** @param array<string, mixed> $data */
    public function updateCampaignCategory(int $id, array $data): CampaignCategory
    {
        $category = $this->masterDataRepo->findCampaignCategory($id);

        if (! $category) {
            throw new NotFoundHttpException(trans('admin.category_not_found'));
        }

        if (isset($data['slug'])) {
            $data['slug'] = Str::slug($data['slug']);
        }

        $updated = $this->masterDataRepo->updateCampaignCategory($category, $data);
        $this->invalidateMasterDataCache();

        return $updated;
    }

    public function deleteCampaignCategory(int $id, int $adminId): void
    {
        $category = $this->masterDataRepo->findCampaignCategory($id);

        if (! $category) {
            throw new NotFoundHttpException(trans('admin.category_not_found'));
        }

        if ($this->masterDataRepo->isCampaignCategoryInUse($id)) {
            throw ValidationException::withMessages([
                'campaign_category' => [trans('admin.category_in_use')],
            ]);
        }

        $oldValues = ['name' => $category->name, 'slug' => $category->slug];
        $this->masterDataRepo->deleteCampaignCategory($category);

        $this->auditLogService->record($adminId, 'delete', CampaignCategory::class, $id, $oldValues);
        $this->invalidateMasterDataCache();
    }

    /** @return Collection<int, ItemCategory> */
    public function getItemCategories(): Collection
    {
        return $this->masterDataRepo->getItemCategories();
    }

    /** @param array<string, mixed> $data */
    public function createItemCategory(array $data): ItemCategory
    {
        $created = $this->masterDataRepo->createItemCategory($data);
        $this->invalidateMasterDataCache();

        return $created;
    }

    /** @param array<string, mixed> $data */
    public function updateItemCategory(int $id, array $data): ItemCategory
    {
        $category = $this->masterDataRepo->findItemCategory($id);

        if (! $category) {
            throw new NotFoundHttpException(trans('admin.category_not_found'));
        }

        $updated = $this->masterDataRepo->updateItemCategory($category, $data);
        $this->invalidateMasterDataCache();

        return $updated;
    }

    public function deleteItemCategory(int $id, int $adminId): void
    {
        $category = $this->masterDataRepo->findItemCategory($id);

        if (! $category) {
            throw new NotFoundHttpException(trans('admin.category_not_found'));
        }

        if ($this->masterDataRepo->isItemCategoryInUse($id)) {
            throw ValidationException::withMessages([
                'item_category' => [trans('admin.category_in_use')],
            ]);
        }

        $oldValues = ['name' => $category->name, 'type' => $category->type?->value ?? $category->type];
        $this->masterDataRepo->deleteItemCategory($category);

        $this->auditLogService->record($adminId, 'delete', ItemCategory::class, $id, $oldValues);
        $this->invalidateMasterDataCache();
    }

    /** @return Collection<int, Location> */
    public function getMasterLocations(): Collection
    {
        return $this->masterDataRepo->getMasterLocations();
    }

    /** @param array<string, mixed> $data */
    public function createMasterLocation(array $data): Location
    {
        $created = $this->masterDataRepo->createMasterLocation($data);
        $this->invalidateMasterDataCache();

        return $created;
    }

    /** @param array<string, mixed> $data */
    public function updateMasterLocation(int $id, array $data): Location
    {
        $location = $this->masterDataRepo->findMasterLocation($id);

        if (! $location) {
            throw new NotFoundHttpException(trans('admin.location_not_found'));
        }

        $updated = $this->masterDataRepo->updateMasterLocation($location, $data);
        $this->invalidateMasterDataCache();

        return $updated;
    }

    public function deleteMasterLocation(int $id, int $adminId): void
    {
        $location = $this->masterDataRepo->findMasterLocation($id);

        if (! $location) {
            throw new NotFoundHttpException(trans('admin.location_not_found'));
        }

        if ($this->masterDataRepo->isMasterLocationInUse($id)) {
            throw ValidationException::withMessages([
                'location' => [trans('admin.location_in_use')],
            ]);
        }

        $oldValues = ['name' => $location->name, 'city' => $location->city];
        $this->masterDataRepo->deleteMasterLocation($location);

        $this->auditLogService->record($adminId, 'delete', Location::class, $id, $oldValues);
        $this->invalidateMasterDataCache();
    }

    private function invalidateMasterDataCache(): void
    {
        $this->cacheManager->forget(MasterDataService::CACHE_KEY);
        $this->cacheManager->invalidateNamespace(CampaignService::PUBLIC_CACHE_NAMESPACE);
    }
}
