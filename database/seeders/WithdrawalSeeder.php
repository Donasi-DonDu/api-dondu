<?php

namespace Database\Seeders;

use App\Enums\WithdrawalStatus;
use App\Models\Campaign;
use App\Models\User;
use App\Models\Withdrawal;
use Database\Seeders\Concerns\SeedImageHelper;
use Illuminate\Database\Seeder;

class WithdrawalSeeder extends Seeder
{
    public function run(): void
    {
        $budi = User::where('email', 'budi.verified@dondu.id')->firstOrFail();
        $siti = User::where('email', 'siti.verified@dondu.id')->firstOrFail();

        $campaigns = Campaign::all()->keyBy('title');
        $banjir = $campaigns->get('Bantuan Darurat Banjir Sidoarjo & Sekitarnya');
        $beasiswa = $campaigns->get('Beasiswa Alat Tulis Anak Pesisir Malang Selatan');
        $arka = $campaigns->get('Bantu Operasi Jantung Dek Arka (4 Tahun)');
        $kursiRoda = $campaigns->get('Pengadaan Kursi Roda & Alat Bantu Disabilitas');

        if ($banjir === null) {
            return;
        }

        $withdrawals = [
            [
                'campaign_id' => $banjir->id,
                'user_id' => $budi->id,
                'amount' => 1000000,
                'bank_name' => 'BCA',
                'bank_account_number' => '8290112233',
                'bank_account_name' => 'Budi Santoso',
                'purpose_note' => 'Pencairan tahap 1 untuk pembelian paket sembako & air bersih warga terdampak banjir.',
                'proof_transfer_url' => SeedImageHelper::ensureImage('transfer-proofs/seed/proof-banjir-1.jpg', 'Bukti Transfer Pencairan #1', 'Rp 1.000.000 - BCA 8290112233', '#0F766E', 800, 1000),
                'status' => WithdrawalStatus::Disbursed,
                'admin_notes' => 'Dana telah ditransfer sesuai pengajuan tahap 1.',
                'processed_at' => now()->subDays(4),
                'reviewed_at' => now()->subDays(4),
                'transfer_reference' => 'TRF-DONDU-20261201',
            ],
            [
                'campaign_id' => $banjir->id,
                'user_id' => $budi->id,
                'amount' => 300000,
                'bank_name' => 'BCA',
                'bank_account_number' => '8290112233',
                'bank_account_name' => 'Budi Santoso',
                'purpose_note' => 'Pencairan tahap 2 untuk operasional posko relawan dan obat-obatan ringan.',
                'proof_transfer_url' => null,
                'status' => WithdrawalStatus::Pending,
                'admin_notes' => null,
                'processed_at' => null,
                'reviewed_at' => null,
                'transfer_reference' => null,
            ],
            [
                'campaign_id' => $beasiswa?->id ?? $banjir->id,
                'user_id' => $siti->id,
                'amount' => 500000,
                'bank_name' => 'Mandiri',
                'bank_account_number' => '1440012345678',
                'bank_account_name' => 'Siti Aminah',
                'purpose_note' => 'Pembelian paket buku tulis dan alat tulis tahap awal untuk 30 siswa.',
                'proof_transfer_url' => SeedImageHelper::ensureImage('transfer-proofs/seed/proof-beasiswa-1.jpg', 'Bukti Transfer Beasiswa #1', 'Rp 500.000 - Mandiri 1440012345678', '#047857', 800, 1000),
                'status' => WithdrawalStatus::Disbursed,
                'admin_notes' => 'Pencairan disetujui dan telah ditransfer.',
                'processed_at' => now()->subDays(2),
                'reviewed_at' => now()->subDays(2),
                'transfer_reference' => 'TRF-DONDU-20261202',
            ],
            [
                'campaign_id' => $arka?->id ?? $banjir->id,
                'user_id' => $budi->id,
                'amount' => 1500000,
                'bank_name' => 'BCA',
                'bank_account_number' => '8290112233',
                'bank_account_name' => 'Budi Santoso',
                'purpose_note' => 'Biaya pemeriksaan laboratorium pra-operasi dan obat rawat jalan Dek Arka.',
                'proof_transfer_url' => null,
                'status' => WithdrawalStatus::Pending,
                'admin_notes' => null,
                'processed_at' => null,
                'reviewed_at' => null,
                'transfer_reference' => null,
            ],
            [
                'campaign_id' => $arka?->id ?? $banjir->id,
                'user_id' => $budi->id,
                'amount' => 2000000,
                'bank_name' => 'BCA',
                'bank_account_number' => '8290112233',
                'bank_account_name' => 'Budi Santoso',
                'purpose_note' => 'Pengajuan biaya transportasi keluarga.',
                'proof_transfer_url' => null,
                'status' => WithdrawalStatus::Rejected,
                'admin_notes' => 'Nominal pengajuan akomodasi melebihi rencana penggunaan dana (10%). Mohon ajukan sesuai proporsi RAB.',
                'processed_at' => now()->subDays(5),
                'reviewed_at' => now()->subDays(5),
                'transfer_reference' => null,
            ],
            [
                'campaign_id' => $kursiRoda?->id ?? $banjir->id,
                'user_id' => $siti->id,
                'amount' => 9500000,
                'bank_name' => 'Mandiri',
                'bank_account_number' => '1440012345678',
                'bank_account_name' => 'Siti Aminah',
                'purpose_note' => 'Pelunasan pembelian 15 unit kursi roda standar dan ongkos kirim ke penerima manfaat.',
                'proof_transfer_url' => SeedImageHelper::ensureImage('transfer-proofs/seed/proof-disabilitas-1.jpg', 'Bukti Transfer Kursi Roda', 'Rp 9.500.000 - Mandiri', '#1E3A8A', 800, 1000),
                'status' => WithdrawalStatus::Disbursed,
                'admin_notes' => 'Pencairan penuh kampanye selesai.',
                'processed_at' => now()->subDays(12),
                'reviewed_at' => now()->subDays(12),
                'transfer_reference' => 'TRF-DONDU-20261125',
            ],
        ];

        foreach ($withdrawals as $withdrawalData) {
            Withdrawal::updateOrCreate(
                [
                    'campaign_id' => $withdrawalData['campaign_id'],
                    'purpose_note' => $withdrawalData['purpose_note'],
                ],
                $withdrawalData
            );
        }
    }
}
