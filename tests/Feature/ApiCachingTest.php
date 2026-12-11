<?php

namespace Tests\Feature;

use App\Contracts\CacheManagerInterface;
use App\Enums\CampaignStatus;
use App\Enums\DonationType;
use App\Enums\FundraiserStatus;
use App\Enums\UsageReportType;
use App\Models\Campaign;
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

    public function test_forget_versioned_evicts_only_targeted_key_within_active_version(): void
    {
        $cacheManager = app(CacheManagerInterface::class);
        $detailACalls = 0;
        $detailBCalls = 0;

        $cacheManager->rememberVersioned(
            CampaignService::PUBLIC_CACHE_NAMESPACE,
            CampaignService::detailCacheKeySuffix(101),
            300,
            function () use (&$detailACalls): string {
                $detailACalls++;

                return 'campaign-101-v1';
            }
        );

        $cacheManager->rememberVersioned(
            CampaignService::PUBLIC_CACHE_NAMESPACE,
            CampaignService::detailCacheKeySuffix(202),
            300,
            function () use (&$detailBCalls): string {
                $detailBCalls++;

                return 'campaign-202-v1';
            }
        );

        $cacheManager->forgetVersioned(
            CampaignService::PUBLIC_CACHE_NAMESPACE,
            CampaignService::detailCacheKeySuffix(101)
        );

        $refreshedA = $cacheManager->rememberVersioned(
            CampaignService::PUBLIC_CACHE_NAMESPACE,
            CampaignService::detailCacheKeySuffix(101),
            300,
            function () use (&$detailACalls): string {
                $detailACalls++;

                return 'campaign-101-refreshed';
            }
        );

        $stillCachedB = $cacheManager->rememberVersioned(
            CampaignService::PUBLIC_CACHE_NAMESPACE,
            CampaignService::detailCacheKeySuffix(202),
            300,
            function () use (&$detailBCalls): string {
                $detailBCalls++;

                return 'campaign-202-refreshed';
            }
        );

        $this->assertSame('campaign-101-refreshed', $refreshedA);
        $this->assertSame('campaign-202-v1', $stillCachedB);
        $this->assertSame(2, $detailACalls);
        $this->assertSame(1, $detailBCalls);
    }

    public function test_public_campaign_detail_cache_is_invalidated_on_comment_and_usage_report_mutations(): void
    {
        $fundraiser = User::factory()->create([
            'fundraiser_status' => FundraiserStatus::APPROVED,
        ]);

        $campaign = Campaign::factory()->create([
            'user_id' => $fundraiser->id,
            'status' => CampaignStatus::ACTIVE,
            'donation_type' => DonationType::MONEY,
            'target_amount' => 1000000,
        ]);

        // Warm guest detail cache.
        $this->getJson("/api/campaigns/{$campaign->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.comments_count', 0);

        $donor = User::factory()->create();
        Sanctum::actingAs($donor);

        $commentResponse = $this->postJson("/api/campaigns/{$campaign->id}/comments", [
            'content' => 'Apakah penyaluran tahap pertama sudah dimulai?',
        ])->assertStatus(201);

        $commentId = (int) $commentResponse->json('data.id');

        // Guest request must immediately see the new comment.
        $this->app['auth']->forgetGuards();
        $this->getJson("/api/campaigns/{$campaign->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.comments_count', 1);

        // Deleting comment invalidates guest detail cache again.
        Sanctum::actingAs($donor);
        $this->deleteJson("/api/comments/{$commentId}")->assertStatus(200);

        $this->app['auth']->forgetGuards();
        $this->getJson("/api/campaigns/{$campaign->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.comments_count', 0);

        // Creating usage report invalidates guest detail cache.
        Sanctum::actingAs($fundraiser);
        $this->postJson("/api/fundraiser/campaigns/{$campaign->id}/usage-reports", [
            'report_type' => UsageReportType::MONEY->value,
            'title' => 'Pembelian Paket Sembako Tahap 1',
            'description' => 'Pembelian 100 paket sembako untuk warga terdampak.',
            'amount_used' => 250000,
        ])->assertStatus(201);

        $this->app['auth']->forgetGuards();
        $detailAfterReport = $this->getJson("/api/campaigns/{$campaign->id}")->assertStatus(200);
        $this->assertCount(1, $detailAfterReport->json('data.usage_reports'));
    }

    public function test_cached_public_campaign_excludes_sensitive_user_attributes(): void
    {
        $fundraiser = User::factory()->create([
            'fundraiser_status' => FundraiserStatus::APPROVED,
        ]);

        $campaign = Campaign::factory()->create([
            'user_id' => $fundraiser->id,
            'status' => CampaignStatus::ACTIVE,
        ]);

        $result = app(CampaignService::class)->findPublicById($campaign->id, null);
        $loadedUserAttributes = $result['campaign']->user->getAttributes();

        $this->assertArrayNotHasKey('password', $loadedUserAttributes);
        $this->assertArrayNotHasKey('remember_token', $loadedUserAttributes);
        $this->assertArrayNotHasKey('google_id', $loadedUserAttributes);
    }

    public function test_public_faq_search_is_case_insensitive_and_consistent_with_cache_key(): void
    {
        Faq::factory()->create([
            'question' => 'Bagaimana Cara Donasi Uang?',
            'answer' => 'Pilih metode pembayaran yang tersedia.',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $upperResponse = $this->getJson('/api/faqs?search=DONASI')->assertStatus(200);
        $lowerResponse = $this->getJson('/api/faqs?search=donasi')->assertStatus(200);

        $this->assertCount(1, $upperResponse->json('data'));
        $this->assertSame($upperResponse->json('data'), $lowerResponse->json('data'));
    }
}
