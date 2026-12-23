<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\CampaignStatus;
use App\Enums\FundraiserStatus;
use App\Enums\ItemDonationStatus;
use App\Enums\WithdrawalStatus;
use App\Models\Campaign;
use App\Models\FundraiserApplication;
use App\Models\ItemDonation;
use App\Models\MoneyDonation;
use App\Models\PaymentLog;
use App\Models\User;
use App\Models\Withdrawal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminQueueTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_unauthenticated_and_non_admin_users_cannot_access_admin_endpoints(): void
    {
        $endpoints = [
            ['GET', '/api/admin/dashboard'],
            ['GET', '/api/admin/dashboard/chart'],
            ['GET', '/api/admin/users'],
            ['GET', '/api/admin/fundraiser-verifications'],
            ['GET', '/api/admin/campaigns'],
            ['GET', '/api/admin/withdrawals'],
            ['GET', '/api/admin/item-donations'],
            ['GET', '/api/admin/money-donations'],
            ['GET', '/api/admin/monitoring'],
            ['GET', '/api/admin/payment-logs'],
        ];

        foreach ($endpoints as [$method, $uri]) {
            $this->json($method, $uri)
                ->assertStatus(401)
                ->assertJsonPath('meta.status', 'error');
        }

        $user = User::factory()->create();
        Sanctum::actingAs($user);

        foreach ($endpoints as [$method, $uri]) {
            $this->json($method, $uri)
                ->assertStatus(403)
                ->assertJsonPath('meta.status', 'error');
        }
    }

    public function test_admin_can_view_dashboard_metrics(): void
    {
        $admin = User::factory()->admin()->create();
        $fundraiser = User::factory()->verified()->create();
        $pendingUser = User::factory()->pendingVerification()->create();

        FundraiserApplication::create([
            'user_id' => $pendingUser->id,
            'full_name' => $pendingUser->name,
            'ktp_number' => '3578010101900001',
            'ktp_image_url' => 'kyc/ktp/sample.jpg',
            'bank_name' => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_name' => $pendingUser->name,
            'agreed_terms' => true,
            'status' => FundraiserStatus::PENDING_VERIFICATION->value,
        ]);

        Campaign::factory()->create([
            'user_id' => $fundraiser->id,
            'status' => CampaignStatus::ACTIVE->value,
            'collected_amount' => 500000,
        ]);

        Campaign::factory()->create([
            'user_id' => $fundraiser->id,
            'status' => CampaignStatus::PENDING_VERIFICATION->value,
        ]);

        Sanctum::actingAs($admin);

        $this->getJson('/api/admin/dashboard')
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonStructure([
                'meta' => ['code', 'status', 'message'],
                'data' => [
                    'total_users',
                    'verified_fundraisers',
                    'active_campaigns',
                    'total_money_collected',
                    'total_items_donated',
                    'verification_queue' => [
                        'pending_campaigns',
                        'pending_fundraiser_applications',
                    ],
                ],
            ]);
    }

    public function test_admin_can_view_dashboard_chart_by_period(): void
    {
        $admin = User::factory()->admin()->create();
        $paidAt = Carbon::now()->subHours(2);

        MoneyDonation::factory()->create([
            'amount' => 125000,
            'paid_at' => $paidAt,
            'created_at' => $paidAt,
        ]);
        ItemDonation::factory()->create([
            'quantity' => 3,
            'created_at' => $paidAt,
        ]);
        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/admin/dashboard/chart?period=day&donation_type=all');

        $response->assertOk()
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.period', 'day')
            ->assertJsonPath('data.donation_type', 'all')
            ->assertJsonStructure([
                'data' => [
                    'period',
                    'donation_type',
                    'from',
                    'to',
                    'labels',
                    'series' => [
                        'money' => ['label', 'unit', 'data'],
                        'item' => ['label', 'unit', 'data'],
                    ],
                ],
            ]);

        $series = $response->json('data.series');

        $this->assertCount(24, $response->json('data.labels'));
        $this->assertEquals(125000.0, array_sum($series['money']['data']));
        $this->assertSame(3, array_sum($series['item']['data']));
    }

    public function test_admin_can_manage_user_status_and_validation_is_enforced(): void
    {
        $admin = User::factory()->admin()->create();
        $targetUser = User::factory()->create([
            'account_status' => AccountStatus::ACTIVE,
        ]);

        Sanctum::actingAs($admin);

        $this->getJson('/api/admin/users')
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success');

        $this->getJson("/api/admin/users/{$targetUser->id}")
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.id', $targetUser->id);

        $this->putJson("/api/admin/users/{$targetUser->id}/status", [
            'account_status' => AccountStatus::INACTIVE->value,
        ])
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.account_status', AccountStatus::INACTIVE->value);

        $this->putJson("/api/admin/users/{$targetUser->id}/status", [
            'account_status' => AccountStatus::ACTIVE->value,
        ])
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.account_status', AccountStatus::ACTIVE->value);

        $this->putJson("/api/admin/users/{$targetUser->id}/status", [
            'account_status' => 'invalid_status',
        ])
            ->assertStatus(422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['account_status'], 'meta.errors');

        $this->putJson("/api/admin/users/{$admin->id}/status", [
            'account_status' => AccountStatus::INACTIVE->value,
        ])
            ->assertStatus(422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['account_status'], 'meta.errors');
    }

    public function test_admin_can_review_fundraiser_verification_queue(): void
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $approveUser = User::factory()->pendingVerification()->create();
        $approveApp = FundraiserApplication::create([
            'user_id' => $approveUser->id,
            'full_name' => $approveUser->name,
            'ktp_number' => '3578010101900002',
            'ktp_image_url' => 'kyc/ktp/approve.jpg',
            'bank_name' => 'BRI',
            'bank_account_number' => '9876543210',
            'bank_account_name' => $approveUser->name,
            'agreed_terms' => true,
            'status' => FundraiserStatus::PENDING_VERIFICATION->value,
        ]);

        $revisionUser = User::factory()->pendingVerification()->create();
        $revisionApp = FundraiserApplication::create([
            'user_id' => $revisionUser->id,
            'full_name' => $revisionUser->name,
            'ktp_number' => '3578010101900003',
            'ktp_image_url' => 'kyc/ktp/revision.jpg',
            'bank_name' => 'BNI',
            'bank_account_number' => '1122334455',
            'bank_account_name' => $revisionUser->name,
            'agreed_terms' => true,
            'status' => FundraiserStatus::PENDING_VERIFICATION->value,
        ]);

        $rejectUser = User::factory()->pendingVerification()->create();
        $rejectApp = FundraiserApplication::create([
            'user_id' => $rejectUser->id,
            'full_name' => $rejectUser->name,
            'ktp_number' => '3578010101900004',
            'ktp_image_url' => 'kyc/ktp/reject.jpg',
            'bank_name' => 'Mandiri',
            'bank_account_number' => '5566778899',
            'bank_account_name' => $rejectUser->name,
            'agreed_terms' => true,
            'status' => FundraiserStatus::PENDING_VERIFICATION->value,
        ]);

        $this->getJson('/api/admin/fundraiser-verifications')
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success');

        $this->getJson("/api/admin/fundraiser-verifications/{$approveApp->id}")
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.id', $approveApp->id);

        $this->postJson("/api/admin/fundraiser-verifications/{$approveApp->id}/approve")
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.status', FundraiserStatus::APPROVED->value);

        $this->assertDatabaseHas('users', [
            'id' => $approveUser->id,
            'fundraiser_status' => FundraiserStatus::APPROVED->value,
        ]);

        $this->postJson("/api/admin/fundraiser-verifications/{$revisionApp->id}/revision", [
            'admin_notes' => 'Please re-upload a clearer KTP image.',
        ])
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.status', FundraiserStatus::REVISION_NEEDED->value);

        $this->postJson("/api/admin/fundraiser-verifications/{$rejectApp->id}/reject", [])
            ->assertStatus(422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['rejection_reason', 'admin_notes'], 'meta.errors');

        $this->postJson("/api/admin/fundraiser-verifications/{$rejectApp->id}/reject", [
            'rejection_reason' => 'KTP data does not match submitted identity.',
        ])
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.status', FundraiserStatus::REJECTED->value);
    }

    public function test_admin_can_review_campaign_queue(): void
    {
        $admin = User::factory()->admin()->create();
        $fundraiser = User::factory()->verified()->create();
        Sanctum::actingAs($admin);

        $approveCampaign = Campaign::factory()->create([
            'user_id' => $fundraiser->id,
            'status' => CampaignStatus::PENDING_VERIFICATION->value,
        ]);

        $revisionCampaign = Campaign::factory()->create([
            'user_id' => $fundraiser->id,
            'status' => CampaignStatus::PENDING_VERIFICATION->value,
        ]);

        $rejectCampaign = Campaign::factory()->create([
            'user_id' => $fundraiser->id,
            'status' => CampaignStatus::PENDING_VERIFICATION->value,
        ]);

        $this->getJson('/api/admin/campaigns')
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success');

        $this->getJson("/api/admin/campaigns/{$approveCampaign->id}")
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.id', $approveCampaign->id);

        $this->postJson("/api/admin/campaigns/{$approveCampaign->id}/approve")
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.status', CampaignStatus::ACTIVE->value);

        $this->postJson("/api/admin/campaigns/{$revisionCampaign->id}/revision", [
            'admin_notes' => 'Please clarify the fund usage breakdown.',
        ])
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.status', CampaignStatus::REVISION_NEEDED->value);

        $this->postJson("/api/admin/campaigns/{$rejectCampaign->id}/reject", [])
            ->assertStatus(422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['admin_notes'], 'meta.errors');

        $this->postJson("/api/admin/campaigns/{$rejectCampaign->id}/reject", [
            'admin_notes' => 'Campaign violates platform verification guidelines.',
        ])
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.status', CampaignStatus::REJECTED->value);
    }

    public function test_admin_can_verify_withdrawal_queue(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $fundraiser = User::factory()->verified()->create();
        $campaign = Campaign::factory()->create([
            'user_id' => $fundraiser->id,
            'status' => CampaignStatus::ACTIVE->value,
            'collected_amount' => 1000000,
        ]);

        $disburseWithdrawal = Withdrawal::create([
            'campaign_id' => $campaign->id,
            'user_id' => $fundraiser->id,
            'amount' => 250000,
            'bank_name' => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_name' => $fundraiser->name,
            'purpose_note' => 'Medical supplies purchase',
            'status' => WithdrawalStatus::Pending->value,
        ]);

        $rejectWithdrawal = Withdrawal::create([
            'campaign_id' => $campaign->id,
            'user_id' => $fundraiser->id,
            'amount' => 150000,
            'bank_name' => 'BRI',
            'bank_account_number' => '0987654321',
            'bank_account_name' => $fundraiser->name,
            'purpose_note' => 'Logistics transport',
            'status' => WithdrawalStatus::Pending->value,
        ]);

        $proofPath = "transfer-proofs/{$admin->id}/proof.jpg";
        Storage::disk('public')->put($proofPath, 'fake-image-content');

        Sanctum::actingAs($admin);

        $this->getJson('/api/admin/withdrawals')
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success');

        $this->putJson("/api/admin/withdrawals/{$disburseWithdrawal->id}/verify", [
            'status' => WithdrawalStatus::Disbursed->value,
        ])
            ->assertStatus(422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['transfer_reference', 'proof_transfer_url'], 'meta.errors');

        $this->putJson("/api/admin/withdrawals/{$disburseWithdrawal->id}/verify", [
            'status' => WithdrawalStatus::Disbursed->value,
            'transfer_reference' => 'TRX-20261215-001',
            'proof_transfer_url' => $proofPath,
            'admin_notes' => 'Disbursed to verified fundraiser account.',
        ])
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.status', WithdrawalStatus::Disbursed->value);

        $this->putJson("/api/admin/withdrawals/{$rejectWithdrawal->id}/verify", [
            'status' => WithdrawalStatus::Rejected->value,
            'admin_notes' => 'Destination bank account name mismatch.',
        ])
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.status', WithdrawalStatus::Rejected->value);
    }

    public function test_admin_can_moderate_item_donations(): void
    {
        $admin = User::factory()->admin()->create();
        $approveDonation = ItemDonation::factory()->create([
            'status' => ItemDonationStatus::PendingModeration,
        ]);
        $rejectDonation = ItemDonation::factory()->create([
            'status' => ItemDonationStatus::PendingModeration,
        ]);

        Sanctum::actingAs($admin);

        $this->getJson("/api/admin/item-donations/{$approveDonation->id}")
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.id', $approveDonation->id);

        $this->postJson("/api/admin/item-donations/{$approveDonation->id}/approve")
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.status', ItemDonationStatus::Available->value);

        $this->postJson("/api/admin/item-donations/{$rejectDonation->id}/reject", [])
            ->assertStatus(422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['rejection_reason'], 'meta.errors');

        $this->postJson("/api/admin/item-donations/{$rejectDonation->id}/reject", [
            'rejection_reason' => 'Item condition does not meet donation standards.',
        ])
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.status', ItemDonationStatus::Rejected->value);
    }

    public function test_admin_can_view_monitoring_and_payment_logs(): void
    {
        $admin = User::factory()->admin()->create();
        $campaign = Campaign::factory()->create();
        $moneyDonation = MoneyDonation::factory()->create([
            'campaign_id' => $campaign->id,
        ]);

        ItemDonation::factory()->create();

        PaymentLog::create([
            'money_donation_id' => $moneyDonation->id,
            'external_reference' => 'MID-LOG-001',
            'payment_channel' => 'qris',
            'raw_payload' => ['transaction_status' => 'settlement'],
            'webhook_status' => 'processed',
            'received_at' => now(),
        ]);

        Sanctum::actingAs($admin);

        $this->getJson('/api/admin/item-donations')
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success');

        $this->getJson('/api/admin/money-donations')
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success');

        $this->getJson('/api/admin/monitoring')
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonStructure([
                'meta' => ['code', 'status', 'message'],
                'data' => ['summary', 'campaigns', 'pagination'],
            ]);

        $this->getJson('/api/admin/payment-logs')
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success');
    }
}
