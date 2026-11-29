<?php

namespace Tests\Feature;

use App\Enums\DonationType;
use App\Enums\MoneyDonationStatus;
use App\Enums\UsageReportType;
use App\Enums\WithdrawalStatus;
use App\Helpers\UploadType;
use App\Models\Campaign;
use App\Models\MoneyDonation;
use App\Models\User;
use App\Models\Withdrawal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WithdrawalAndUsageReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_fundraiser_withdrawal_creation_balance_guard_pending_guard_and_ownership(): void
    {
        $fundraiser = User::factory()->fundraiser()->create();
        $otherFundraiser = User::factory()->fundraiser()->create();
        $donor = User::factory()->create();
        $campaign = Campaign::factory()->active()->create([
            'user_id' => $fundraiser->id,
            'donation_type' => DonationType::MONEY,
            'target_amount' => 1000000,
            'collected_amount' => 200000,
        ]);

        MoneyDonation::create([
            'user_id' => $donor->id,
            'campaign_id' => $campaign->id,
            'transaction_code' => 'DONDU-20261128-000001',
            'amount' => 200000,
            'donor_name' => $donor->name,
            'is_anonymous' => false,
            'payment_status' => MoneyDonationStatus::Paid->value,
            'payment_method' => 'qris',
            'paid_at' => now(),
        ]);

        // Pending money donation must NOT count toward available_balance
        MoneyDonation::create([
            'user_id' => $donor->id,
            'campaign_id' => $campaign->id,
            'transaction_code' => 'DONDU-20261128-000002',
            'amount' => 500000,
            'donor_name' => $donor->name,
            'is_anonymous' => false,
            'payment_status' => MoneyDonationStatus::Pending->value,
            'payment_method' => 'qris',
        ]);

        // Other fundraiser gets 403
        Sanctum::actingAs($otherFundraiser);
        $this->postJson('/api/fundraiser/withdrawals', [
            'campaign_id' => $campaign->id,
            'amount' => 100000,
            'bank_name' => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_name' => 'Other User',
            'purpose_note' => 'Pencairan dana operasional bantuan',
        ])->assertForbidden();

        // Exceeds available_balance (200000) -> 422
        Sanctum::actingAs($fundraiser);
        $this->postJson('/api/fundraiser/withdrawals', [
            'campaign_id' => $campaign->id,
            'amount' => 250000,
            'bank_name' => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_name' => 'Yayasan Peduli',
            'purpose_note' => 'Pencairan dana melebihi saldo',
        ])->assertUnprocessable()
            ->assertJsonStructure(['meta' => ['errors' => ['amount']]]);

        // Valid withdrawal -> 201 + audit log
        $created = $this->postJson('/api/fundraiser/withdrawals', [
            'campaign_id' => $campaign->id,
            'amount' => 150000,
            'bank_name' => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_name' => 'Yayasan Peduli',
            'purpose_note' => 'Pembelian paket sembako tahap 1',
        ]);

        $created->assertCreated()
            ->assertJsonPath('data.status', WithdrawalStatus::PENDING->value)
            ->assertJsonPath('data.amount', 150000);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $fundraiser->id,
            'action' => 'create_withdrawal',
            'auditable_type' => Withdrawal::class,
            'auditable_id' => $created->json('data.id'),
        ]);

        // Double withdrawal while pending exists -> 422
        $this->postJson('/api/fundraiser/withdrawals', [
            'campaign_id' => $campaign->id,
            'amount' => 20000,
            'bank_name' => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_name' => 'Yayasan Peduli',
            'purpose_note' => 'Pengajuan ganda saat masih pending',
        ])->assertUnprocessable()
            ->assertJsonStructure(['meta' => ['errors' => ['campaign_id']]]);

        // List fundraiser withdrawals
        $this->getJson('/api/fundraiser/withdrawals')
            ->assertOk()
            ->assertJsonPath('meta.pagination.total', 1);
    }

    public function test_admin_verify_withdrawal_disbursed_and_rejected_with_audit_logs(): void
    {
        Storage::fake('public');

        $fundraiser = User::factory()->fundraiser()->create();
        $admin = User::factory()->admin()->create();
        $donor = User::factory()->create();
        $campaign = Campaign::factory()->active()->create([
            'user_id' => $fundraiser->id,
            'donation_type' => DonationType::MONEY,
            'target_amount' => 1000000,
        ]);

        MoneyDonation::create([
            'user_id' => $donor->id,
            'campaign_id' => $campaign->id,
            'transaction_code' => 'DONDU-20261128-000010',
            'amount' => 300000,
            'donor_name' => $donor->name,
            'is_anonymous' => false,
            'payment_status' => MoneyDonationStatus::Paid->value,
            'payment_method' => 'qris',
            'paid_at' => now(),
        ]);

        Sanctum::actingAs($fundraiser);
        $firstWithdrawal = $this->postJson('/api/fundraiser/withdrawals', [
            'campaign_id' => $campaign->id,
            'amount' => 120000,
            'bank_name' => 'BRI',
            'bank_account_number' => '9988776655',
            'bank_account_name' => 'Yayasan Peduli',
            'purpose_note' => 'Pengajuan pertama untuk ditolak',
        ])->assertCreated()->json('data');

        // Reject requires admin_notes -> 422 if missing
        Sanctum::actingAs($admin);
        $this->putJson("/api/admin/withdrawals/{$firstWithdrawal['id']}/verify", [
            'status' => WithdrawalStatus::REJECTED->value,
        ])->assertUnprocessable()
            ->assertJsonStructure(['meta' => ['errors' => ['admin_notes']]]);

        // Valid reject frees balance for re-submission
        $this->putJson("/api/admin/withdrawals/{$firstWithdrawal['id']}/verify", [
            'status' => WithdrawalStatus::REJECTED->value,
            'admin_notes' => 'Nomor rekening tidak sesuai nama yayasan.',
        ])->assertOk()
            ->assertJsonPath('data.status', WithdrawalStatus::REJECTED->value);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'reject',
            'auditable_type' => Withdrawal::class,
            'auditable_id' => $firstWithdrawal['id'],
        ]);

        // Re-verify rejected withdrawal fails -> 422
        $this->putJson("/api/admin/withdrawals/{$firstWithdrawal['id']}/verify", [
            'status' => WithdrawalStatus::REJECTED->value,
            'admin_notes' => 'Coba tolak ulang',
        ])->assertUnprocessable();

        // Fundraiser can re-submit full 300000 balance
        Sanctum::actingAs($fundraiser);
        $secondWithdrawal = $this->postJson('/api/fundraiser/withdrawals', [
            'campaign_id' => $campaign->id,
            'amount' => 300000,
            'bank_name' => 'BRI',
            'bank_account_number' => '9988776655',
            'bank_account_name' => 'Yayasan Peduli',
            'purpose_note' => 'Pengajuan ulang pencairan penuh',
        ])->assertCreated()->json('data');

        $proofPath = UploadType::TransferProof->directory()."/{$admin->id}/bukti.jpg";
        Storage::disk('public')->put($proofPath, 'fake-proof');

        // Disburse requires transfer_reference & proof_transfer_url
        Sanctum::actingAs($admin);
        $this->putJson("/api/admin/withdrawals/{$secondWithdrawal['id']}/verify", [
            'status' => WithdrawalStatus::DISBURSED->value,
        ])->assertUnprocessable()
            ->assertJsonStructure(['meta' => ['errors' => ['transfer_reference', 'proof_transfer_url']]]);

        $this->putJson("/api/admin/withdrawals/{$secondWithdrawal['id']}/verify", [
            'status' => WithdrawalStatus::DISBURSED->value,
            'transfer_reference' => 'TRF-20261128-999',
            'proof_transfer_url' => $proofPath,
        ])->assertOk()
            ->assertJsonPath('data.status', WithdrawalStatus::DISBURSED->value)
            ->assertJsonPath('data.transfer_reference', 'TRF-20261128-999');

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'disburse',
            'auditable_type' => Withdrawal::class,
            'auditable_id' => $secondWithdrawal['id'],
        ]);

        $this->getJson('/api/admin/withdrawals?status=disbursed')
            ->assertOk()
            ->assertJsonPath('meta.pagination.total', 1);
    }

    public function test_usage_reports_for_money_and_item_and_public_transparency_endpoints(): void
    {
        Storage::fake('public');

        $fundraiser = User::factory()->fundraiser()->create(['name' => 'Yayasan Amanah']);
        $campaign = Campaign::factory()->active()->create([
            'user_id' => $fundraiser->id,
            'donation_type' => DonationType::BOTH,
            'target_amount' => 1000000,
        ]);
        $otherCampaign = Campaign::factory()->active()->create([
            'user_id' => $fundraiser->id,
            'donation_type' => DonationType::MONEY,
        ]);

        $disbursedWithdrawal = Withdrawal::create([
            'campaign_id' => $campaign->id,
            'user_id' => $fundraiser->id,
            'amount' => 250000,
            'bank_name' => 'BCA',
            'bank_account_number' => '1122334455',
            'bank_account_name' => 'Yayasan Amanah',
            'purpose_note' => 'Dana sembako',
            'status' => WithdrawalStatus::DISBURSED->value,
            'transfer_reference' => 'TRF-101',
            'processed_at' => now(),
            'reviewed_at' => now(),
        ]);

        $otherWithdrawal = Withdrawal::create([
            'campaign_id' => $otherCampaign->id,
            'user_id' => $fundraiser->id,
            'amount' => 100000,
            'bank_name' => 'BCA',
            'bank_account_number' => '1122334455',
            'bank_account_name' => 'Yayasan Amanah',
            'purpose_note' => 'Dana campaign lain',
            'status' => WithdrawalStatus::DISBURSED->value,
            'transfer_reference' => 'TRF-102',
            'processed_at' => now(),
            'reviewed_at' => now(),
        ]);

        $receiptPath = UploadType::UsageReport->directory()."/{$fundraiser->id}/nota.jpg";
        Storage::disk('public')->put($receiptPath, 'fake-receipt');

        Sanctum::actingAs($fundraiser);

        // Cross-campaign withdrawal_id rejected (422)
        $this->postJson("/api/fundraiser/campaigns/{$campaign->id}/usage-reports", [
            'report_type' => UsageReportType::MONEY->value,
            'withdrawal_id' => $otherWithdrawal->id,
            'title' => 'Laporan lintas campaign',
            'description' => 'Harusnya ditolak',
            'amount_used' => 100000,
        ])->assertUnprocessable()
            ->assertJsonStructure(['meta' => ['errors' => ['withdrawal_id']]]);

        // Money report requires amount_used
        $this->postJson("/api/fundraiser/campaigns/{$campaign->id}/usage-reports", [
            'report_type' => UsageReportType::MONEY->value,
            'title' => 'Laporan tanpa nominal',
            'description' => 'Harusnya ditolak',
        ])->assertUnprocessable()
            ->assertJsonStructure(['meta' => ['errors' => ['amount_used']]]);

        // Valid money report
        $this->postJson("/api/fundraiser/campaigns/{$campaign->id}/usage-reports", [
            'report_type' => UsageReportType::MONEY->value,
            'withdrawal_id' => $disbursedWithdrawal->id,
            'title' => 'Pembelian Sembako Tahap 1',
            'description' => 'Pembelian 25 paket sembako untuk warga terdampak.',
            'amount_used' => 250000,
            'receipt_image_url' => $receiptPath,
        ])->assertCreated()
            ->assertJsonPath('data.report_type', UsageReportType::MONEY->value)
            ->assertJsonPath('data.amount_used', 250000);

        // Item report requires items_distributed, amount_used is null
        $this->postJson("/api/fundraiser/campaigns/{$campaign->id}/usage-reports", [
            'report_type' => UsageReportType::ITEM->value,
            'title' => 'Penyaluran Selimut',
            'description' => 'Sebanyak 40 selimut telah disalurkan ke posko pengungsian.',
            'items_distributed' => 40,
        ])->assertCreated()
            ->assertJsonPath('data.report_type', UsageReportType::ITEM->value)
            ->assertJsonPath('data.amount_used', null)
            ->assertJsonPath('data.items_distributed', 40);

        // Fundraiser list
        $this->getJson("/api/fundraiser/campaigns/{$campaign->id}/usage-reports")
            ->assertOk()
            ->assertJsonPath('meta.pagination.total', 2);

        // Public campaign detail includes disbursements & usage_reports
        $this->getJson("/api/campaigns/{$campaign->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data.disbursements')
            ->assertJsonPath('data.disbursements.0.id', $disbursedWithdrawal->id)
            ->assertJsonCount(2, 'data.usage_reports');

        // Public disbursements feed
        $this->getJson('/api/disbursements')
            ->assertOk()
            ->assertJsonPath('meta.pagination.total', 2)
            ->assertJsonPath('data.0.campaign.fundraiser.name', 'Yayasan Amanah');
    }
}
