<?php

namespace App\Services;

use App\Contracts\CacheManagerInterface;
use App\Contracts\TransactionManagerInterface;
use App\Enums\ItemCondition;
use App\Models\CampaignCategory;
use App\Models\ItemCategory;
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
        private readonly TransactionManagerInterface $transactionManager,
    ) {}

    /** @return Collection<int, CampaignCategory> */
    public function getCampaignCategories(): Collection
    {
        return $this->masterDataRepo->getCampaignCategories();
    }

    /** @param array<string, mixed> $data */
    public function createCampaignCategory(array $data): CampaignCategory
    {
        $data['slug'] = ! empty($data['slug']) ? Str::slug((string) $data['slug']) : Str::slug((string) $data['name']);

        $created = $this->transactionManager->run(
            fn (): CampaignCategory => $this->masterDataRepo->createCampaignCategory($data)
        );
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
            $data['slug'] = Str::slug((string) $data['slug']);
        }

        $updated = $this->transactionManager->run(
            fn (): CampaignCategory => $this->masterDataRepo->updateCampaignCategory($category, $data)
        );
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

        $this->transactionManager->run(function () use ($category, $adminId, $id, $oldValues): void {
            $this->masterDataRepo->deleteCampaignCategory($category);
            $this->auditLogService->record($adminId, 'delete', CampaignCategory::class, $id, $oldValues);
        });

        $this->invalidateMasterDataCache();
    }

    /** @return Collection<int, ItemCategory> */
    public function getItemCategories(): Collection
    {
        return $this->masterDataRepo->getItemCategories();
    }

    public function findItemCategory(int $id): ItemCategory
    {
        $category = $this->masterDataRepo->findItemCategory($id);

        if (! $category) {
            throw new NotFoundHttpException(trans('admin.category_not_found'));
        }

        return $category;
    }

    /** @param array<string, mixed> $data */
    public function createItemCategory(array $data): ItemCategory
    {
        $payload = $this->prepareCreateItemCategoryPayload($data);

        $created = $this->transactionManager->run(
            fn (): ItemCategory => $this->masterDataRepo->createItemCategory($payload)
        );
        $this->invalidateMasterDataCache();

        return $created;
    }

    /** @param array<string, mixed> $data */
    public function updateItemCategory(int $id, array $data): ItemCategory
    {
        $category = $this->findItemCategory($id);
        $payload = $this->prepareUpdateItemCategoryPayload($category, $data);

        $updated = $this->transactionManager->run(
            fn (): ItemCategory => $this->masterDataRepo->updateItemCategory($category, $payload)
        );
        $this->invalidateMasterDataCache();

        return $updated;
    }

    public function deleteItemCategory(int $id, int $adminId): void
    {
        $category = $this->findItemCategory($id);

        if ($this->masterDataRepo->isItemCategoryInUse($id)) {
            throw ValidationException::withMessages([
                'item_category' => [trans('admin.category_in_use')],
            ]);
        }

        if ($this->masterDataRepo->hasChildItemCategories($id)) {
            throw ValidationException::withMessages([
                'item_category' => [trans('admin.category_has_children')],
            ]);
        }

        $oldValues = [
            'name' => $category->name,
            'slug' => $category->slug,
            'type' => $category->type?->value ?? $category->type,
        ];

        $this->transactionManager->run(function () use ($category, $adminId, $id, $oldValues): void {
            $this->masterDataRepo->deleteItemCategory($category);
            $this->auditLogService->record($adminId, 'delete', ItemCategory::class, $id, $oldValues);
        });

        $this->invalidateMasterDataCache();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function prepareCreateItemCategoryPayload(array $data): array
    {
        $defaultUnit = (string) ($data['default_unit'] ?? $data['unit'] ?? 'pcs');
        $unit = (string) ($data['unit'] ?? $defaultUnit);

        $requiresExpiry = (bool) ($data['requires_expiry'] ?? false);
        $minExpiryDays = $requiresExpiry ? (int) ($data['min_expiry_days'] ?? 0) : 0;
        $requiresMedicineType = (bool) ($data['requires_medicine_type'] ?? false);
        $allowedConditions = $this->normalizeStringList($data['allowed_conditions'] ?? null);

        $this->assertMedicineRuleConsistency($requiresMedicineType, $allowedConditions);

        if (isset($data['parent_id'])) {
            $this->assertValidParentCategory((int) $data['parent_id']);
        }

        $baseSlug = ! empty($data['slug']) ? (string) $data['slug'] : (string) $data['name'];

        return [
            'parent_id' => $data['parent_id'] ?? null,
            'name' => (string) $data['name'],
            'slug' => $this->resolveUniqueItemCategorySlug($baseSlug),
            'description' => $data['description'] ?? null,
            'examples' => $data['examples'] ?? null,
            'type' => $data['type'],
            'unit' => $unit,
            'default_unit' => $defaultUnit,
            'min_quantity' => (int) ($data['min_quantity'] ?? 1),
            'guidelines' => $this->normalizeStringList($data['guidelines'] ?? null),
            'allowed_conditions' => $allowedConditions,
            'requires_expiry' => $requiresExpiry,
            'min_expiry_days' => $minExpiryDays,
            'requires_medicine_type' => $requiresMedicineType,
            'icon' => $data['icon'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function prepareUpdateItemCategoryPayload(ItemCategory $category, array $data): array
    {
        if (array_key_exists('parent_id', $data) && $data['parent_id'] !== null) {
            $this->assertValidParentCategory((int) $data['parent_id'], $category->id);
        }

        $payload = $data;

        if (array_key_exists('slug', $data)) {
            if (! empty($data['slug'])) {
                $payload['slug'] = $this->resolveUniqueItemCategorySlug((string) $data['slug'], $category->id);
            } else {
                unset($payload['slug']);
            }
        }

        if (array_key_exists('default_unit', $data) && ! array_key_exists('unit', $data)) {
            $payload['unit'] = $data['default_unit'];
        } elseif (array_key_exists('unit', $data) && ! array_key_exists('default_unit', $data)) {
            $payload['default_unit'] = $data['unit'];
        }

        if (array_key_exists('guidelines', $data)) {
            $payload['guidelines'] = $this->normalizeStringList($data['guidelines']);
        }

        if (array_key_exists('allowed_conditions', $data)) {
            $payload['allowed_conditions'] = $this->normalizeStringList($data['allowed_conditions']);
        }

        $effectiveRequiresExpiry = array_key_exists('requires_expiry', $data)
            ? (bool) $data['requires_expiry']
            : (bool) $category->requires_expiry;

        if (! $effectiveRequiresExpiry) {
            $payload['min_expiry_days'] = 0;
        }

        $effectiveRequiresMedicineType = array_key_exists('requires_medicine_type', $data)
            ? (bool) $data['requires_medicine_type']
            : (bool) $category->requires_medicine_type;

        $effectiveAllowedConditions = array_key_exists('allowed_conditions', $payload)
            ? $payload['allowed_conditions']
            : ($category->allowed_conditions ?? []);

        $this->assertMedicineRuleConsistency($effectiveRequiresMedicineType, $effectiveAllowedConditions);

        return $payload;
    }

    /**
     * @param  list<string>|null  $allowedConditions
     */
    private function assertMedicineRuleConsistency(bool $requiresMedicineType, ?array $allowedConditions): void
    {
        if (! $requiresMedicineType || empty($allowedConditions)) {
            return;
        }

        if (in_array(ItemCondition::GoodUsed->value, $allowedConditions, true)) {
            throw ValidationException::withMessages([
                'allowed_conditions' => [trans('admin.category_medicine_condition_invalid')],
            ]);
        }
    }

    private function assertValidParentCategory(int $parentId, ?int $currentId = null): void
    {
        if ($currentId !== null && $parentId === $currentId) {
            throw ValidationException::withMessages([
                'parent_id' => [trans('admin.category_invalid_parent')],
            ]);
        }

        $visited = $currentId !== null ? [$currentId] : [];
        $cursorId = $parentId;

        while ($cursorId !== null) {
            if (in_array($cursorId, $visited, true)) {
                throw ValidationException::withMessages([
                    'parent_id' => [trans('admin.category_invalid_parent')],
                ]);
            }

            $parent = $this->masterDataRepo->findItemCategory($cursorId);

            if (! $parent) {
                throw ValidationException::withMessages([
                    'parent_id' => [trans('admin.category_invalid_parent')],
                ]);
            }

            $visited[] = $cursorId;
            $cursorId = $parent->parent_id;
        }
    }

    private function resolveUniqueItemCategorySlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source);
        $base = $base !== '' ? $base : 'item-category';
        $candidate = $base;
        $counter = 2;

        while ($this->masterDataRepo->itemCategorySlugExists($candidate, $ignoreId)) {
            $candidate = "{$base}-{$counter}";
            $counter++;
        }

        return $candidate;
    }

    /**
     * @param  array<int, mixed>|null  $values
     * @return list<string>
     */
    private function normalizeStringList(?array $values): array
    {
        if ($values === null) {
            return [];
        }

        return array_values(array_unique(array_filter(
            array_map(static fn (mixed $item): string => trim((string) $item), $values),
            static fn (string $item): bool => $item !== ''
        )));
    }

    private function invalidateMasterDataCache(): void
    {
        $this->cacheManager->forget(MasterDataService::CACHE_KEY);
        $this->cacheManager->invalidateNamespace(CampaignService::PUBLIC_CACHE_NAMESPACE);
    }
}
