<?php

namespace Database\Factories;

use App\Enums\UsageReportType;
use App\Models\Campaign;
use App\Models\UsageReport;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UsageReport>
 */
class UsageReportFactory extends Factory
{
    protected $model = UsageReport::class;

    /** @var list<array{title: string, description: string, report_type: UsageReportType, amount_used: float, items_distributed: int}> */
    private const REPORTS = [
        [
            'title' => 'Penyaluran Paket Sembako Tahap 1',
            'description' => 'Telah disalurkan 100 paket sembako berisi beras 5 kg, minyak goreng, gula pasir, dan mie instan kepada warga terdampak di posko utama.',
            'report_type' => UsageReportType::MONEY,
            'amount_used' => 4500000,
            'items_distributed' => 100,
        ],
        [
            'title' => 'Distribusi Beras & Alat Tulis dari Donatur',
            'description' => 'Seluruh bantuan barang berupa beras dan perlengkapan sekolah telah diterima di posko dan dibagikan langsung kepada penerima manfaat.',
            'report_type' => UsageReportType::ITEM,
            'amount_used' => 0,
            'items_distributed' => 150,
        ],
        [
            'title' => 'Pengadaan Obat-obatan & Air Bersih',
            'description' => 'Dana pencairan digunakan untuk membeli kebutuhan air bersih kemasan, obat demam, vitamin, serta perlengkapan P3K bagi pengungsi.',
            'report_type' => UsageReportType::MONEY,
            'amount_used' => 2750000,
            'items_distributed' => 80,
        ],
    ];

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $report = fake()->randomElement(self::REPORTS);

        return [
            'campaign_id' => Campaign::factory(),
            'withdrawal_id' => null,
            'title' => $report['title'],
            'description' => $report['description'],
            'amount_used' => $report['amount_used'],
            'receipt_image_url' => 'https://images.unsplash.com/photo-1554224154-26032ffc0d07?auto=format&fit=crop&w=800&q=80',
            'reported_at' => fake()->dateTimeBetween('-2 months', 'now'),
            'report_type' => $report['report_type'],
            'items_distributed' => $report['items_distributed'],
        ];
    }
}
