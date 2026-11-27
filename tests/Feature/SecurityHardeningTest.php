<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\CampaignStatus;
use App\Enums\FundraiserStatus;
use App\Models\Campaign;
use App\Models\FundraiserApplication;
use App\Models\User;
use App\Repositories\Contracts\CampaignInterface;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Laravel\Socialite\Contracts\Factory as SocialiteFactory;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use DatabaseTransactions;

    public function test_public_campaigns_rejects_non_public_status_and_hides_sensitive_fields(): void
    {
        $owner = User::factory()->fundraiser()->create([
            'email' => 'secret-owner@dondu.test',
        ]);

        $activeCampaign = Campaign::factory()->active()->create([
            'user_id' => $owner->id,
            'admin_notes' => 'Catatan internal admin',
        ]);

        Campaign::factory()->create([
            'user_id' => $owner->id,
            'status' => CampaignStatus::DRAFT,
            'admin_notes' => 'Rahasia draft',
        ]);

        $this->getJson('/api/campaigns?status=draft')
            ->assertStatus(422)
            ->assertJsonPath('meta.code', 422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonPath('data', null)
            ->assertJsonPath('success', false)
            ->assertJsonValidationErrors(['status'], 'meta.errors');

        $this->getJson('/api/campaigns?status=pending_verifikasi')
            ->assertStatus(422)
            ->assertJsonPath('meta.code', 422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonPath('data', null)
            ->assertJsonPath('success', false)
            ->assertJsonValidationErrors(['status'], 'meta.errors');

        $listResponse = $this->getJson('/api/campaigns')
            ->assertStatus(200)
            ->assertJsonPath('meta.code', 200)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'meta' => ['code', 'status', 'message', 'pagination' => ['current_page', 'per_page', 'total', 'last_page']],
                'data',
                'success',
            ]);

        $this->assertIsArray($listResponse->json('data'));

        $repo = app(CampaignInterface::class);
        $publicResults = $repo->getPublic(['status' => 'draft'], 50);
        foreach ($publicResults->items() as $item) {
            $this->assertContains($item->status->value, ['active', 'completed']);
        }

        $detailResponse = $this->getJson("/api/campaigns/{$activeCampaign->id}")
            ->assertStatus(200)
            ->assertJsonPath('meta.code', 200)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('success', true);

        $detailData = $detailResponse->json('data');
        $this->assertArrayNotHasKey('admin_notes', $detailData);
        $this->assertArrayNotHasKey('reviewed_at', $detailData);
        $this->assertArrayNotHasKey('email', $detailData['user']);
    }

    public function test_google_callback_rejects_invalid_state_and_exchange_code_is_one_time(): void
    {
        $this->app->instance(SocialiteFactory::class, Mockery::mock(SocialiteFactory::class));

        $response = $this->get('/api/auth/google/callback?state=invalid-state');
        $response->assertRedirect();
        $location = (string) $response->headers->get('Location');
        $this->assertStringContainsString('error=', $location);
        $this->assertStringNotContainsString('token=', $location);

        $user = User::factory()->create([
            'account_status' => AccountStatus::ACTIVE,
        ]);

        $code = 'test-one-time-google-exchange-code';
        Cache::put('google_oauth_code:'.hash('sha256', $code), $user->id, now()->addSeconds(60));

        $this->postJson('/api/auth/google/exchange', ['code' => $code])
            ->assertStatus(200)
            ->assertJsonPath('meta.code', 200)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['meta' => ['code', 'status', 'message'], 'data' => ['id', 'name', 'email', 'role', 'is_fundraiser', 'token'], 'success']);

        $this->postJson('/api/auth/google/exchange', ['code' => $code])
            ->assertStatus(422)
            ->assertJsonPath('meta.code', 422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonPath('data', null)
            ->assertJsonPath('success', false)
            ->assertJsonValidationErrors(['code'], 'meta.errors');
    }

    public function test_unexpected_exception_does_not_leak_raw_message_to_client(): void
    {
        Log::spy();

        $mockRepo = $this->createMock(CampaignInterface::class);
        $mockRepo->method('getPublic')->willThrowException(
            new RuntimeException('SQLSTATE[42S02]: Base table or view not found: secret_table')
        );
        $this->app->instance(CampaignInterface::class, $mockRepo);

        $response = $this->getJson('/api/campaigns');

        $response->assertStatus(500)
            ->assertJsonPath('meta.code', 500)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonPath('data', null)
            ->assertJsonPath('success', false)
            ->assertJsonMissingPath('meta.errors');

        $message = (string) $response->json('meta.message');
        $this->assertSame(trans('campaign.list_failed'), $message);
        $this->assertStringNotContainsString('SQLSTATE', $message);
        $this->assertStringNotContainsString('secret_table', $message);
    }

    public function test_kyc_resources_mask_sensitive_numbers_and_omit_raw_document_url(): void
    {
        $user = User::factory()->create([
            'fundraiser_status' => FundraiserStatus::PENDING_VERIFICATION,
        ]);

        $application = FundraiserApplication::factory()->create([
            'user_id' => $user->id,
            'ktp_number' => '3578010101990001',
            'ktp_image_url' => 'https://private.example.com/kyc/secret-ktp.jpg',
            'bank_account_number' => '744784300534',
            'status' => FundraiserStatus::PENDING_VERIFICATION,
        ]);

        Sanctum::actingAs($user);
        $userResponse = $this->getJson('/api/fundraiser-verification/status')
            ->assertStatus(200)
            ->assertJsonPath('meta.code', 200)
            ->assertJsonPath('success', true);
        $userApp = $userResponse->json('data.application');

        $this->assertSame('************0001', $userApp['ktp_number']);
        $this->assertSame('********0534', $userApp['bank_account_number']);
        $this->assertTrue($userApp['has_ktp_document']);
        $this->assertArrayNotHasKey('ktp_image_url', $userApp);

        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);
        $adminResponse = $this->getJson("/api/admin/fundraiser-verifications/{$application->id}")
            ->assertStatus(200)
            ->assertJsonPath('meta.code', 200)
            ->assertJsonPath('success', true);
        $adminApp = $adminResponse->json('data');

        $this->assertSame('************0001', $adminApp['ktp_number']);
        $this->assertSame('********0534', $adminApp['bank_account_number']);
        $this->assertTrue($adminApp['has_ktp_document']);
        $this->assertArrayNotHasKey('ktp_image_url', $adminApp);
        $this->assertSame($user->email, $adminApp['user']['email']);
    }

    public function test_otp_is_never_written_to_logs_and_email_enumeration_is_prevented(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        Notification::fake();
        Log::spy();

        $existingUser = User::factory()->create([
            'email' => 'existing-security-test@dondu.test',
        ]);

        $registerExisting = $this->postJson('/api/register/send-otp', [
            'email' => $existingUser->email,
        ])->assertStatus(200)
            ->assertJsonPath('meta.code', 200)
            ->assertJsonPath('success', true);

        $registerNew = $this->postJson('/api/register/send-otp', [
            'email' => 'brand-new-security-test@dondu.test',
        ])->assertStatus(200)
            ->assertJsonPath('meta.code', 200)
            ->assertJsonPath('success', true);

        $this->assertSame($registerExisting->json('meta.message'), $registerNew->json('meta.message'));

        $forgotExisting = $this->postJson('/api/forgot-password', [
            'email' => $existingUser->email,
        ])->assertStatus(200);

        $forgotUnknown = $this->postJson('/api/forgot-password', [
            'email' => 'does-not-exist-security-test@dondu.test',
        ])->assertStatus(200);

        $this->assertSame($forgotExisting->json('meta.message'), $forgotUnknown->json('meta.message'));

        Log::shouldNotHaveReceived('debug');
    }

    public function test_pagination_per_page_is_validated_across_all_endpoints(): void
    {
        $this->getJson('/api/campaigns?per_page=999')
            ->assertStatus(422)
            ->assertJsonPath('meta.code', 422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonPath('data', null)
            ->assertJsonPath('success', false)
            ->assertJsonValidationErrors(['per_page'], 'meta.errors');

        $fundraiser = User::factory()->fundraiser()->create();
        Sanctum::actingAs($fundraiser);
        $this->getJson('/api/my-campaigns?per_page=999')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['per_page'], 'meta.errors');

        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);
        $this->getJson('/api/admin/campaigns?per_page=999')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['per_page'], 'meta.errors');

        $this->getJson('/api/admin/fundraiser-verifications?per_page=999')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['per_page'], 'meta.errors');
    }

    public function test_non_numeric_route_parameters_return_404_instead_of_500(): void
    {
        $fundraiser = User::factory()->fundraiser()->create();
        Sanctum::actingAs($fundraiser);

        $this->putJson('/api/comments/abc', ['comment' => 'Test comment'])
            ->assertStatus(404)
            ->assertJsonPath('meta.code', 404)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonPath('data', null)
            ->assertJsonPath('success', false)
            ->assertJsonMissingPath('meta.errors');

        $this->deleteJson('/api/comments/abc')
            ->assertStatus(404)
            ->assertJsonPath('meta.code', 404)
            ->assertJsonPath('success', false);

        $this->getJson('/api/my-campaigns/abc')
            ->assertStatus(404)
            ->assertJsonPath('meta.code', 404)
            ->assertJsonPath('success', false);

        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $this->getJson('/api/admin/campaigns/abc')
            ->assertStatus(404)
            ->assertJsonPath('meta.code', 404)
            ->assertJsonPath('success', false);

        $this->getJson('/api/admin/fundraiser-verifications/abc')
            ->assertStatus(404)
            ->assertJsonPath('meta.code', 404)
            ->assertJsonPath('success', false);
    }

    public function test_unauthenticated_and_forbidden_requests_use_standard_error_envelope(): void
    {
        $this->getJson('/api/profile')
            ->assertStatus(401)
            ->assertJsonPath('meta.code', 401)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonPath('data', null)
            ->assertJsonPath('success', false)
            ->assertJsonMissingPath('meta.errors');

        $regularUser = User::factory()->create();
        Sanctum::actingAs($regularUser);

        $this->getJson('/api/admin/dashboard')
            ->assertStatus(403)
            ->assertJsonPath('meta.code', 403)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonPath('data', null)
            ->assertJsonPath('success', false)
            ->assertJsonMissingPath('meta.errors');
    }
}
