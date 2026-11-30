<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Socialite\Contracts\Factory as SocialiteFactory;
use Laravel\Socialite\Two\AbstractProvider;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    private function mockSocialiteUser(string $id, string $email, string $name, ?string $avatar = null): void
    {
        $socialiteUser = Mockery::mock(SocialiteUser::class);
        $socialiteUser->shouldReceive('getId')->andReturn($id);
        $socialiteUser->shouldReceive('getEmail')->andReturn($email);
        $socialiteUser->shouldReceive('getName')->andReturn($name);
        $socialiteUser->shouldReceive('getAvatar')->andReturn($avatar);

        $provider = Mockery::mock(AbstractProvider::class);
        $provider->shouldReceive('stateless')->andReturnSelf();
        $provider->shouldReceive('user')->andReturn($socialiteUser);

        $factory = Mockery::mock(SocialiteFactory::class);
        $factory->shouldReceive('driver')->with('google')->andReturn($provider);

        $this->app->instance(SocialiteFactory::class, $factory);
    }

    private function seedValidState(string $state = 'valid-google-state'): string
    {
        Cache::put('google_oauth_state:'.hash('sha256', $state), true, now()->addMinutes(5));

        return $state;
    }

    public function test_google_callback_creates_user_issues_expiring_token_and_avoids_duplicates(): void
    {
        $email = 'google-user@dondu.test';
        $googleId = 'google-uid-12345';
        $avatar = 'https://lh3.googleusercontent.com/a/default-avatar';

        $this->mockSocialiteUser($googleId, $email, 'Google Tester', $avatar);
        $state = $this->seedValidState('state-first-login');

        $response = $this->get('/api/auth/google/callback?state='.$state);
        $response->assertRedirect();

        $location = (string) $response->headers->get('Location');
        $parsedUrl = parse_url($location);
        parse_str($parsedUrl['query'] ?? '', $query);

        $this->assertArrayHasKey('token', $query);
        $this->assertArrayHasKey('user', $query);
        $this->assertArrayNotHasKey('error', $query);

        $userPayload = json_decode($query['user'], true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame($email, $userPayload['email']);
        $this->assertSame('Google Tester', $userPayload['name']);
        $this->assertSame('user', $userPayload['role']);
        $this->assertFalse($userPayload['is_fundraiser']);
        $this->assertSame('none', $userPayload['fundraiser_status']);
        $this->assertSame($avatar, $userPayload['avatar']);

        $accessToken = PersonalAccessToken::findToken($query['token']);
        $this->assertNotNull($accessToken);
        $this->assertNotNull($accessToken->expires_at);
        $this->assertTrue($accessToken->expires_at->greaterThan(now()->addDays(6)));

        // Re-login with the same Google email must not create a duplicate user
        $this->mockSocialiteUser($googleId, $email, 'Google Tester', $avatar);
        $secondState = $this->seedValidState('state-second-login');

        $secondResponse = $this->get('/api/auth/google/callback?state='.$secondState);
        $secondResponse->assertRedirect();

        $this->assertSame(1, User::where('email', $email)->count());
    }

    public function test_google_callback_links_to_an_existing_account_with_the_same_email(): void
    {
        $email = 'existing-google-email@dondu.test';
        $user = User::factory()->create(['email' => $email]);

        $this->mockSocialiteUser('google-existing-email-1', $email, 'Existing Email User');
        $state = $this->seedValidState('state-existing-email');

        $response = $this->get('/api/auth/google/callback?state='.$state);
        $response->assertRedirect();

        $this->assertSame(1, User::where('email', $email)->count());
        $this->assertSame('google-existing-email-1', $user->refresh()->google_id);
    }

    public function test_google_callback_rejects_a_google_id_and_email_account_conflict(): void
    {
        User::factory()->create([
            'email' => 'google-account@dondu.test',
            'google_id' => 'google-conflict-id',
        ]);
        User::factory()->create([
            'email' => 'different-account@dondu.test',
        ]);

        $this->mockSocialiteUser('google-conflict-id', 'different-account@dondu.test', 'Conflicting User');
        $state = $this->seedValidState('state-account-conflict');

        $response = $this->get('/api/auth/google/callback?state='.$state);
        $response->assertRedirect();

        $location = (string) $response->headers->get('Location');
        $this->assertStringContainsString('error=google_authentication_failed', $location);
        $this->assertSame(2, User::count());
    }

    public function test_google_callback_rejects_inactive_and_under_review_accounts(): void
    {
        $inactiveUser = User::factory()->create([
            'email' => 'inactive-google@dondu.test',
            'account_status' => AccountStatus::INACTIVE,
        ]);

        $this->mockSocialiteUser('google-inactive-1', $inactiveUser->email, 'Inactive User');
        $state = $this->seedValidState('state-inactive');

        $response = $this->get('/api/auth/google/callback?state='.$state);
        $response->assertRedirect();

        $location = (string) $response->headers->get('Location');
        $this->assertStringContainsString('error=account_inactive', $location);
        $this->assertStringNotContainsString('token=', $location);

        $underReviewUser = User::factory()->create([
            'email' => 'review-google@dondu.test',
            'account_status' => AccountStatus::UNDER_REVIEW,
        ]);

        $this->mockSocialiteUser('google-review-1', $underReviewUser->email, 'Review User');
        $reviewState = $this->seedValidState('state-under-review');

        $reviewResponse = $this->get('/api/auth/google/callback?state='.$reviewState);
        $reviewResponse->assertRedirect();

        $reviewLocation = (string) $reviewResponse->headers->get('Location');
        $this->assertStringContainsString('error=account_inactive', $reviewLocation);
        $this->assertStringNotContainsString('token=', $reviewLocation);
    }

    public function test_google_callback_redirects_with_error_on_invalid_state_or_provider_failure(): void
    {
        $this->app->instance(SocialiteFactory::class, Mockery::mock(SocialiteFactory::class));

        $invalidStateResponse = $this->get('/api/auth/google/callback?state=invalid-state');
        $invalidStateResponse->assertRedirect();
        $this->assertStringContainsString('error=google_authentication_failed', (string) $invalidStateResponse->headers->get('Location'));

        $provider = Mockery::mock(AbstractProvider::class);
        $provider->shouldReceive('stateless')->andReturnSelf();
        $provider->shouldReceive('user')->andThrow(new RuntimeException('OAuth provider error'));

        $factory = Mockery::mock(SocialiteFactory::class);
        $factory->shouldReceive('driver')->with('google')->andReturn($provider);
        $this->app->instance(SocialiteFactory::class, $factory);

        $state = $this->seedValidState('state-provider-fail');
        $failureResponse = $this->get('/api/auth/google/callback?state='.$state);
        $failureResponse->assertRedirect();
        $this->assertStringContainsString('error=google_authentication_failed', (string) $failureResponse->headers->get('Location'));
    }

    public function test_google_exchange_endpoint_returns_404(): void
    {
        $this->postJson('/api/auth/google/exchange', ['code' => 'legacy-code'])
            ->assertStatus(404)
            ->assertJsonPath('meta.code', 404)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonPath('data', null)
            ->assertJsonPath('success', false);
    }
}
