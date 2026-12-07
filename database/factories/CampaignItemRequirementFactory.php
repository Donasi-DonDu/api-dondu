<?php

namespace Database\Factories;

use App\Models\Campaign;
use App\Models\CampaignItemRequirement;
use App\Models\ItemCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CampaignItemRequirement>
 */
class CampaignItemRequirementFactory extends Factory
{
    protected $model = CampaignItemRequirement::class;

    /** @var list<array{item_name: string, specification: string, unit: string, target_quantity: int}> */
    private const REQUIREMENTS = [
        [
            'item_name' => 'Beras Putih',
            'specification' => 'Kemasan karung 5 kg atau 10 kg, kondisi bersih dan tersegel.',
            'unit' => 'kg',
            'target_quantity' => 500,
        ],
        [
            'item_name' => 'Selimut Hangat',
            'specification' => 'Ukuran dewasa atau anak, baru atau bekas layak pakai yang sudah dicuci.',
            'unit' => 'pcs',
            'target_quantity' => 200,
        ],
        [
            'item_name' => 'Paket Alat Tulis Sekolah',
            'specification' => 'Buku tulis, pensil, pulpen, dan tas sekolah untuk siswa SD/SMP.',
            'unit' => 'paket',
            'target_quantity' => 150,
        ],
        [
            'item_name' => 'Air Mineral Kemasan',
            'specification' => 'Dus isi 24 botol 600 ml atau gelas, tanggal kedaluwarsa masih panjang.',
            'unit' => 'dus',
            'target_quantity' => 100,
        ],
        [
            'item_name' => 'Popok Bayi Sekali Pakai',
            'specification' => 'Ukuran M, L, atau XL kemasan tersegel.',
            'unit' => 'pack',
            'target_quantity' => 120,
        ],
    ];

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $req = fake()->randomElement(self::REQUIREMENTS);

        return [
            'campaign_id' => Campaign::factory(),
            'item_category_id' => ItemCategory::factory(),
            'item_name' => $req['item_name'],
            'specification' => $req['specification'],
            'accepted_conditions' => ['new', 'good_used'],
            'unit' => $req['unit'],
            'target_quantity' => $req['target_quantity'],
            'collected_quantity' => 0,
        ];
    }
}
