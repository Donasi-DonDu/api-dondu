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
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake('id_ID')->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '08'.fake()->numerify('##########'),
            'role' => 'user',
            'account_status' => AccountStatus::ACTIVE,
            'fundraiser_status' => FundraiserStatus::NONE,
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the user is an admin.
     */
    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'admin',
        ]);
    }

    /**
     * Indicate that the user is an approved fundraiser.
     */
    public function fundraiser(): static
    {
        return $this->state(fn (array $attributes) => [
            'fundraiser_status' => FundraiserStatus::APPROVED,
        ]);
    }

    /**
     * Indicate that the user's account is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'account_status' => AccountStatus::INACTIVE,
        ]);
    }

    /**
     * Indicate that the user's account is under review.
     */
    public function underReview(): static
    {
        return $this->state(fn (array $attributes) => [
            'account_status' => AccountStatus::UNDER_REVIEW,
        ]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
