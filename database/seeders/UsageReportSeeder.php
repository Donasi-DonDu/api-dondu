<?php

namespace Database\Seeders;

use App\Enums\UsageReportType;
use App\Enums\WithdrawalStatus;
use App\Models\UsageReport;
use App\Models\Withdrawal;
use Illuminate\Database\Seeder;

class UsageReportSeeder extends Seeder
{
    public function run(): void
    {
        $disbursed = Withdrawal::with('campaign')
            ->where('status', WithdrawalStatus::Disbursed->value)
            ->get();

        foreach ($disbursed as $withdrawal) {
            $campaignTitle = $withdrawal->campaign?->title ?? '';

            if (str_contains($campaignTitle, 'Banjir Sidoarjo')) {
                $reports = [
                    [
                        'title' => 'Penyaluran 50 Paket Sembako & Air Bersih Tahap 1',
                        'description' => 'Dana telah dibelanjakan untuk 50 paket beras 5kg, minyak goreng, mie instan, dan 100 galon air bersih bagi warga di Desa Kedungbanteng.',
                        'amount_used' => 750000,
                        'receipt_image_url' => 'usage-reports/seed/receipt-sembako-banjir.jpg',
                        'reported_at' => now()->subDays(3),
                    ],
                    [
                        'title' => 'Pengadaan Selimut & Hygiene Kit Posko Tanggulangin',
                        'description' => 'Pembelian 20 selimut hangat dan paket kebersihan diri untuk ibu dan anak di posko pengungsian.',
                        'amount_used' => 250000,
                        'receipt_image_url' => 'usage-reports/seed/receipt-hygiene-banjir.jpg',
                        'reported_at' => now()->subDays(2),
                    ],
                ];
            } elseif (str_contains($campaignTitle, 'Beasiswa')) {
                $reports = [
                    [
                        'title' => 'Distribusi 30 Paket Buku Tulis & Alat Tulis Siswa SD',
                        'description' => 'Sebanyak 30 paket buku tulis, pensil, penggaris, dan tas sekolah telah diserahkan kepada siswa SDN Tambakrejo.',
                        'amount_used' => 500000,
                        'receipt_image_url' => 'usage-reports/seed/receipt-alat-tulis.jpg',
                        'reported_at' => now()->subDay(),
                    ],
                ];
            } else {
                $reports = [
                    [
                        'title' => 'Penyerahan 15 Unit Kursi Roda Kepada Penerima Manfaat',
                        'description' => 'Seluruh 15 unit kursi roda standar medis telah dibeli dan diserahkan langsung ke rumah penerima manfaat di Malang Raya.',
                        'amount_used' => 9500000,
                        'receipt_image_url' => 'usage-reports/seed/receipt-kursi-roda.jpg',
                        'reported_at' => now()->subDays(10),
                    ],
                ];
            }

            foreach ($reports as $reportData) {
                UsageReport::updateOrCreate(
                    [
                        'campaign_id' => $withdrawal->campaign_id,
                        'withdrawal_id' => $withdrawal->id,
                        'title' => $reportData['title'],
                    ],
                    array_merge($reportData, [
                        'report_type' => UsageReportType::MONEY->value,
                    ])
                );
            }
        }
    }
}
