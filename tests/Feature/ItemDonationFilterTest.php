<?php

namespace Tests\Feature;

use App\Enums\FundraiserStatus;
use App\Enums\ItemCategoryType;
use App\Enums\ItemCondition;
use App\Enums\ItemDonationStatus;
use App\Models\ItemCategory;
use App\Models\ItemDonation;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ItemDonationFilterTest extends TestCase
{
    use DatabaseTransactions;

    public function test_filters_endpoint_returns_marketplace_sidebar_metadata_with_counts(): void
    {
        $donor = User::factory()->create([
            'fundraiser_status' => FundraiserStatus::APPROVED,
        ]);

        $uniqueSuffix = fake()->unique()->lexify('????????');
        $slug = 'elektronik-'.$uniqueSuffix;
        $province = 'Provinsi Uji '.$uniqueSuffix;
        $city = 'Kota Uji '.$uniqueSuffix;

        $inactiveSlug = 'nonaktif-'.$uniqueSuffix;

        $category = ItemCategory::factory()->create([
            'name' => 'Elektronik '.$uniqueSuffix,
            'slug' => $slug,
            'type' => ItemCategoryType::GOODS->value,
            'default_unit' => 'pcs',
            'icon' => 'laptop',
            'sort_order' => 10,
            'is_active' => true,
        ]);

        ItemCategory::factory()->create([
            'name' => 'Kategori Nonaktif '.$uniqueSuffix,
            'slug' => $inactiveSlug,
            'type' => ItemCategoryType::GOODS->value,
            'sort_order' => 1,
            'is_active' => false,
        ]);

        ItemDonation::factory()->count(2)->create([
            'user_id' => $donor->id,
            'item_category_id' => $category->id,
            'condition' => ItemCondition::New->value,
            'status' => ItemDonationStatus::Available->value,
            'pickup_province' => $province,
            'pickup_city' => $city,
        ]);

        ItemDonation::factory()->create([
            'user_id' => $donor->id,
            'item_category_id' => $category->id,
            'condition' => ItemCondition::GoodUsed->value,
            'status' => ItemDonationStatus::Unavailable->value,
            'pickup_province' => $province,
            'pickup_city' => $city,
        ]);

        $response = $this->getJson('/api/item-donations/filters');

        $response->assertStatus(200)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonStructure([
                'data' => [
                    'categories' => [
                        '*' => [
                            'id',
                            'name',
                            'slug',
                            'icon',
                            'type',
                            'default_unit',
                            'allowed_conditions',
                            'available_items_count',
                        ],
                    ],
                    'conditions' => [
                        '*' => ['value', 'label', 'available_items_count'],
                    ],
                    'locations' => [
                        'provinces' => [
                            '*' => ['name', 'available_items_count'],
                        ],
                        'cities' => [
                            '*' => ['name', 'province', 'available_items_count'],
                        ],
                    ],
                    'posted_within_options',
                    'sort_options',
                    'radius_options_km',
                    'total_available_items',
                ],
            ]);

        $categories = collect($response->json('data.categories'));
        $matchedCategory = $categories->firstWhere('slug', $slug);

        $this->assertNotNull($matchedCategory);
        $this->assertSame(2, $matchedCategory['available_items_count']);
        $this->assertSame('laptop', $matchedCategory['icon']);
        $this->assertNull($categories->firstWhere('slug', $inactiveSlug));

        $provinces = collect($response->json('data.locations.provinces'));
        $matchedProvince = $provinces->firstWhere('name', $province);
        $this->assertNotNull($matchedProvince);
        $this->assertSame(2, $matchedProvince['available_items_count']);

        $cities = collect($response->json('data.locations.cities'));
        $matchedCity = $cities->firstWhere('name', $city);
        $this->assertNotNull($matchedCity);
        $this->assertSame($province, $matchedCity['province']);
        $this->assertSame(2, $matchedCity['available_items_count']);
    }

    public function test_can_filter_by_category_slug_multi_category_ids_and_category_type(): void
    {
        $donor = User::factory()->create([
            'fundraiser_status' => FundraiserStatus::APPROVED,
        ]);

        $suffix = fake()->unique()->lexify('????????');

        $clothesCategory = ItemCategory::factory()->create([
            'name' => 'Pakaian '.$suffix,
            'slug' => 'pakaian-'.$suffix,
            'type' => ItemCategoryType::GOODS->value,
        ]);

        $foodCategory = ItemCategory::factory()->create([
            'name' => 'Sembako '.$suffix,
            'slug' => 'sembako-'.$suffix,
            'type' => ItemCategoryType::FOOD->value,
        ]);

        $clothesItem = ItemDonation::factory()->create([
            'user_id' => $donor->id,
            'item_category_id' => $clothesCategory->id,
            'title' => 'Jaket Hangat '.$suffix,
            'status' => ItemDonationStatus::Available->value,
        ]);

        $foodItem = ItemDonation::factory()->create([
            'user_id' => $donor->id,
            'item_category_id' => $foodCategory->id,
            'title' => 'Beras 5kg '.$suffix,
            'status' => ItemDonationStatus::Available->value,
        ]);

        $this->getJson("/api/item-donations?category_slug={$clothesCategory->slug}")
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $clothesItem->id);

        $this->getJson("/api/item-donations?category_ids={$clothesCategory->id},{$foodCategory->id}")
            ->assertStatus(200)
            ->assertJsonCount(2, 'data');

        $this->getJson("/api/item-donations?category_ids={$clothesCategory->id},{$foodCategory->id}&category_type=food")
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $foodItem->id);

        $this->getJson("/api/item-donations?search=Pakaian+{$suffix}")
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $clothesItem->id);
    }

    public function test_can_filter_by_multiple_conditions_quantity_range_posted_within_and_sort(): void
    {
        $donor = User::factory()->create([
            'fundraiser_status' => FundraiserStatus::APPROVED,
        ]);

        $suffix = fake()->unique()->lexify('????????');
        $category = ItemCategory::factory()->create([
            'name' => 'Rumah Tangga '.$suffix,
            'slug' => 'rumah-tangga-'.$suffix,
            'type' => ItemCategoryType::GOODS->value,
        ]);

        $oldItem = ItemDonation::factory()->create([
            'user_id' => $donor->id,
            'item_category_id' => $category->id,
            'title' => 'Kompor Lama '.$suffix,
            'condition' => ItemCondition::GoodUsed->value,
            'quantity' => 2,
            'status' => ItemDonationStatus::Available->value,
            'created_at' => now()->subDays(12),
        ]);

        $recentSmallItem = ItemDonation::factory()->create([
            'user_id' => $donor->id,
            'item_category_id' => $category->id,
            'title' => 'Panci Baru '.$suffix,
            'condition' => ItemCondition::New->value,
            'quantity' => 5,
            'status' => ItemDonationStatus::Available->value,
            'created_at' => now()->subHours(6),
        ]);

        $recentLargeItem = ItemDonation::factory()->create([
            'user_id' => $donor->id,
            'item_category_id' => $category->id,
            'title' => 'Selimut Segel '.$suffix,
            'condition' => ItemCondition::Sealed->value,
            'quantity' => 15,
            'status' => ItemDonationStatus::Available->value,
            'created_at' => now()->subHours(2),
        ]);

        $this->getJson("/api/item-donations?category_slug={$category->slug}&conditions=new,sealed&min_quantity=4&max_quantity=10")
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $recentSmallItem->id);

        $this->getJson("/api/item-donations?category_slug={$category->slug}&posted_within=24h&sort=quantity_desc")
            ->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $recentLargeItem->id)
            ->assertJsonPath('data.1.id', $recentSmallItem->id);

        $this->getJson("/api/item-donations?category_slug={$category->slug}&sort=oldest")
            ->assertStatus(200)
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.id', $oldItem->id);

        $this->getJson("/api/item-donations?category_slug={$category->slug}&sort=quantity_asc")
            ->assertStatus(200)
            ->assertJsonPath('data.0.id', $oldItem->id)
            ->assertJsonPath('data.2.id', $recentLargeItem->id);
    }

    public function test_sort_nearest_and_radius_filtering_validates_coordinates(): void
    {

        $this->getJson('/api/item-donations?sort=nearest')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['lat', 'lng'], 'meta.errors');

        $this->getJson('/api/item-donations?lat=-7.98')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['lng'], 'meta.errors')
            ->assertJsonMissingValidationErrors(['lat'], 'meta.errors');

        $this->getJson('/api/item-donations?lng=112.63')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['lat'], 'meta.errors')
            ->assertJsonMissingValidationErrors(['lng'], 'meta.errors');

        $this->getJson('/api/item-donations?latitude=-7.98')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['lng'], 'meta.errors');

        $this->getJson('/api/item-donations?longitude=112.63')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['lat'], 'meta.errors');

        $this->getJson('/api/item-donations?radius_km=10')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['radius_km'], 'meta.errors');

        $this->getJson('/api/item-donations?sort=unknown&posted_within=99d&min_quantity=10&max_quantity=5')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['sort', 'posted_within', 'max_quantity'], 'meta.errors');

        $donor = User::factory()->create([
            'fundraiser_status' => FundraiserStatus::APPROVED,
        ]);

        $suffix = fake()->unique()->lexify('????????');
        $category = ItemCategory::factory()->create([
            'name' => 'Hobi '.$suffix,
            'slug' => 'hobi-'.$suffix,
            'type' => ItemCategoryType::GOODS->value,
        ]);

        $nearItem = ItemDonation::factory()->create([
            'user_id' => $donor->id,
            'item_category_id' => $category->id,
            'title' => 'Sepeda Dekat',
            'pickup_latitude' => -7.97,
            'pickup_longitude' => 112.63,
            'quantity' => 1,
            'status' => ItemDonationStatus::Available->value,
        ]);

        $fartherItem = ItemDonation::factory()->create([
            'user_id' => $donor->id,
            'item_category_id' => $category->id,
            'title' => 'Sepeda Agak Jauh',
            'pickup_latitude' => -7.88,
            'pickup_longitude' => 112.63,
            'quantity' => 8,
            'status' => ItemDonationStatus::Available->value,
        ]);

        $this->getJson("/api/item-donations?category_slug={$category->slug}&lat=-7.98&lng=112.63&radius_km=25&sort=nearest")
            ->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $nearItem->id)
            ->assertJsonPath('data.1.id', $fartherItem->id);

        $this->getJson("/api/item-donations?category_slug={$category->slug}&lat=-7.98&lng=112.63&radius_km=25&sort=quantity_desc")
            ->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $fartherItem->id)
            ->assertJsonPath('data.1.id', $nearItem->id);

        $boundaryItem = ItemDonation::factory()->create([
            'user_id' => $donor->id,
            'item_category_id' => $category->id,
            'title' => 'Sepeda Batas Radius',
            'pickup_latitude' => -7.9706,
            'pickup_longitude' => 112.63,
            'quantity' => 1,
            'status' => ItemDonationStatus::Available->value,
        ]);

        // Jarak asli sekitar 1.045 km: dibulatkan tampil 1.0 km, tetapi tetap di luar radius 1 km.
        $this->getJson("/api/item-donations?category_slug={$category->slug}&lat=-7.98&lng=112.63&radius_km=1&sort=nearest")
            ->assertStatus(200)
            ->assertJsonCount(0, 'data');

        $this->getJson("/api/item-donations?category_slug={$category->slug}&lat=-7.98&lng=112.63&radius_km=2&sort=nearest")
            ->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $boundaryItem->id)
            ->assertJsonPath('data.1.id', $nearItem->id);
    }
}
