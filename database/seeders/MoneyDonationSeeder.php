<?php

namespace Database\Seeders;

use App\Enums\MoneyDonationStatus;
use App\Enums\PaymentMethod;
use App\Models\Campaign;
use App\Models\MoneyDonation;
use App\Models\User;
use Illuminate\Database\Seeder;

class MoneyDonationSeeder extends Seeder
{
    public function run(): void
    {
        $andi = User::where('email', 'andi.user@dondu.id')->firstOrFail();
        $rina = User::where('email', 'rina.user@dondu.id')->firstOrFail();
        $dewi = User::where('email', 'dewi.pending@dondu.id')->firstOrFail();

        $campaigns = Campaign::all()->keyBy('title');

        $banjir = $campaigns->get('Bantuan Darurat Banjir Sidoarjo & Sekitarnya');
        $beasiswa = $campaigns->get('Beasiswa Alat Tulis Anak Pesisir Malang Selatan');
        $arka = $campaigns->get('Bantu Operasi Jantung Dek Arka (4 Tahun)');
        $semeru = $campaigns->get('Dapur Umum & Logistik Pengungsi Erupsi Semeru');
        $mangrove = $campaigns->get('Penanaman 5.000 Mangrove Pesisir Timur Surabaya');
        $kursiRoda = $campaigns->get('Pengadaan Kursi Roda & Alat Bantu Disabilitas');

        if ($banjir === null) {
            return;
        }

        $donations = [
            // Campaign 1: Banjir Sidoarjo (4 paid = 1.500.000)
            [
                'transaction_code' => 'DON-SEED-0001',
                'user_id' => $andi->id,
                'campaign_id' => $banjir->id,
                'amount' => 250000,
                'donor_name' => $andi->name,
                'is_anonymous' => false,
                'message' => 'Semoga banjir segera surut dan warga diberikan kesehatan.',
                'payment_method' => PaymentMethod::Qris->value,
                'payment_status' => MoneyDonationStatus::Paid->value,
                'paid_at' => now()->subDays(10),
            ],
            [
                'transaction_code' => 'DON-SEED-0002',
                'user_id' => $rina->id,
                'campaign_id' => $banjir->id,
                'amount' => 500000,
                'donor_name' => $rina->name,
                'is_anonymous' => false,
                'message' => 'Titip doa untuk saudara-saudara di Sidoarjo.',
                'payment_method' => PaymentMethod::BcaVa->value,
                'payment_status' => MoneyDonationStatus::Paid->value,
                'paid_at' => now()->subDays(8),
            ],
            [
                'transaction_code' => 'DON-SEED-0003',
                'user_id' => $dewi->id,
                'campaign_id' => $banjir->id,
                'amount' => 500000,
                'donor_name' => 'Hamba Allah',
                'is_anonymous' => true,
                'message' => 'Semoga bermanfaat untuk kebutuhan dapur darurat.',
                'payment_method' => PaymentMethod::Gopay->value,
                'payment_status' => MoneyDonationStatus::Paid->value,
                'paid_at' => now()->subDays(5),
            ],
            [
                'transaction_code' => 'DON-SEED-0004',
                'user_id' => $andi->id,
                'campaign_id' => $banjir->id,
                'amount' => 250000,
                'donor_name' => $andi->name,
                'is_anonymous' => false,
                'message' => 'Donasi tambahan untuk air bersih.',
                'payment_method' => PaymentMethod::Dana->value,
                'payment_status' => MoneyDonationStatus::Paid->value,
                'paid_at' => now()->subDays(3),
            ],
            // Pending & Expired for Banjir Sidoarjo (for testing payment history states)
            [
                'transaction_code' => 'DON-SEED-0005',
                'user_id' => $rina->id,
                'campaign_id' => $banjir->id,
                'amount' => 150000,
                'donor_name' => $rina->name,
                'is_anonymous' => false,
                'message' => 'Menunggu transfer VA.',
                'payment_method' => PaymentMethod::BriVa->value,
                'payment_status' => MoneyDonationStatus::Pending->value,
                'paid_at' => null,
                'expired_at' => now()->addHours(12),
            ],
            [
                'transaction_code' => 'DON-SEED-0006',
                'user_id' => $andi->id,
                'campaign_id' => $banjir->id,
                'amount' => 100000,
                'donor_name' => $andi->name,
                'is_anonymous' => false,
                'message' => null,
                'payment_method' => PaymentMethod::MandiriVa->value,
                'payment_status' => MoneyDonationStatus::Expired->value,
                'paid_at' => null,
                'expired_at' => now()->subDays(2),
            ],

            // Campaign 2: Beasiswa Malang (2 paid = 750.000)
            [
                'transaction_code' => 'DON-SEED-0007',
                'user_id' => $andi->id,
                'campaign_id' => $beasiswa?->id ?? $banjir->id,
                'amount' => 250000,
                'donor_name' => $andi->name,
                'is_anonymous' => false,
                'message' => 'Semangat belajar adik-adik pesisir!',
                'payment_method' => PaymentMethod::Gopay->value,
                'payment_status' => MoneyDonationStatus::Paid->value,
                'paid_at' => now()->subDays(7),
            ],
            [
                'transaction_code' => 'DON-SEED-0008',
                'user_id' => $rina->id,
                'campaign_id' => $beasiswa?->id ?? $banjir->id,
                'amount' => 500000,
                'donor_name' => $rina->name,
                'is_anonymous' => false,
                'message' => 'Semoga alat tulisnya membantu.',
                'payment_method' => PaymentMethod::Shopeepay->value,
                'payment_status' => MoneyDonationStatus::Paid->value,
                'paid_at' => now()->subDays(4),
            ],

            // Campaign 3: Operasi Dek Arka (3 paid = 3.250.000)
            [
                'transaction_code' => 'DON-SEED-0009',
                'user_id' => $rina->id,
                'campaign_id' => $arka?->id ?? $banjir->id,
                'amount' => 1500000,
                'donor_name' => $rina->name,
                'is_anonymous' => false,
                'message' => 'Lekas sembuh Dek Arka, operasinya dilancarkan.',
                'payment_method' => PaymentMethod::BcaVa->value,
                'payment_status' => MoneyDonationStatus::Paid->value,
                'paid_at' => now()->subDays(11),
            ],
            [
                'transaction_code' => 'DON-SEED-0010',
                'user_id' => $dewi->id,
                'campaign_id' => $arka?->id ?? $banjir->id,
                'amount' => 1000000,
                'donor_name' => 'Anonim',
                'is_anonymous' => true,
                'message' => 'Semoga cepat pulih dan ceria kembali.',
                'payment_method' => PaymentMethod::Qris->value,
                'payment_status' => MoneyDonationStatus::Paid->value,
                'paid_at' => now()->subDays(9),
            ],
            [
                'transaction_code' => 'DON-SEED-0011',
                'user_id' => $andi->id,
                'campaign_id' => $arka?->id ?? $banjir->id,
                'amount' => 750000,
                'donor_name' => $andi->name,
                'is_anonymous' => false,
                'message' => 'Doa terbaik untuk Dek Arka dan keluarga.',
                'payment_method' => PaymentMethod::Ovo->value,
                'payment_status' => MoneyDonationStatus::Paid->value,
                'paid_at' => now()->subDays(6),
            ],

            // Campaign 4: Dapur Umum Semeru (2 paid = 1.000.000)
            [
                'transaction_code' => 'DON-SEED-0012',
                'user_id' => $andi->id,
                'campaign_id' => $semeru?->id ?? $banjir->id,
                'amount' => 500000,
                'donor_name' => $andi->name,
                'is_anonymous' => false,
                'message' => 'Untuk bahan makanan hangat pengungsi.',
                'payment_method' => PaymentMethod::BniVa->value,
                'payment_status' => MoneyDonationStatus::Paid->value,
                'paid_at' => now()->subDays(5),
            ],
            [
                'transaction_code' => 'DON-SEED-0013',
                'user_id' => $rina->id,
                'campaign_id' => $semeru?->id ?? $banjir->id,
                'amount' => 500000,
                'donor_name' => $rina->name,
                'is_anonymous' => false,
                'message' => 'Terima kasih para relawan di lapangan.',
                'payment_method' => PaymentMethod::Qris->value,
                'payment_status' => MoneyDonationStatus::Paid->value,
                'paid_at' => now()->subDays(3),
            ],

            // Campaign 5: Mangrove Surabaya (1 paid = 500.000)
            [
                'transaction_code' => 'DON-SEED-0014',
                'user_id' => $dewi->id,
                'campaign_id' => $mangrove?->id ?? $banjir->id,
                'amount' => 500000,
                'donor_name' => $dewi->name,
                'is_anonymous' => false,
                'message' => 'Mari jaga pesisir Surabaya bersama!',
                'payment_method' => PaymentMethod::Dana->value,
                'payment_status' => MoneyDonationStatus::Paid->value,
                'paid_at' => now()->subDays(2),
            ],

            // Campaign 6: Kursi Roda Disabilitas (3 paid = 10.000.000, completed)
            [
                'transaction_code' => 'DON-SEED-0015',
                'user_id' => $andi->id,
                'campaign_id' => $kursiRoda?->id ?? $banjir->id,
                'amount' => 3500000,
                'donor_name' => $andi->name,
                'is_anonymous' => false,
                'message' => 'Semoga kursi rodanya membawa manfaat besar.',
                'payment_method' => PaymentMethod::BcaVa->value,
                'payment_status' => MoneyDonationStatus::Paid->value,
                'paid_at' => now()->subDays(30),
            ],
            [
                'transaction_code' => 'DON-SEED-0016',
                'user_id' => $rina->id,
                'campaign_id' => $kursiRoda?->id ?? $banjir->id,
                'amount' => 4000000,
                'donor_name' => $rina->name,
                'is_anonymous' => false,
                'message' => 'Berkah untuk semuanya.',
                'payment_method' => PaymentMethod::MandiriVa->value,
                'payment_status' => MoneyDonationStatus::Paid->value,
                'paid_at' => now()->subDays(25),
            ],
            [
                'transaction_code' => 'DON-SEED-0017',
                'user_id' => $dewi->id,
                'campaign_id' => $kursiRoda?->id ?? $banjir->id,
                'amount' => 2500000,
                'donor_name' => 'Hamba Allah',
                'is_anonymous' => true,
                'message' => 'Ikut patungan kursi roda.',
                'payment_method' => PaymentMethod::Qris->value,
                'payment_status' => MoneyDonationStatus::Paid->value,
                'paid_at' => now()->subDays(20),
            ],
        ];

        foreach ($donations as $donationData) {
            $attributes = MoneyDonation::factory()->make($donationData)->toArray();

            MoneyDonation::updateOrCreate(
                ['transaction_code' => $donationData['transaction_code']],
                $attributes
            );
        }
    }
}
