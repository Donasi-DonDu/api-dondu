<?php

namespace Tests\Feature;

use App\Enums\ItemDonationStatus;
use App\Enums\MoneyDonationStatus;
use App\Models\ItemDonation;
use App\Models\MoneyDonation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DonationHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_history_includes_expired_donations_when_exclude_status_is_omitted(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $paid = MoneyDonation::factory()->create([
            'user_id' => $user->id,
            'payment_status' => MoneyDonationStatus::Paid->value,
        ]);

        $expired = MoneyDonation::factory()->create([
            'user_id' => $user->id,
            'payment_status' => MoneyDonationStatus::Expired->value,
            'paid_at' => null,
        ]);

        $response = $this->getJson('/api/donations/history');

        $response->assertOk()
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('meta.pagination.total', 2);

        $statuses = collect($response->json('data'))->pluck('status')->all();
        $this->assertContains($paid->payment_status, $statuses);
        $this->assertContains($expired->payment_status, $statuses);
    }

    public function test_history_excludes_expired_money_donations_and_keeps_other_donations_and_accurate_total(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        MoneyDonation::factory()->create([
            'user_id' => $user->id,
            'payment_status' => MoneyDonationStatus::Paid->value,
        ]);

        MoneyDonation::factory()->create([
            'user_id' => $user->id,
            'payment_status' => MoneyDonationStatus::Pending->value,
            'paid_at' => null,
        ]);

        $expired = MoneyDonation::factory()->create([
            'user_id' => $user->id,
            'payment_status' => MoneyDonationStatus::Expired->value,
            'paid_at' => null,
        ]);

        $item = ItemDonation::factory()->create([
            'user_id' => $user->id,
            'status' => ItemDonationStatus::Available->value,
        ]);

        $response = $this->getJson('/api/donations/history?exclude_status=expired');

        $response->assertOk()
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('meta.pagination.total', 3)
            ->assertJsonCount(3, 'data');

        $data = collect($response->json('data'));
        $this->assertFalse(
            $data->contains(fn (array $row): bool => $row['type'] === 'money' && $row['id'] === $expired->id)
        );
        $this->assertTrue(
            $data->contains(fn (array $row): bool => $row['type'] === 'item' && $row['id'] === $item->id)
        );
        $this->assertEqualsCanonicalizing(
            [
                MoneyDonationStatus::Paid->value,
                MoneyDonationStatus::Pending->value,
                ItemDonationStatus::Available->value,
            ],
            $data->pluck('status')->all()
        );
    }

    public function test_history_excludes_multiple_comma_separated_statuses(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $paid = MoneyDonation::factory()->create([
            'user_id' => $user->id,
            'payment_status' => MoneyDonationStatus::Paid->value,
        ]);

        MoneyDonation::factory()->create([
            'user_id' => $user->id,
            'payment_status' => MoneyDonationStatus::Expired->value,
            'paid_at' => null,
        ]);

        MoneyDonation::factory()->create([
            'user_id' => $user->id,
            'payment_status' => MoneyDonationStatus::Failed->value,
            'paid_at' => null,
        ]);

        $response = $this->getJson('/api/donations/history?exclude_status=expired,failed');

        $response->assertOk()
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('meta.pagination.total', 1)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $paid->id)
            ->assertJsonPath('data.0.status', MoneyDonationStatus::Paid->value);
    }

    public function test_history_returns_422_when_exclude_status_contains_invalid_value(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/donations/history?exclude_status=ngawur');

        $response->assertStatus(422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonStructure([
                'meta' => [
                    'errors' => ['exclude_status'],
                ],
            ]);
    }

    public function test_history_with_type_money_and_status_expired_still_returns_expired_money_donations(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        MoneyDonation::factory()->create([
            'user_id' => $user->id,
            'payment_status' => MoneyDonationStatus::Paid->value,
        ]);

        $expired = MoneyDonation::factory()->create([
            'user_id' => $user->id,
            'payment_status' => MoneyDonationStatus::Expired->value,
            'paid_at' => null,
        ]);

        $response = $this->getJson('/api/donations/history?type=money&status=expired');

        $response->assertOk()
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('meta.pagination.total', 1)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $expired->id)
            ->assertJsonPath('data.0.type', 'money')
            ->assertJsonPath('data.0.status', MoneyDonationStatus::Expired->value);
    }
}
