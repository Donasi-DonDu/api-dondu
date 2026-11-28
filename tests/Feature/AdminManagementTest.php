<?php

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\CampaignStatus;
use App\Enums\DonationType;
use App\Enums\ItemCategoryType;
use App\Enums\ItemDonationStatus;
use App\Enums\MoneyDonationStatus;
use App\Enums\WithdrawalStatus;
use App\Models\Campaign;
use App\Models\CampaignCategory;
use App\Models\CampaignItemRequirement;
use App\Models\FundraiserApplication;
use App\Models\ItemCategory;
use App\Models\ItemDonation;
use App\Models\ItemDonationLocation;
use App\Models\Location;
use App\Models\MoneyDonation;
use App\Models\PaymentLog;
use App\Models\UsageReport;
use App\Models\User;
use App\Models\Withdrawal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_is_rejected_with_403_on_admin_endpoints(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/admin/users')->assertForbidden();
        $this->getJson('/api/admin/campaign-categories')->assertForbidden();
        $this->getJson('/api/admin/monitoring')->assertForbidden();
        $this->getJson('/api/admin/settings')->assertForbidden();
    }

    public function test_admin_can_list_view_and_suspend_user_with_token_revocation_and_audit_log(): void
    {
        $admin = User::factory()->admin()->create();
        $targetUser = User::factory()->create(['name' => 'Budi Santoso']);
        $token = $targetUser->createToken('mobile-app')->plainTextToken;

        Sanctum::actingAs($admin);

        // Cannot suspend self (422)
        $this->putJson("/api/admin/users/{$admin->id}/status", [
            'account_status' => AccountStatus::INACTIVE->value,
        ])->assertUnprocessable()
            ->assertJsonStructure(['meta' => ['errors' => ['account_status']]]);

        // List & search
        $this->getJson('/api/admin/users?search=Budi')
            ->assertOk()
            ->assertJsonPath('meta.pagination.total', 1)
            ->assertJsonPath('data.0.id', $targetUser->id);

        // Detail
        $this->getJson("/api/admin/users/{$targetUser->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $targetUser->id)
            ->assertJsonPath('data.campaigns_count', 0);

        // Suspend user -> revokes tokens & records audit log
        $this->putJson("/api/admin/users/{$targetUser->id}/status", [
            'account_status' => AccountStatus::INACTIVE->value,
        ])->assertOk()
            ->assertJsonPath('data.account_status', AccountStatus::INACTIVE->value);

        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'suspend',
            'auditable_type' => User::class,
            'auditable_id' => $targetUser->id,
        ]);

        // Verify token no longer works
        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/profile')
            ->assertUnauthorized();
    }

    public function test_admin_master_data_crud_enforces_relation_guards_and_records_audit_logs(): void
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        // Campaign Category CRUD
        $usedCampaignCat = CampaignCategory::factory()->create();
        Campaign::factory()->create(['category_id' => $usedCampaignCat->id]);

        $this->deleteJson("/api/admin/campaign-categories/{$usedCampaignCat->id}")
            ->assertUnprocessable()
            ->assertJsonStructure(['meta' => ['errors' => ['campaign_category']]]);

        $createdCat = $this->postJson('/api/admin/campaign-categories', [
            'name' => 'Pendidikan Anak',
            'icon' => 'book',
        ])->assertCreated()
            ->assertJsonPath('data.slug', 'pendidikan-anak');

        $catId = $createdCat->json('data.id');
        $this->putJson("/api/admin/campaign-categories/{$catId}", ['name' => 'Pendidikan Dasar'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Pendidikan Dasar');

        $this->deleteJson("/api/admin/campaign-categories/{$catId}")->assertOk();
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'delete',
            'auditable_type' => CampaignCategory::class,
            'auditable_id' => $catId,
        ]);

        // Item Category CRUD
        $usedItemCat = ItemCategory::factory()->create();
        CampaignItemRequirement::factory()->create(['item_category_id' => $usedItemCat->id]);

        $this->deleteJson("/api/admin/item-categories/{$usedItemCat->id}")
            ->assertUnprocessable()
            ->assertJsonStructure(['meta' => ['errors' => ['item_category']]]);

        $createdItemCat = $this->postJson('/api/admin/item-categories', [
            'name' => 'Obat-obatan',
            'type' => ItemCategoryType::GOODS->value,
            'unit' => 'box',
        ])->assertCreated();

        $itemCatId = $createdItemCat->json('data.id');
        $this->deleteJson("/api/admin/item-categories/{$itemCatId}")->assertOk();
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'delete',
            'auditable_type' => ItemCategory::class,
            'auditable_id' => $itemCatId,
        ]);

        // Master Location CRUD
        $usedLocation = Location::factory()->create(['campaign_id' => null]);
        $campaign = Campaign::factory()->create();
        $campaign->locations()->attach($usedLocation->id);

        $this->deleteJson("/api/admin/locations/{$usedLocation->id}")
            ->assertUnprocessable()
            ->assertJsonStructure(['meta' => ['errors' => ['location']]]);

        $createdLoc = $this->postJson('/api/admin/locations', [
            'name' => 'Posko Jakarta Pusat',
            'address' => 'Jl. Merdeka No. 1',
            'city' => 'Jakarta',
            'pic_name' => 'Andi',
            'pic_phone' => '08123456789',
            'operational_hours' => '08:00-17:00',
        ])->assertCreated();

        $locId = $createdLoc->json('data.id');
        $this->deleteJson("/api/admin/locations/{$locId}")->assertOk();
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'delete',
            'auditable_type' => Location::class,
            'auditable_id' => $locId,
        ]);
    }

    public function test_admin_monitoring_transactions_payment_logs_and_moderation_audit_logs(): void
    {
        $admin = User::factory()->admin()->create();
        $fundraiser = User::factory()->fundraiser()->create();
        $donor = User::factory()->create();
        $campaign = Campaign::factory()->active()->create([
            'user_id' => $fundraiser->id,
            'donation_type' => DonationType::BOTH,
            'collected_amount' => 100000,
        ]);
        $location = Location::factory()->create();
        $category = ItemCategory::factory()->create();

        $moneyDonation = MoneyDonation::create([
            'user_id' => $donor->id,
            'campaign_id' => $campaign->id,
            'transaction_code' => 'DONDU-20261128-111111',
            'amount' => 100000,
            'donor_name' => $donor->name,
            'is_anonymous' => false,
            'payment_status' => MoneyDonationStatus::Paid->value,
            'payment_method' => 'qris',
            'paid_at' => now(),
        ]);

        PaymentLog::create([
            'money_donation_id' => $moneyDonation->id,
            'external_reference' => 'SIM-999',
            'payment_channel' => 'qris',
            'raw_payload' => ['transaction_status' => 'settlement'],
            'webhook_status' => 'settlement',
            'received_at' => now(),
        ]);

        $itemDonation = ItemDonation::create([
            'user_id' => $donor->id,
            'campaign_id' => $campaign->id,
            'item_category_id' => $category->id,
            'item_name' => 'Air Mineral',
            'total_quantity' => 12,
            'unit' => 'dus',
            'condition' => 'sealed',
            'status' => ItemDonationStatus::RECEIVED->value,
            'donation_code' => 'DND-26-222222',
        ]);

        ItemDonationLocation::create([
            'item_donation_id' => $itemDonation->id,
            'location_id' => $location->id,
            'allocated_quantity' => 12,
            'status' => ItemDonationStatus::RECEIVED->value,
            'received_at' => now(),
            'received_by' => $fundraiser->id,
        ]);

        Withdrawal::create([
            'campaign_id' => $campaign->id,
            'user_id' => $fundraiser->id,
            'amount' => 40000,
            'bank_name' => 'BCA',
            'bank_account_number' => '123456',
            'bank_account_name' => 'Fundraiser',
            'purpose_note' => 'Operasional',
            'status' => WithdrawalStatus::DISBURSED->value,
            'processed_at' => now(),
        ]);

        UsageReport::create([
            'campaign_id' => $campaign->id,
            'report_type' => 'money',
            'title' => 'Laporan 1',
            'description' => 'Pembelian logistik',
            'amount_used' => 40000,
            'reported_at' => now(),
        ]);

        Sanctum::actingAs($admin);

        $this->getJson('/api/admin/item-donations?search=DND-26-222222')
            ->assertOk()
            ->assertJsonPath('meta.pagination.total', 1);

        $this->getJson('/api/admin/money-donations?search=DONDU-20261128-111111')
            ->assertOk()
            ->assertJsonPath('meta.pagination.total', 1);

        $this->getJson('/api/admin/monitoring')
            ->assertOk()
            ->assertJsonPath('data.summary.total_paid_funds', 100000)
            ->assertJsonPath('data.summary.total_disbursed_funds', 40000)
            ->assertJsonPath('data.summary.available_platform_funds', 60000)
            ->assertJsonPath('data.summary.total_received_items', 12)
            ->assertJsonPath('data.summary.total_usage_reports', 1);

        $this->getJson('/api/admin/payment-logs?webhook_status=settlement')
            ->assertOk()
            ->assertJsonPath('meta.pagination.total', 1)
            ->assertJsonPath('data.0.transaction_code', 'DONDU-20261128-111111');

        // Verify KYC & Campaign moderation actions write to audit_logs
        $kyc = FundraiserApplication::factory()->create();
        $this->postJson("/api/admin/fundraiser-verifications/{$kyc->id}/approve")
            ->assertOk();
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'approve',
            'auditable_type' => FundraiserApplication::class,
            'auditable_id' => $kyc->id,
        ]);

        $pendingCampaign = Campaign::factory()->pendingVerification()->create(['status' => CampaignStatus::PENDING_VERIFICATION]);
        $this->postJson("/api/admin/campaigns/{$pendingCampaign->id}/revision", [
            'admin_notes' => 'Perlu perbaikan deskripsi',
        ])->assertOk();
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'revision',
            'auditable_type' => Campaign::class,
            'auditable_id' => $pendingCampaign->id,
        ]);
    }
}
