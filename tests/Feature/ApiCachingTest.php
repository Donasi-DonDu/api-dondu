<?php

namespace Tests\Feature;

use App\Contracts\CacheManagerInterface;
use App\Models\Faq;
use App\Models\User;
use App\Repositories\Contracts\AdminDashboardInterface;
use App\Repositories\Contracts\MasterDataInterface;
use App\Services\AdminDashboardService;
use App\Services\CampaignService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Tests\TestCase;

class ApiCachingTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_master_data_is_cached_and_does_not_requery_repository(): void
    {
        $mockRepo = Mockery::mock(MasterDataInterface::class);
        $mockRepo->shouldReceive('getActiveMasterLocations')->once()->andReturn(new Collection);
        $mockRepo->shouldReceive('getCampaignCategories')->once()->andReturn(new Collection);
        $mockRepo->shouldReceive('getItemCategories')->once()->andReturn(new Collection);
        $this->app->instance(MasterDataInterface::class, $mockRepo);

        $this->getJson('/api/master-data')->assertStatus(200);
        $this->getJson('/api/master-data')->assertStatus(200);
    }

    public function test_public_faqs_cache_is_invalidated_when_admin_creates_faq(): void
    {
        Faq::factory()->create([
            'question' => 'Pertanyaan Awal Cache?',
            'answer' => 'Jawaban awal.',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $firstResponse = $this->getJson('/api/faqs')->assertStatus(200);
        $this->assertContains('Pertanyaan Awal Cache?', collect($firstResponse->json('data'))->pluck('question')->all());

        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $this->postJson('/api/admin/faqs', [
            'question' => 'Pertanyaan Baru Setelah Invalidation?',
            'answer' => 'Jawaban baru.',
            'sort_order' => 2,
            'is_active' => true,
        ])->assertStatus(201);

        $secondResponse = $this->getJson('/api/faqs')->assertStatus(200);
        $this->assertContains(
            'Pertanyaan Baru Setelah Invalidation?',
            collect($secondResponse->json('data'))->pluck('question')->all()
        );
    }

    public function test_admin_dashboard_is_cached_and_refreshes_after_invalidation(): void
    {
        $mockRepo = Mockery::mock(AdminDashboardInterface::class);
        $mockRepo->shouldReceive('getTotalUsers')->twice()->andReturn(10, 11);
        $mockRepo->shouldReceive('getVerifiedFundraisers')->twice()->andReturn(3, 4);
        $mockRepo->shouldReceive('getActiveCampaigns')->twice()->andReturn(5, 6);
        $mockRepo->shouldReceive('getTotalMoneyCollected')->twice()->andReturn(100000, 200000);
        $mockRepo->shouldReceive('getTotalItemsDonated')->twice()->andReturn(20, 25);
        $mockRepo->shouldReceive('getPendingCampaignVerifications')->twice()->andReturn(1, 0);
        $mockRepo->shouldReceive('getPendingFundraiserApplications')->twice()->andReturn(2, 1);
        $this->app->instance(AdminDashboardInterface::class, $mockRepo);

        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $this->getJson('/api/admin/dashboard')
            ->assertStatus(200)
            ->assertJsonPath('data.total_users', 10);

        // Second request must be served from cache (still 10, no second repo call yet).
        $this->getJson('/api/admin/dashboard')
            ->assertStatus(200)
            ->assertJsonPath('data.total_users', 10);

        // After invalidation, third request queries repository again and sees 11.
        app(CacheManagerInterface::class)->forget(AdminDashboardService::CACHE_KEY);

        $this->getJson('/api/admin/dashboard')
            ->assertStatus(200)
            ->assertJsonPath('data.total_users', 11);
    }

    public function test_versioned_cache_manager_invalidates_public_campaign_namespace(): void
    {
        $cacheManager = app(CacheManagerInterface::class);
        $calls = 0;

        $first = $cacheManager->rememberVersioned(
            CampaignService::PUBLIC_CACHE_NAMESPACE,
            'test-key',
            300,
            function () use (&$calls): string {
                $calls++;

                return 'value-1';
            }
        );

        $second = $cacheManager->rememberVersioned(
            CampaignService::PUBLIC_CACHE_NAMESPACE,
            'test-key',
            300,
            function () use (&$calls): string {
                $calls++;

                return 'value-2';
            }
        );

        $this->assertSame('value-1', $first);
        $this->assertSame('value-1', $second);
        $this->assertSame(1, $calls);

        $cacheManager->invalidateNamespace(CampaignService::PUBLIC_CACHE_NAMESPACE);

        $third = $cacheManager->rememberVersioned(
            CampaignService::PUBLIC_CACHE_NAMESPACE,
            'test-key',
            300,
            function () use (&$calls): string {
                $calls++;

                return 'value-3';
            }
        );

        $this->assertSame('value-3', $third);
        $this->assertSame(2, $calls);
    }
}
