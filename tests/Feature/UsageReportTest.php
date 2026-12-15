<?php

namespace Tests\Feature;

use App\Enums\CampaignStatus;
use App\Enums\UsageReportType;
use App\Enums\WithdrawalStatus;
use App\Models\Campaign;
use App\Models\UsageReport;
use App\Models\User;
use App\Models\Withdrawal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UsageReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_list_public_disbursements_for_active_and_completed_campaigns(): void
    {
        $activeCampaign = Campaign::factory()->create([
            'status' => CampaignStatus::ACTIVE->value,
        ]);
        $completedCampaign = Campaign::factory()->create([
            'status' => CampaignStatus::COMPLETED->value,
        ]);
        $draftCampaign = Campaign::factory()->create([
            'status' => CampaignStatus::DRAFT->value,
        ]);

        $activeReport = UsageReport::create([
            'campaign_id' => $activeCampaign->id,
            'report_type' => UsageReportType::MONEY->value,
            'title' => 'Active Campaign Disbursement',
            'description' => 'Purchased medical supplies for community clinic.',
            'amount_used' => 500000,
            'reported_at' => now()->subHour(),
        ]);

        $completedReport = UsageReport::create([
            'campaign_id' => $completedCampaign->id,
            'report_type' => UsageReportType::MONEY->value,
            'title' => 'Completed Campaign Disbursement',
            'description' => 'Distributed food packages to affected families.',
            'amount_used' => 750000,
            'reported_at' => now(),
        ]);

        $draftReport = UsageReport::create([
            'campaign_id' => $draftCampaign->id,
            'report_type' => UsageReportType::MONEY->value,
            'title' => 'Draft Campaign Disbursement',
            'description' => 'Should not be exposed publicly.',
            'amount_used' => 250000,
            'reported_at' => now(),
        ]);

        $response = $this->getJson('/api/disbursements')
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonCount(2, 'data');

        $returnedIds = collect($response->json('data'))->pluck('id')->all();

        $this->assertContains($activeReport->id, $returnedIds);
        $this->assertContains($completedReport->id, $returnedIds);
        $this->assertNotContains($draftReport->id, $returnedIds);
    }

    public function test_unauthenticated_user_cannot_access_fundraiser_usage_report_endpoints(): void
    {
        $campaign = Campaign::factory()->create();

        $this->getJson("/api/fundraiser/campaigns/{$campaign->id}/usage-reports")
            ->assertStatus(401)
            ->assertJsonPath('meta.status', 'error');

        $this->postJson("/api/fundraiser/campaigns/{$campaign->id}/usage-reports", [])
            ->assertStatus(401)
            ->assertJsonPath('meta.status', 'error');
    }

    public function test_non_fundraiser_user_cannot_access_fundraiser_usage_report_endpoints(): void
    {
        $regularUser = User::factory()->create();
        $campaign = Campaign::factory()->create();

        Sanctum::actingAs($regularUser);

        $this->getJson("/api/fundraiser/campaigns/{$campaign->id}/usage-reports")
            ->assertStatus(403)
            ->assertJsonPath('meta.status', 'error');

        $this->postJson("/api/fundraiser/campaigns/{$campaign->id}/usage-reports", [
            'report_type' => UsageReportType::MONEY->value,
            'title' => 'Unauthorized Report',
            'description' => 'Attempt by non-fundraiser.',
            'amount_used' => 100000,
        ])
            ->assertStatus(403)
            ->assertJsonPath('meta.status', 'error');
    }

    public function test_non_owner_fundraiser_cannot_list_or_create_usage_reports_for_another_campaign(): void
    {
        $owner = User::factory()->verified()->create();
        $otherFundraiser = User::factory()->verified()->create();
        $campaign = Campaign::factory()->create([
            'user_id' => $owner->id,
            'status' => CampaignStatus::ACTIVE->value,
        ]);

        Sanctum::actingAs($otherFundraiser);

        $this->getJson("/api/fundraiser/campaigns/{$campaign->id}/usage-reports")
            ->assertStatus(403)
            ->assertJsonPath('meta.status', 'error');

        $this->postJson("/api/fundraiser/campaigns/{$campaign->id}/usage-reports", [
            'report_type' => UsageReportType::MONEY->value,
            'title' => 'Non-owner Report',
            'description' => 'Attempt by another fundraiser.',
            'amount_used' => 100000,
        ])
            ->assertStatus(403)
            ->assertJsonPath('meta.status', 'error');
    }

    public function test_fundraiser_owner_can_list_usage_reports_for_own_campaign(): void
    {
        $owner = User::factory()->verified()->create();
        $ownCampaign = Campaign::factory()->create([
            'user_id' => $owner->id,
            'status' => CampaignStatus::ACTIVE->value,
        ]);
        $otherCampaign = Campaign::factory()->create([
            'status' => CampaignStatus::ACTIVE->value,
        ]);

        $ownReport = UsageReport::create([
            'campaign_id' => $ownCampaign->id,
            'report_type' => UsageReportType::MONEY->value,
            'title' => 'Own Campaign Expense',
            'description' => 'Purchased school supplies.',
            'amount_used' => 300000,
            'reported_at' => now(),
        ]);

        UsageReport::create([
            'campaign_id' => $otherCampaign->id,
            'report_type' => UsageReportType::MONEY->value,
            'title' => 'Other Campaign Expense',
            'description' => 'Purchased water filters.',
            'amount_used' => 400000,
            'reported_at' => now(),
        ]);

        Sanctum::actingAs($owner);

        $this->getJson("/api/fundraiser/campaigns/{$ownCampaign->id}/usage-reports")
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $ownReport->id)
            ->assertJsonPath('data.0.report_type', UsageReportType::MONEY->value);
    }

    public function test_fundraiser_owner_can_create_money_usage_report_with_optional_disbursed_withdrawal(): void
    {
        $owner = User::factory()->verified()->create();
        $campaign = Campaign::factory()->create([
            'user_id' => $owner->id,
            'status' => CampaignStatus::ACTIVE->value,
        ]);

        $withdrawal = Withdrawal::create([
            'campaign_id' => $campaign->id,
            'user_id' => $owner->id,
            'amount' => 1000000,
            'bank_name' => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_name' => $owner->name,
            'purpose_note' => 'Medical aid distribution',
            'status' => WithdrawalStatus::Disbursed->value,
            'processed_at' => now(),
        ]);

        Sanctum::actingAs($owner);

        $payload = [
            'report_type' => UsageReportType::MONEY->value,
            'withdrawal_id' => $withdrawal->id,
            'title' => 'Medical Aid Purchase',
            'description' => 'Purchased first-aid kits and medicine for flood victims.',
            'amount_used' => 850000,
        ];

        $this->postJson("/api/fundraiser/campaigns/{$campaign->id}/usage-reports", $payload)
            ->assertStatus(201)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.campaign_id', $campaign->id)
            ->assertJsonPath('data.withdrawal_id', $withdrawal->id)
            ->assertJsonPath('data.report_type', UsageReportType::MONEY->value)
            ->assertJsonPath('data.title', 'Medical Aid Purchase');

        $this->assertDatabaseHas('usage_reports', [
            'campaign_id' => $campaign->id,
            'withdrawal_id' => $withdrawal->id,
            'report_type' => UsageReportType::MONEY->value,
            'title' => 'Medical Aid Purchase',
        ]);
    }

    public function test_create_usage_report_validates_required_fields_and_rejects_non_money_report_type(): void
    {
        $owner = User::factory()->verified()->create();
        $campaign = Campaign::factory()->create([
            'user_id' => $owner->id,
            'status' => CampaignStatus::ACTIVE->value,
        ]);

        Sanctum::actingAs($owner);

        $this->postJson("/api/fundraiser/campaigns/{$campaign->id}/usage-reports", [])
            ->assertStatus(422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['report_type', 'title', 'description', 'amount_used'], 'meta.errors');

        $this->postJson("/api/fundraiser/campaigns/{$campaign->id}/usage-reports", [
            'report_type' => 'item',
            'title' => 'Invalid Item Type Report',
            'description' => 'Non-money report types should be rejected.',
            'amount_used' => 150000,
        ])
            ->assertStatus(422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['report_type'], 'meta.errors');
    }

    public function test_create_usage_report_rejects_ineligible_campaign_and_invalid_withdrawal(): void
    {
        $owner = User::factory()->verified()->create();
        $draftCampaign = Campaign::factory()->create([
            'user_id' => $owner->id,
            'status' => CampaignStatus::DRAFT->value,
        ]);
        $activeCampaign = Campaign::factory()->create([
            'user_id' => $owner->id,
            'status' => CampaignStatus::ACTIVE->value,
        ]);
        $pendingWithdrawal = Withdrawal::create([
            'campaign_id' => $activeCampaign->id,
            'user_id' => $owner->id,
            'amount' => 500000,
            'bank_name' => 'BNI',
            'bank_account_number' => '0987654321',
            'bank_account_name' => $owner->name,
            'purpose_note' => 'Pending withdrawal',
            'status' => WithdrawalStatus::Pending->value,
        ]);

        Sanctum::actingAs($owner);

        $this->postJson("/api/fundraiser/campaigns/{$draftCampaign->id}/usage-reports", [
            'report_type' => UsageReportType::MONEY->value,
            'title' => 'Draft Campaign Report',
            'description' => 'Should fail because campaign is draft.',
            'amount_used' => 100000,
        ])
            ->assertStatus(422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['campaign'], 'meta.errors');

        $this->postJson("/api/fundraiser/campaigns/{$activeCampaign->id}/usage-reports", [
            'report_type' => UsageReportType::MONEY->value,
            'withdrawal_id' => $pendingWithdrawal->id,
            'title' => 'Pending Withdrawal Report',
            'description' => 'Should fail because withdrawal is not disbursed.',
            'amount_used' => 100000,
        ])
            ->assertStatus(422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['withdrawal_id'], 'meta.errors');
    }
}
