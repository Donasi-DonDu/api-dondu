<?php

namespace Tests\Feature;

use App\Enums\ItemCategoryType;
use App\Enums\ItemCondition;
use App\Models\ItemCategory;
use App\Models\ItemDonation;
use App\Models\User;
use App\Services\MasterDataService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ItemCategoryManagementTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_non_admin_cannot_access_admin_item_categories(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/admin/item-categories')->assertStatus(403);
        $this->postJson('/api/admin/item-categories', [
            'name' => 'Elektronik',
            'type' => ItemCategoryType::GOODS->value,
            'unit' => 'pcs',
        ])->assertStatus(403);
    }

    public function test_admin_can_create_view_and_update_item_category_with_full_metadata(): void
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $suffix = fake()->unique()->lexify('????????');

        $parentResponse = $this->postJson('/api/admin/item-categories', [
            'name' => 'Rumah Tangga '.$suffix,
            'description' => 'Kebutuhan rumah tangga dan perabotan.',
            'examples' => 'meja, kursi, peralatan masak',
            'type' => ItemCategoryType::GOODS->value,
            'default_unit' => 'unit',
            'min_quantity' => 1,
            'guidelines' => ['Bersih dan masih berfungsi baik.'],
            'allowed_conditions' => [ItemCondition::New->value, ItemCondition::GoodUsed->value],
            'requires_expiry' => false,
            'min_expiry_days' => 30,
            'requires_medicine_type' => false,
            'icon' => 'home',
            'sort_order' => 10,
            'is_active' => true,
        ]);

        $parentResponse->assertStatus(201)
            ->assertJsonPath('data.name', 'Rumah Tangga '.$suffix)
            ->assertJsonPath('data.default_unit', 'unit')
            ->assertJsonPath('data.unit', 'unit')
            ->assertJsonPath('data.min_quantity', 1)
            ->assertJsonPath('data.requires_expiry', false)
            ->assertJsonPath('data.min_expiry_days', 0)
            ->assertJsonPath('data.sort_order', 10)
            ->assertJsonPath('data.is_active', true);

        $parentId = (int) $parentResponse->json('data.id');

        $childResponse = $this->postJson('/api/admin/item-categories', [
            'parent_id' => $parentId,
            'name' => 'Mebel '.$suffix,
            'type' => ItemCategoryType::GOODS->value,
            'unit' => 'pcs',
            'allowed_conditions' => [ItemCondition::GoodUsed->value],
            'sort_order' => 1,
        ]);

        $childResponse->assertStatus(201)
            ->assertJsonPath('data.parent_id', $parentId)
            ->assertJsonPath('data.parent.id', $parentId)
            ->assertJsonPath('data.default_unit', 'pcs');

        $childId = (int) $childResponse->json('data.id');

        $this->getJson("/api/admin/item-categories/{$parentId}")
            ->assertStatus(200)
            ->assertJsonPath('data.id', $parentId)
            ->assertJsonPath('data.children.0.id', $childId);

        // Reject circular parent assignment (parent cannot become child of its own child)
        $this->putJson("/api/admin/item-categories/{$parentId}", [
            'parent_id' => $childId,
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['parent_id']);

        // Reject medicine category allowing good_used
        $this->putJson("/api/admin/item-categories/{$childId}", [
            'requires_medicine_type' => true,
            'allowed_conditions' => [ItemCondition::New->value, ItemCondition::GoodUsed->value],
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['allowed_conditions']);

        // Valid update with expiry & medicine rules
        $this->putJson("/api/admin/item-categories/{$childId}", [
            'requires_expiry' => true,
            'min_expiry_days' => 90,
            'requires_medicine_type' => true,
            'allowed_conditions' => [ItemCondition::New->value, ItemCondition::Sealed->value],
        ])
            ->assertStatus(200)
            ->assertJsonPath('data.requires_expiry', true)
            ->assertJsonPath('data.min_expiry_days', 90)
            ->assertJsonPath('data.requires_medicine_type', true);
    }

    public function test_admin_mutations_invalidate_master_data_cache_and_hide_inactive_categories_from_public(): void
    {
        $admin = User::factory()->admin()->create();
        $suffix = fake()->unique()->lexify('????????');

        // Warm master data cache
        $this->getJson('/api/master-data')->assertStatus(200);
        $this->assertTrue(Cache::has(MasterDataService::CACHE_KEY));

        Sanctum::actingAs($admin);

        $created = $this->postJson('/api/admin/item-categories', [
            'name' => 'Elektronik '.$suffix,
            'slug' => 'elektronik-'.$suffix,
            'type' => ItemCategoryType::GOODS->value,
            'default_unit' => 'unit',
            'min_quantity' => 1,
            'allowed_conditions' => [ItemCondition::New->value, ItemCondition::GoodUsed->value],
            'icon' => 'laptop',
            'sort_order' => 1,
            'is_active' => true,
        ])->assertStatus(201);

        $categoryId = (int) $created->json('data.id');
        $this->assertFalse(Cache::has(MasterDataService::CACHE_KEY));

        // Public endpoints immediately reflect the new active category
        $masterResponse = $this->getJson('/api/master-data')->assertStatus(200);
        $this->assertContains(
            'elektronik-'.$suffix,
            collect($masterResponse->json('data.item_categories'))->pluck('slug')->all()
        );

        $publicCategories = $this->getJson("/api/item-categories?search={$suffix}")->assertStatus(200);
        $this->assertCount(1, $publicCategories->json('data'));
        $this->assertSame('elektronik-'.$suffix, $publicCategories->json('data.0.slug'));

        // Deactivate category -> cache invalidated -> hidden from public, still visible to admin
        $this->putJson("/api/admin/item-categories/{$categoryId}", [
            'is_active' => false,
        ])->assertStatus(200);

        $this->assertFalse(Cache::has(MasterDataService::CACHE_KEY));

        $publicAfterDeactivate = $this->getJson("/api/item-categories?search={$suffix}")->assertStatus(200);
        $this->assertCount(0, $publicAfterDeactivate->json('data'));

        $adminList = $this->getJson('/api/admin/item-categories')->assertStatus(200);
        $this->assertContains(
            $categoryId,
            collect($adminList->json('data'))->pluck('id')->all()
        );
    }

    public function test_public_item_categories_supports_tree_type_and_root_filters(): void
    {
        $suffix = fake()->unique()->lexify('????????');

        $rootGoods = ItemCategory::factory()->create([
            'name' => 'Perabot '.$suffix,
            'slug' => 'perabot-'.$suffix,
            'type' => ItemCategoryType::GOODS->value,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $activeChild = ItemCategory::factory()->create([
            'parent_id' => $rootGoods->id,
            'name' => 'Kursi '.$suffix,
            'slug' => 'kursi-'.$suffix,
            'type' => ItemCategoryType::GOODS->value,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        ItemCategory::factory()->create([
            'parent_id' => $rootGoods->id,
            'name' => 'Kursi Nonaktif '.$suffix,
            'slug' => 'kursi-nonaktif-'.$suffix,
            'type' => ItemCategoryType::GOODS->value,
            'sort_order' => 2,
            'is_active' => false,
        ]);

        $foodRoot = ItemCategory::factory()->create([
            'name' => 'Pangan '.$suffix,
            'slug' => 'pangan-'.$suffix,
            'type' => ItemCategoryType::FOOD->value,
            'sort_order' => 2,
            'is_active' => true,
        ]);

        $treeResponse = $this->getJson("/api/item-categories?tree=1&search={$suffix}")
            ->assertStatus(200);

        $roots = collect($treeResponse->json('data'));
        $matchedRoot = $roots->firstWhere('id', $rootGoods->id);

        $this->assertNotNull($matchedRoot);
        $this->assertCount(1, $matchedRoot['children']);
        $this->assertSame($activeChild->id, $matchedRoot['children'][0]['id']);

        $foodResponse = $this->getJson("/api/item-categories?type=food&search={$suffix}")
            ->assertStatus(200);

        $this->assertSame([$foodRoot->id], collect($foodResponse->json('data'))->pluck('id')->all());
    }

    public function test_admin_cannot_delete_category_in_use_or_with_children_but_can_delete_unused_category(): void
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $usedCategory = ItemCategory::factory()->create();
        $donation = ItemDonation::factory()->create([
            'item_category_id' => $usedCategory->id,
        ]);

        // Blocked while referenced by an active donation
        $this->deleteJson("/api/admin/item-categories/{$usedCategory->id}")
            ->assertStatus(422)
            ->assertJsonValidationErrors(['item_category']);

        // Still blocked if donation is soft-deleted (FK restrictOnDelete protection)
        $donation->delete();
        $this->deleteJson("/api/admin/item-categories/{$usedCategory->id}")
            ->assertStatus(422)
            ->assertJsonValidationErrors(['item_category']);

        // Blocked while having active child subcategories
        $parentCategory = ItemCategory::factory()->create();
        $childCategory = ItemCategory::factory()->create([
            'parent_id' => $parentCategory->id,
        ]);

        $this->deleteJson("/api/admin/item-categories/{$parentCategory->id}")
            ->assertStatus(422)
            ->assertJsonValidationErrors(['item_category']);

        // Deleting unused child succeeds, then deleting parent succeeds
        $this->deleteJson("/api/admin/item-categories/{$childCategory->id}")
            ->assertStatus(200);

        $this->assertSoftDeleted('item_categories', ['id' => $childCategory->id]);

        $this->deleteJson("/api/admin/item-categories/{$parentCategory->id}")
            ->assertStatus(200);

        $this->assertSoftDeleted('item_categories', ['id' => $parentCategory->id]);
    }
}
