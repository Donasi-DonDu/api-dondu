<?php

namespace Database\Factories;

use App\Enums\AccountStatus;
use App\Enums\FundraiserStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password = null;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('Password123!'),
            'phone' => '08'.fake()->numerify('##########'),
            'role' => 'user',
            'fundraiser_status' => FundraiserStatus::NONE,
            'account_status' => AccountStatus::ACTIVE,
            'address' => fake()->address(),
            'remember_token' => Str::random(10),
        ];
    }

    public function verified(): static
    {
        return $this->state(fn (array $attributes): array => [
            'fundraiser_status' => FundraiserStatus::APPROVED,
        ]);
    }

    public function pendingVerification(): static
    {
        return $this->state(fn (array $attributes): array => [
            'fundraiser_status' => FundraiserStatus::PENDING_VERIFICATION,
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => 'admin',
        ]);
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes): array => [
            'email_verified_at' => null,
        ]);
    }
}
