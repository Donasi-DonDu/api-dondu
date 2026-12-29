<?php

namespace Tests\Feature;

use App\Enums\MoneyDonationStatus;
use App\Models\Campaign;
use App\Models\MoneyDonation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpirePendingMoneyDonationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_pending_donation_past_expired_at_is_expired_and_kept_in_database(): void
    {
        $donation = MoneyDonation::factory()->create([
            'payment_status' => MoneyDonationStatus::Pending->value,
            'expired_at' => now()->subMinute(),
        ]);

        $this->artisan('donations:expire-pending')
            ->expectsOutput('Expired 1 pending money donation(s).')
            ->assertSuccessful();

        $this->assertSame(MoneyDonationStatus::Expired->value, $donation->fresh()->payment_status);
        $this->assertDatabaseHas('money_donations', [
            'id' => $donation->id,
            'payment_status' => MoneyDonationStatus::Expired->value,
        ]);
    }

    public function test_pending_donation_with_future_expired_at_stays_pending(): void
    {
        $donation = MoneyDonation::factory()->create([
            'payment_status' => MoneyDonationStatus::Pending->value,
            'expired_at' => now()->addMinute(),
        ]);

        $this->artisan('donations:expire-pending')
            ->expectsOutput('Expired 0 pending money donation(s).')
            ->assertSuccessful();

        $this->assertSame(MoneyDonationStatus::Pending->value, $donation->fresh()->payment_status);
    }

    public function test_paid_donation_with_past_expired_at_stays_paid(): void
    {
        $donation = MoneyDonation::factory()->create([
            'payment_status' => MoneyDonationStatus::Paid->value,
            'expired_at' => now()->subMinute(),
        ]);

        $this->artisan('donations:expire-pending')
            ->expectsOutput('Expired 0 pending money donation(s).')
            ->assertSuccessful();

        $this->assertSame(MoneyDonationStatus::Paid->value, $donation->fresh()->payment_status);
    }

    public function test_expiring_donations_does_not_change_campaign_totals(): void
    {
        $campaign = Campaign::factory()->create([
            'collected_amount' => 150000,
            'donor_count' => 2,
        ]);

        MoneyDonation::factory()->create([
            'campaign_id' => $campaign->id,
            'payment_status' => MoneyDonationStatus::Pending->value,
            'expired_at' => now()->subMinute(),
        ]);

        $this->artisan('donations:expire-pending')
            ->expectsOutput('Expired 1 pending money donation(s).')
            ->assertSuccessful();

        $campaign->refresh();

        $this->assertEquals(150000.0, (float) $campaign->collected_amount);
        $this->assertSame(2, (int) $campaign->donor_count);
    }
}
