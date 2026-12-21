<?php

namespace Database\Seeders;

use App\Enums\CampaignStatus;
use App\Enums\FundraiserStatus;
use App\Enums\ItemDonationStatus;
use App\Enums\WithdrawalStatus;
use App\Models\AuditLog;
use App\Models\Campaign;
use App\Models\FundraiserApplication;
use App\Models\ItemDonation;
use App\Models\User;
use App\Models\Withdrawal;
use Illuminate\Database\Seeder;

class AuditLogSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@dondu.id')->firstOrFail();

        $approvedApp = FundraiserApplication::where('application_number', 'FA-20261101-0001')->first();
        if ($approvedApp !== null) {
            AuditLog::firstOrCreate(
                [
                    'user_id' => $admin->id,
                    'action' => 'approve_fundraiser',
                    'auditable_type' => FundraiserApplication::class,
                    'auditable_id' => $approvedApp->id,
                ],
                [
                    'old_values' => ['status' => FundraiserStatus::PENDING_VERIFICATION->value],
                    'new_values' => ['status' => FundraiserStatus::APPROVED->value],
                    'notes' => 'Verifikasi KYC dan rekening bank disetujui.',
                    'created_at' => now()->subDays(19),
                ]
            );
        }

        $activeCampaign = Campaign::where('status', CampaignStatus::ACTIVE->value)->first();
        if ($activeCampaign !== null) {
            AuditLog::firstOrCreate(
                [
                    'user_id' => $admin->id,
                    'action' => 'approve_campaign',
                    'auditable_type' => Campaign::class,
                    'auditable_id' => $activeCampaign->id,
                ],
                [
                    'old_values' => ['status' => CampaignStatus::PENDING_VERIFICATION->value],
                    'new_values' => ['status' => CampaignStatus::ACTIVE->value],
                    'notes' => 'Kampanye memenuhi syarat publikasi.',
                    'created_at' => now()->subDays(12),
                ]
            );
        }

        $disbursedWithdrawal = Withdrawal::where('status', WithdrawalStatus::Disbursed->value)->first();
        if ($disbursedWithdrawal !== null) {
            AuditLog::firstOrCreate(
                [
                    'user_id' => $admin->id,
                    'action' => 'disburse_withdrawal',
                    'auditable_type' => Withdrawal::class,
                    'auditable_id' => $disbursedWithdrawal->id,
                ],
                [
                    'old_values' => ['status' => WithdrawalStatus::Pending->value],
                    'new_values' => ['status' => WithdrawalStatus::Disbursed->value],
                    'notes' => 'Transfer pencairan tahap 1 selesai.',
                    'created_at' => now()->subDays(4),
                ]
            );
        }

        $availableItem = ItemDonation::where('status', ItemDonationStatus::Available->value)->first();
        if ($availableItem !== null) {
            AuditLog::firstOrCreate(
                [
                    'user_id' => $admin->id,
                    'action' => 'approve_item_donation',
                    'auditable_type' => ItemDonation::class,
                    'auditable_id' => $availableItem->id,
                ],
                [
                    'old_values' => ['status' => ItemDonationStatus::PendingModeration->value],
                    'new_values' => ['status' => ItemDonationStatus::Available->value],
                    'notes' => 'Barang layak tayang di katalog P2P.',
                    'created_at' => now()->subDays(5),
                ]
            );
        }
    }
}
