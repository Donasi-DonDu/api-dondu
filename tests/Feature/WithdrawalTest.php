<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\CampaignStatus;
use App\Enums\MoneyDonationStatus;
use App\Enums\WithdrawalStatus;
use App\Models\Campaign;
use App\Models\MoneyDonation;
use App\Models\User;
use App\Models\Withdrawal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WithdrawalTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_user_cannot_access_fundraiser_withdrawal_endpoints(): void
    {
        $this->getJson('/api/fundraiser/withdrawals')
            ->assertStatus(401)
            ->assertJsonPath('meta.status', 'error');

        $this->postJson('/api/fundraiser/withdrawals', [])
            ->assertStatus(401)
            ->assertJsonPath('meta.status', 'error');
    }

    public function test_non_fundraiser_and_inactive_fundraiser_receive_403_on_withdrawal_endpoints(): void
    {
        $regularUser = User::factory()->create();

        Sanctum::actingAs($regularUser);

        $this->getJson('/api/fundraiser/withdrawals')
            ->assertStatus(403)
            ->assertJsonPath('meta.status', 'error');

        $this->postJson('/api/fundraiser/withdrawals', [])
            ->assertStatus(403)
            ->assertJsonPath('meta.status', 'error');

        $inactiveFundraiser = User::factory()->verified()->create([
            'account_status' => AccountStatus::INACTIVE,
        ]);

        Sanctum::actingAs($inactiveFundraiser);

        $this->getJson('/api/fundraiser/withdrawals')
            ->assertStatus(403)
            ->assertJsonPath('meta.status', 'error');

        $this->postJson('/api/fundraiser/withdrawals', [])
            ->assertStatus(403)
            ->assertJsonPath('meta.status', 'error');
    }

    public function test_fundraiser_can_list_own_withdrawals_with_filters(): void
    {
        $fundraiser = User::factory()->verified()->create();
        $otherFundraiser = User::factory()->verified()->create();

        $campaignA = Campaign::factory()->create(['user_id' => $fundraiser->id]);
        $campaignB = Campaign::factory()->create(['user_id' => $fundraiser->id]);
        $otherCampaign = Campaign::factory()->create(['user_id' => $otherFundraiser->id]);

        $withdrawalA = Withdrawal::create([
            'campaign_id' => $campaignA->id,
            'user_id' => $fundraiser->id,
            'amount' => 150000,
            'bank_name' => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_name' => 'Fundraiser Satu',
            'purpose_note' => 'Penyaluran bantuan pangan tahap pertama.',
            'status' => WithdrawalStatus::Disbursed->value,
        ]);

        Withdrawal::create([
            'campaign_id' => $campaignB->id,
            'user_id' => $fundraiser->id,
            'amount' => 100000,
            'bank_name' => 'Mandiri',
            'bank_account_number' => '0987654321',
            'bank_account_name' => 'Fundraiser Satu',
            'purpose_note' => 'Biaya operasional distribusi logistik.',
            'status' => WithdrawalStatus::Pending->value,
        ]);

        Withdrawal::create([
            'campaign_id' => $otherCampaign->id,
            'user_id' => $otherFundraiser->id,
            'amount' => 200000,
            'bank_name' => 'BNI',
            'bank_account_number' => '1122334455',
            'bank_account_name' => 'Fundraiser Dua',
            'purpose_note' => 'Penyaluran dana kampanye lain.',
            'status' => WithdrawalStatus::Pending->value,
        ]);

        Sanctum::actingAs($fundraiser);

        $this->getJson('/api/fundraiser/withdrawals')
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('meta.pagination.total', 2)
            ->assertJsonCount(2, 'data');

        $this->getJson("/api/fundraiser/withdrawals?campaign_id={$campaignA->id}&status=disbursed")
            ->assertStatus(200)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('meta.pagination.total', 1)
            ->assertJsonPath('data.0.id', $withdrawalA->id)
            ->assertJsonPath('data.0.status', WithdrawalStatus::Disbursed->value);

        $this->getJson('/api/fundraiser/withdrawals?status=invalid&per_page=100')
            ->assertStatus(422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['status', 'per_page'], 'meta.errors');
    }

    public function test_fundraiser_can_create_withdrawal_within_remaining_balance(): void
    {
        $fundraiser = User::factory()->verified()->create();
        $campaign = Campaign::factory()->create([
            'user_id' => $fundraiser->id,
            'status' => CampaignStatus::ACTIVE->value,
        ]);

        MoneyDonation::factory()->create([
            'campaign_id' => $campaign->id,
            'amount' => 500000,
            'payment_status' => MoneyDonationStatus::Paid->value,
        ]);

        MoneyDonation::factory()->create([
            'campaign_id' => $campaign->id,
            'amount' => 250000,
            'payment_status' => MoneyDonationStatus::Pending->value,
            'paid_at' => null,
        ]);

        Sanctum::actingAs($fundraiser);

        $response = $this->postJson('/api/fundraiser/withdrawals', [
            'campaign_id' => $campaign->id,
            'amount' => 300000,
            'bank_name' => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_name' => 'Yayasan DonDu',
            'purpose_note' => 'Pembelian paket sembako untuk warga terdampak.',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.campaign_id', $campaign->id)
            ->assertJsonPath('data.user_id', $fundraiser->id)
            ->assertJsonPath('data.status', WithdrawalStatus::Pending->value);

        $this->assertEquals(300000, (float) $response->json('data.amount'));

        $this->assertDatabaseHas('withdrawals', [
            'campaign_id' => $campaign->id,
            'user_id' => $fundraiser->id,
            'amount' => 300000,
            'status' => WithdrawalStatus::Pending->value,
        ]);
    }

    public function test_withdrawal_creation_rejects_amount_exceeding_remaining_balance(): void
    {
        $fundraiser = User::factory()->verified()->create();
        $campaign = Campaign::factory()->create([
            'user_id' => $fundraiser->id,
            'status' => CampaignStatus::ACTIVE->value,
        ]);

        MoneyDonation::factory()->create([
            'campaign_id' => $campaign->id,
            'amount' => 500000,
            'payment_status' => MoneyDonationStatus::Paid->value,
        ]);

        Withdrawal::create([
            'campaign_id' => $campaign->id,
            'user_id' => $fundraiser->id,
            'amount' => 300000,
            'bank_name' => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_name' => 'Yayasan DonDu',
            'purpose_note' => 'Pencairan tahap pertama untuk bantuan medis.',
            'status' => WithdrawalStatus::Disbursed->value,
        ]);

        Sanctum::actingAs($fundraiser);

        $this->postJson('/api/fundraiser/withdrawals', [
            'campaign_id' => $campaign->id,
            'amount' => 200001,
            'bank_name' => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_name' => 'Yayasan DonDu',
            'purpose_note' => 'Pencairan melebihi sisa saldo kampanye.',
        ])
            ->assertStatus(422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['amount'], 'meta.errors');

        $this->postJson('/api/fundraiser/withdrawals', [
            'campaign_id' => $campaign->id,
            'amount' => 200000,
            'bank_name' => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_name' => 'Yayasan DonDu',
            'purpose_note' => 'Pencairan tepat sesuai sisa saldo tersedia.',
        ])
            ->assertStatus(201)
            ->assertJsonPath('meta.status', 'success')
            ->assertJsonPath('data.status', WithdrawalStatus::Pending->value);
    }

    public function test_withdrawal_creation_rejects_non_owner_campaign_with_403(): void
    {
        $owner = User::factory()->verified()->create();
        $otherFundraiser = User::factory()->verified()->create();

        $campaign = Campaign::factory()->create([
            'user_id' => $owner->id,
            'status' => CampaignStatus::ACTIVE->value,
        ]);

        MoneyDonation::factory()->create([
            'campaign_id' => $campaign->id,
            'amount' => 500000,
            'payment_status' => MoneyDonationStatus::Paid->value,
        ]);

        Sanctum::actingAs($otherFundraiser);

        $this->postJson('/api/fundraiser/withdrawals', [
            'campaign_id' => $campaign->id,
            'amount' => 100000,
            'bank_name' => 'BRI',
            'bank_account_number' => '5566778899',
            'bank_account_name' => 'Bukan Pemilik',
            'purpose_note' => 'Percobaan penarikan dana kampanye milik orang lain.',
        ])
            ->assertStatus(403)
            ->assertJsonPath('meta.status', 'error');
    }

    public function test_withdrawal_creation_returns_422_for_validation_errors_and_ineligible_campaigns(): void
    {
        $fundraiser = User::factory()->verified()->create();
        Sanctum::actingAs($fundraiser);

        $this->postJson('/api/fundraiser/withdrawals', [
            'amount' => 5000,
            'purpose_note' => 'short',
        ])
            ->assertStatus(422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors([
                'campaign_id',
                'amount',
                'bank_name',
                'bank_account_number',
                'bank_account_name',
                'purpose_note',
            ], 'meta.errors');

        $draftCampaign = Campaign::factory()->create([
            'user_id' => $fundraiser->id,
            'status' => CampaignStatus::DRAFT->value,
        ]);

        $this->postJson('/api/fundraiser/withdrawals', [
            'campaign_id' => $draftCampaign->id,
            'amount' => 50000,
            'bank_name' => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_name' => 'Yayasan DonDu',
            'purpose_note' => 'Percobaan penarikan dari kampanye berstatus draft.',
        ])
            ->assertStatus(422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['campaign_id'], 'meta.errors');

        $activeCampaign = Campaign::factory()->create([
            'user_id' => $fundraiser->id,
            'status' => CampaignStatus::ACTIVE->value,
        ]);

        MoneyDonation::factory()->create([
            'campaign_id' => $activeCampaign->id,
            'amount' => 500000,
            'payment_status' => MoneyDonationStatus::Paid->value,
        ]);

        Withdrawal::create([
            'campaign_id' => $activeCampaign->id,
            'user_id' => $fundraiser->id,
            'amount' => 100000,
            'bank_name' => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_name' => 'Yayasan DonDu',
            'purpose_note' => 'Penarikan yang masih menunggu verifikasi admin.',
            'status' => WithdrawalStatus::Pending->value,
        ]);

        $this->postJson('/api/fundraiser/withdrawals', [
            'campaign_id' => $activeCampaign->id,
            'amount' => 50000,
            'bank_name' => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_name' => 'Yayasan DonDu',
            'purpose_note' => 'Percobaan penarikan kedua saat masih ada pending.',
        ])
            ->assertStatus(422)
            ->assertJsonPath('meta.status', 'error')
            ->assertJsonValidationErrors(['campaign_id'], 'meta.errors');
    }

    public function test_admin_can_transition_withdrawal_through_approved_processing_and_disbursed(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $fundraiser = User::factory()->verified()->create();

        $campaign = Campaign::factory()->create([
            'user_id' => $fundraiser->id,
            'status' => CampaignStatus::ACTIVE->value,
        ]);

        MoneyDonation::factory()->create([
            'campaign_id' => $campaign->id,
            'amount' => 1000000,
            'payment_status' => MoneyDonationStatus::Paid->value,
        ]);

        $withdrawal = Withdrawal::create([
            'campaign_id' => $campaign->id,
            'user_id' => $fundraiser->id,
            'amount' => 300000,
            'bank_name' => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_name' => $fundraiser->name,
            'purpose_note' => 'Pengadaan bantuan logistik tahap pertama.',
            'status' => WithdrawalStatus::Pending->value,
        ]);

        Sanctum::actingAs($admin);

        // 1. pending -> approved (tanpa bukti transfer)
        $this->putJson("/api/admin/withdrawals/{$withdrawal->id}/verify", [
            'status' => WithdrawalStatus::Approved->value,
            'admin_notes' => 'Pengajuan disetujui untuk masuk antrean transfer.',
        ])
            ->assertStatus(200)
            ->assertJsonPath('data.status', WithdrawalStatus::Approved->value);

        $this->getJson('/api/admin/withdrawals?status=approved')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $withdrawal->id);

        // Fundraiser cannot submit another withdrawal while one is approved
        Sanctum::actingAs($fundraiser);
        $this->postJson('/api/fundraiser/withdrawals', [
            'campaign_id' => $campaign->id,
            'amount' => 100000,
            'bank_name' => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_name' => $fundraiser->name,
            'purpose_note' => 'Percobaan penarikan ganda saat sudah disetujui.',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['campaign_id'], 'meta.errors');

        // 2. approved -> processing (tanpa bukti transfer)
        Sanctum::actingAs($admin);
        $this->putJson("/api/admin/withdrawals/{$withdrawal->id}/verify", [
            'status' => WithdrawalStatus::Processing->value,
            'admin_notes' => 'Sedang diproses oleh tim keuangan.',
        ])
            ->assertStatus(200)
            ->assertJsonPath('data.status', WithdrawalStatus::Processing->value);

        $this->getJson('/api/admin/withdrawals?status=processing')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $withdrawal->id);

        // Cannot go backwards processing -> approved
        $this->putJson("/api/admin/withdrawals/{$withdrawal->id}/verify", [
            'status' => WithdrawalStatus::Approved->value,
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['status'], 'meta.errors');

        // 3. processing -> disbursed fails without proof and reference
        $this->putJson("/api/admin/withdrawals/{$withdrawal->id}/verify", [
            'status' => WithdrawalStatus::Disbursed->value,
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['transfer_reference', 'proof_transfer_url'], 'meta.errors');

        // 4. processing -> disbursed succeeds with proof and reference
        $proofPath = "transfer-proofs/{$admin->id}/bukti-transfer.jpg";
        Storage::disk('public')->put($proofPath, 'fake-image-content');

        $this->putJson("/api/admin/withdrawals/{$withdrawal->id}/verify", [
            'status' => WithdrawalStatus::Disbursed->value,
            'transfer_reference' => 'TRX-20261222-001',
            'proof_transfer_url' => $proofPath,
            'admin_notes' => 'Dana berhasil ditransfer ke rekening penggalang dana.',
        ])
            ->assertStatus(200)
            ->assertJsonPath('data.status', WithdrawalStatus::Disbursed->value)
            ->assertJsonPath('data.transfer_reference', 'TRX-20261222-001');

        // 5. Final status cannot transition again
        $this->putJson("/api/admin/withdrawals/{$withdrawal->id}/verify", [
            'status' => WithdrawalStatus::Rejected->value,
            'admin_notes' => 'Mencoba menolak setelah dicairkan.',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['status'], 'meta.errors');
    }
}
