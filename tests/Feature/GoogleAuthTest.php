<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\GoogleAuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Socialite\Contracts\Factory as SocialiteFactory;
use Laravel\Socialite\Contracts\Provider as SocialiteProvider;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['cache.default' => 'array']);
        Cache::flush();
    }

    public function test_new_google_user_exchange_requires_registration_and_complete_registration_with_changed_name(): void
    {
        $email = fake()->unique()->safeEmail();
        $code = $this->seedExchangeCode([
            'google_id' => 'google-'.Str::random(10),
            'email' => $email,
            'name' => 'Nama Prefill Google',
        ]);

        $exchangeResponse = $this->postJson('/api/auth/google/exchange', [
            'code' => $code,
        ]);

        $exchangeResponse->assertStatus(200)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.requires_registration', true)
            ->assertJsonPath('data.email', $email)
            ->assertJsonPath('data.name', 'Nama Prefill Google')
            ->assertJsonStructure([
                'data' => ['requires_registration', 'registration_token', 'email', 'name'],
            ]);

        $this->assertDatabaseMissing('users', ['email' => $email]);

        $registrationToken = (string) $exchangeResponse->json('data.registration_token');
        $this->assertSame(64, strlen($registrationToken));

        $completeResponse = $this->postJson('/api/auth/google/complete-registration', [
            'registration_token' => $registrationToken,
            'name' => 'Nama Diubah Pengguna',
            'phone' => '081234567890',
        ]);

        $completeResponse->assertStatus(201)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.requires_registration', false)
            ->assertJsonPath('data.name', 'Nama Diubah Pengguna')
            ->assertJsonPath('data.email', $email)
            ->assertJsonPath('data.role', 'user')
            ->assertJsonStructure([
                'data' => ['id', 'name', 'email', 'role', 'requires_registration', 'token', 'refresh_token'],
            ]);

        $this->assertDatabaseHas('users', [
            'email' => $email,
            'name' => 'Nama Diubah Pengguna',
            'phone' => '081234567890',
            'role' => 'user',
            'avatar' => null,
        ]);

        $user = User::where('email', $email)->first();
        $this->assertNotNull($user);
        $this->assertNotNull($user->google_id);
        $this->assertNotNull($user->email_verified_at);
        $this->assertFalse(Hash::check('', $user->password));

        $this->postJson('/api/auth/google/complete-registration', [
            'registration_token' => $registrationToken,
            'name' => 'Nama Diubah Pengguna',
            'phone' => '081234567890',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['registration_token'], 'meta.errors');
    }

    public function test_google_registration_accepts_default_prefill_name(): void
    {
        $email = fake()->unique()->safeEmail();
        $code = $this->seedExchangeCode([
            'google_id' => 'google-'.Str::random(10),
            'email' => $email,
            'name' => 'Nama Default Google',
        ]);

        $exchangeResponse = $this->postJson('/api/auth/google/exchange', ['code' => $code]);
        $exchangeResponse->assertStatus(200);

        $this->postJson('/api/auth/google/complete-registration', [
            'registration_token' => (string) $exchangeResponse->json('data.registration_token'),
            'name' => (string) $exchangeResponse->json('data.name'),
            'phone' => '081298765432',
        ])
            ->assertStatus(201)
            ->assertJsonPath('data.name', 'Nama Default Google');

        $this->assertDatabaseHas('users', [
            'email' => $email,
            'name' => 'Nama Default Google',
        ]);
    }

    public function test_google_registration_token_expires_and_validates_input(): void
    {
        $this->postJson('/api/auth/google/complete-registration', [
            'registration_token' => '',
            'name' => 'A',
            'phone' => 'invalid phone!',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['registration_token', 'name', 'phone'], 'meta.errors');

        $this->postJson('/api/auth/google/complete-registration', [
            'registration_token' => 'unknown-token',
            'name' => 'Nama Valid',
            'phone' => '081234567890',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['registration_token'], 'meta.errors');

        $email = fake()->unique()->safeEmail();
        $code = $this->seedExchangeCode([
            'google_id' => 'google-'.Str::random(10),
            'email' => $email,
            'name' => 'Kedaluwarsa',
        ]);

        $registrationToken = (string) $this->postJson('/api/auth/google/exchange', ['code' => $code])
            ->assertStatus(200)
            ->json('data.registration_token');

        $this->travel(26)->minutes();

        $this->postJson('/api/auth/google/complete-registration', [
            'registration_token' => $registrationToken,
            'name' => 'Kedaluwarsa',
            'phone' => '081234567890',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['registration_token'], 'meta.errors');

        $this->assertDatabaseMissing('users', ['email' => $email]);
    }

    public function test_google_registration_rejects_already_registered_email(): void
    {
        $email = fake()->unique()->safeEmail();
        $code = $this->seedExchangeCode([
            'google_id' => 'google-'.Str::random(10),
            'email' => $email,
            'name' => 'Sudah Ada',
        ]);

        $registrationToken = (string) $this->postJson('/api/auth/google/exchange', ['code' => $code])
            ->assertStatus(200)
            ->json('data.registration_token');

        User::factory()->create(['email' => $email]);

        $this->postJson('/api/auth/google/complete-registration', [
            'registration_token' => $registrationToken,
            'name' => 'Sudah Ada',
            'phone' => '081234567890',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email'], 'meta.errors');
    }

    public function test_google_callback_requires_state_cookie_to_match_oauth_state(): void
    {
        $state = Str::random(40);
        Cache::put('google_oauth_state:'.$state, true, now()->addMinutes(5));

        try {
            app(GoogleAuthService::class)->buildCallbackRedirectQuery($state, Str::random(40));
            $this->fail('Expected OAuth state mismatch to be rejected.');
        } catch (HttpException $exception) {
            $this->assertSame(400, $exception->getStatusCode());
        }
    }

    public function test_existing_google_user_logs_in_and_links_google_id_by_email(): void
    {
        $email = fake()->unique()->safeEmail();
        $user = User::factory()->create([
            'email' => $email,
            'google_id' => null,
        ]);

        $googleId = 'google-'.Str::random(10);
        $code = $this->seedExchangeCode([
            'google_id' => $googleId,
            'email' => $email,
            'name' => $user->name,
        ]);

        $this->postJson('/api/auth/google/exchange', ['code' => $code])
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.email', $email)
            ->assertJsonPath('data.requires_registration', false)
            ->assertJsonStructure([
                'data' => ['token', 'refresh_token', 'expires_at', 'refresh_expires_at'],
            ]);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'google_id' => $googleId,
        ]);

        $existingGoogleUser = User::factory()->create([
            'google_id' => 'google-'.Str::random(10),
        ]);

        $codeByGoogleId = $this->seedExchangeCode([
            'google_id' => $existingGoogleUser->google_id,
            'email' => $existingGoogleUser->email,
            'name' => $existingGoogleUser->name,
        ]);

        $this->postJson('/api/auth/google/exchange', ['code' => $codeByGoogleId])
            ->assertStatus(200)
            ->assertJsonPath('data.id', $existingGoogleUser->id)
            ->assertJsonPath('data.requires_registration', false);
    }

    public function test_exchange_rejects_invalid_code(): void
    {
        $this->postJson('/api/auth/google/exchange', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['code'], 'meta.errors');

        $this->postJson('/api/auth/google/exchange', ['code' => 'invalid-code'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['code'], 'meta.errors');
    }

    public function test_google_callback_and_registration_saves_and_returns_google_avatar(): void
    {
        $email = fake()->unique()->safeEmail();
        $googleId = 'google-'.Str::random(10);
        $googleAvatar = 'https://lh3.googleusercontent.com/a/google-avatar-123';
        $state = Str::random(40);

        Cache::put('google_oauth_state:'.hash('sha256', $state), true, now()->addMinutes(5));

        $socialiteUser = (new SocialiteUser)->map([
            'id' => $googleId,
            'email' => $email,
            'name' => 'Google User',
            'avatar' => $googleAvatar,
        ]);

        $provider = Mockery::mock(SocialiteProvider::class);
        $provider->shouldReceive('stateless')->once()->andReturnSelf();
        $provider->shouldReceive('user')->once()->andReturn($socialiteUser);

        $socialite = Mockery::mock(SocialiteFactory::class);
        $socialite->shouldReceive('driver')->with('google')->once()->andReturn($provider);
        $this->app->instance(SocialiteFactory::class, $socialite);

        $callbackResponse = $this->withUnencryptedCookie(GoogleAuthService::STATE_COOKIE, $state)
            ->get('/api/auth/google/callback?state='.$state);

        $callbackResponse->assertStatus(302);
        $location = (string) $callbackResponse->headers->get('Location');
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        $this->assertNotEmpty($query['code'] ?? null);

        $exchangeResponse = $this->postJson('/api/auth/google/exchange', [
            'code' => $query['code'],
        ]);

        $exchangeResponse->assertStatus(200)
            ->assertJsonPath('data.requires_registration', true)
            ->assertJsonPath('data.avatar', $googleAvatar);

        $completeResponse = $this->postJson('/api/auth/google/complete-registration', [
            'registration_token' => (string) $exchangeResponse->json('data.registration_token'),
            'name' => 'Google User',
            'phone' => '081234567890',
        ]);

        $completeResponse->assertStatus(201)
            ->assertJsonPath('data.requires_registration', false)
            ->assertJsonPath('data.avatar', $googleAvatar);

        $this->assertDatabaseHas('users', [
            'email' => $email,
            'google_id' => $googleId,
            'avatar' => $googleAvatar,
        ]);
    }

    public function test_existing_google_user_does_not_overwrite_custom_avatar_on_relogin(): void
    {
        Storage::fake('public');

        $customAvatarPath = 'avatars/99/custom-avatar.jpg';
        $user = User::factory()->create([
            'google_id' => 'google-'.Str::random(10),
            'avatar' => $customAvatarPath,
        ]);

        $code = $this->seedExchangeCode([
            'google_id' => $user->google_id,
            'email' => $user->email,
            'name' => $user->name,
            'avatar' => 'https://lh3.googleusercontent.com/a/new-google-avatar',
        ]);

        $this->postJson('/api/auth/google/exchange', ['code' => $code])
            ->assertStatus(200)
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.avatar', Storage::disk('public')->url($customAvatarPath));

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'avatar' => $customAvatarPath,
        ]);
    }

    public function test_existing_google_user_with_null_avatar_gets_google_avatar_on_relogin(): void
    {
        $googleAvatar = 'https://lh3.googleusercontent.com/a/filled-avatar';
        $user = User::factory()->create([
            'google_id' => 'google-'.Str::random(10),
            'avatar' => null,
        ]);

        $code = $this->seedExchangeCode([
            'google_id' => $user->google_id,
            'email' => $user->email,
            'name' => $user->name,
            'avatar' => $googleAvatar,
        ]);

        $this->postJson('/api/auth/google/exchange', ['code' => $code])
            ->assertStatus(200)
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.avatar', $googleAvatar);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'avatar' => $googleAvatar,
        ]);
    }

    private function seedExchangeCode(array $payload): string
    {
        $code = Str::random(64);

        Cache::put(
            'google_oauth_code:'.hash('sha256', $code),
            $payload,
            now()->addSeconds(60)
        );

        return $code;
    }
}
